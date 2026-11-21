<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\DemandHistoryImport;
use App\Models\Organization;
use App\Models\User;
use App\Support\DemandForecast;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * bloodlink:import-demand loads monthly totals from an organization's records so the forecast has history
 * from before it used BloodLink. The file is checked as a whole, and a month with requests of its own never
 * also counts its imported total.
 */
class DemandImportTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function org(): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Records Hospital',
            'org_type' => 'hospital',
            'verification_status' => 'approved',
            'city' => 'Davao City',
        ]);
    }

    private function csv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bl-demand-');
        file_put_contents($path, $contents);

        return $this->files[] = $path;
    }

    private function import(Organization $org, string $contents, array $options = [])
    {
        return $this->artisan('bloodlink:import-demand', [
            'path' => $this->csv($contents),
            '--organization' => $org->id,
            '--source' => 'Hospital logbook',
        ] + $options);
    }

    public function test_it_imports_totals_and_audits_it(): void
    {
        $org = $this->org();

        $this->import($org, "month,blood_type,bags\n2025-01,O+,14\n2025-01,A+,6\n2025-02,O+,9\n")->assertSuccessful();

        $this->assertSame(3, DemandHistoryImport::where('organization_id', $org->id)->count());
        $row = DemandHistoryImport::where('month', '2025-01-01')->where('blood_type', 'O+')->first();
        $this->assertSame(14, $row->bags);
        $this->assertSame('Hospital logbook', $row->source);
        $this->assertTrue(AuditLog::where('action', 'Demand History Imported')->where('description', 'like', '%Hospital logbook%')->exists());
    }

    public function test_a_file_with_one_bad_row_imports_nothing(): void
    {
        $org = $this->org();

        $this->import($org, "month,blood_type,bags\n2025-01,O+,14\n2025-02,C+,3\n")->assertFailed();

        $this->assertSame(0, DemandHistoryImport::count());
    }

    #[DataProvider('badFiles')]
    public function test_bad_files_are_refused_whole(string $contents): void
    {
        $this->import($this->org(), $contents)->assertFailed();

        $this->assertSame(0, DemandHistoryImport::count());
    }

    public static function badFiles(): array
    {
        // Data providers run before the application exists, so no now() helper here.
        $current = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Manila')))->format('Y-m');

        return [
            'missing column' => ["month,bags\n2025-01,4\n"],
            'month not finished' => ["month,blood_type,bags\n{$current},O+,4\n"],
            'month badly written' => ["month,blood_type,bags\nJan 2025,O+,4\n"],
            'negative bags' => ["month,blood_type,bags\n2025-01,O+,-4\n"],
            'fractional bags' => ["month,blood_type,bags\n2025-01,O+,2.5\n"],
            'same month and type twice' => ["month,blood_type,bags\n2025-01,O+,4\n2025-01,O+,5\n"],
            'demo bags' => ["month,blood_type,bags,demo_bags\n2025-01,O+,4,2\n"],
            'no rows' => ["month,blood_type,bags\n"],
        ];
    }

    public function test_a_source_and_an_existing_organization_are_required(): void
    {
        $org = $this->org();
        $file = $this->csv("month,blood_type,bags\n2025-01,O+,4\n");

        $this->artisan('bloodlink:import-demand', ['path' => $file, '--organization' => $org->id])->assertFailed();
        $this->artisan('bloodlink:import-demand', ['path' => $file, '--organization' => 9999, '--source' => 'x'])->assertFailed();
        $this->assertSame(0, DemandHistoryImport::count());
    }

    public function test_importing_the_same_month_again_needs_replace(): void
    {
        $org = $this->org();
        $this->import($org, "month,blood_type,bags\n2025-01,O+,14\n")->assertSuccessful();

        $this->import($org, "month,blood_type,bags\n2025-01,O+,20\n")->assertFailed();
        $this->assertSame(14, DemandHistoryImport::first()->bags);

        $this->import($org, "month,blood_type,bags\n2025-01,O+,20\n", ['--replace' => true])->assertSuccessful();
        $this->assertSame(20, DemandHistoryImport::first()->bags);
        $this->assertSame(1, DemandHistoryImport::count());
    }

    public function test_the_forecast_uses_imported_months_and_own_requests_win_a_shared_month(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila');

        // Twelve months of totals, 5 bags of O+ each, 2025-11 to 2026-10 ...
        $lines = ['month,blood_type,bags'];
        foreach (range(0, 11) as $i) {
            $lines[] = $now->startOfMonth()->subMonths(12 - $i)->format('Y-m').',O+,5';
        }
        $this->import($org, implode("\n", $lines)."\n")->assertSuccessful();

        // ... but October 2026 has a request of its own, which must replace that month's total.
        $request = BloodRequest::create([
            'requester_id' => User::factory()->create()->id, 'organization_id' => $org->id,
            'blood_type_needed' => 'O+', 'units_needed' => 3, 'hospital_location' => 'Ward',
            'city' => 'Davao City', 'status' => 'fulfilled', 'priority_confirmed' => true,
        ]);
        $request->forceFill(['created_at' => '2026-10-10 02:00:00'])->save();

        $month = DemandForecast::all($org, $now)['month'];

        $this->assertSame(['2025-11'], [$now->startOfMonth()->subMonths(12)->format('Y-m')]);
        $this->assertSame(5, $month['series']['imported'][0], 'November 2025 comes from the import');
        $this->assertSame(5, $month['series']['imported'][9], 'September 2026 comes from the import');
        $this->assertSame(0, $month['series']['imported'][10], 'October 2026 has requests of its own, so its total is not counted too');
        $this->assertSame(3, $month['series']['fulfilled'][10]);
        $this->assertSame(3, $month['totals'][10]);
        $this->assertSame(4.3, $month['forecast'], 'average of the last three complete months: 5, 5 and 3');
        $this->assertSame(['Hospital logbook'], $month['imports']['sources']);
        $this->assertSame(60, $month['imports']['bags']);
        $this->assertSame(12, $month['imports']['months']);

        // Imported totals are not demo requests, and they make the history long enough for a forecast.
        $this->assertSame(0, DemandForecast::demoRequests($org));
    }

    public function test_the_dashboard_panel_names_the_imported_source(): void
    {
        $org = $this->org();
        $month = now()->toDisplay()->startOfMonth()->subMonths(3)->format('Y-m');
        $this->import($org, "month,blood_type,bags\n{$month},O+,7\n")->assertSuccessful();

        $this->actingAs($org->user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertSee('Imported total')
            ->assertSee('Source: Hospital logbook.', false);

        DemandHistoryImport::query()->delete();

        $this->actingAs($org->user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertDontSee('Imported total');
    }

    public function test_a_forecast_with_no_imports_is_unchanged(): void
    {
        $org = $this->org();
        $month = DemandForecast::all($org, CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila'))['month'];

        $this->assertSame(0, array_sum($month['series']['imported']));
        $this->assertSame(0, $month['imports']['bags']);
        $this->assertNull($month['forecast']);
    }
}
