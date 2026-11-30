<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\Response;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Two stock changes at the same moment must wait for each other, not deadlock. The rule that makes
 * them: every one locks its organization's row before any request, bag or counter (StockTransaction).
 * A test cannot run two processes at once, so it checks the rule on every path.
 */
class StockLockingTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private BloodRequest $request;

    private DonationDrive $drive;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create([
            'user_id' => User::factory()->create()->id, 'org_name' => 'Abella Blood Bank', 'org_type' => 'blood_bank',
            'verification_status' => 'approved', 'city' => 'Panabo City',
        ]);
        foreach (range(1, 4) as $i) {
            BloodUnit::create(['organization_id' => $this->org->id, 'blood_type' => 'O+', 'source' => 'walk_in',
                'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'available']);
        }
        BloodStock::create(['organization_id' => $this->org->id, 'blood_type' => 'O+', 'units_available' => 4]);
        $this->request = BloodRequest::create([
            'requester_id' => User::factory()->create()->id, 'organization_id' => $this->org->id,
            'blood_type_needed' => 'O+', 'units_needed' => 1, 'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City', 'status' => 'open', 'priority_confirmed' => true, 'confirmed_urgency' => 'medium',
        ]);
        $this->drive = DonationDrive::create(['organization_id' => $this->org->id, 'title' => 'Drive', 'location' => 'Hall',
            'city' => 'Panabo City', 'date' => now()->localDate()->toDateString(), 'status' => 'ongoing']);
    }

    public static function stockChanges(): array
    {
        return collect([
            'dispatch to a request', 'record intake', 'log dispatch', 'discard one bag', 'correct a count',
            'fix the counter', 'log a drive donation', 'remove a drive donation', 'record a request donation',
            'expire bags automatically', 'reconcile with --fix',
        ])->mapWithKeys(fn ($name) => [$name => [$name]])->all();
    }

    #[DataProvider('stockChanges')]
    public function test_every_stock_change_locks_the_organization_first(string $change): void
    {
        $this->actingAs($this->org->user);
        $send = $this->prepare($change);

        $locks = [];
        DB::listen(function ($query) use (&$locks) {
            if (str_ends_with($query->sql, 'for update')) {
                $locks[] = $query->sql;
            }
        });
        $movements = StockMovement::count();

        $send();

        $this->assertGreaterThan($movements - ($change === 'remove a drive donation' ? 1 : 0), StockMovement::count(), 'the change did not happen');
        $this->assertNotEmpty($locks, 'nothing was locked');
        $this->assertStringContainsString('from `organizations`', $locks[0]);
    }

    /** Set up whatever the change needs, and return the one step that makes it. */
    private function prepare(string $change): \Closure
    {
        $bag = BloodUnit::first();

        switch ($change) {
            case 'dispatch to a request':
                return fn () => $this->post(route('organization.requests.dispatch', $this->request));
            case 'record intake':
                return fn () => $this->post(route('organization.stock.intake'), ['blood_type' => 'O+', 'units' => 1, 'source' => 'walk_in']);
            case 'log dispatch':
                return fn () => $this->post(route('organization.stock.dispatch'), ['blood_type' => 'O+', 'units' => 1, 'reason' => 'hospital_order']);
            case 'discard one bag':
                return fn () => $this->post(route('organization.stock.unit-action', $bag), ['action' => 'discard']);
            case 'correct a count':
                return fn () => $this->post(route('organization.stock.count.correct'), ['blood_type' => 'O+', 'unit_ids' => [$bag->id], 'reason' => 'other', 'note' => 'Counted']);
            case 'fix the counter':
                BloodStock::query()->update(['units_available' => 9]);

                return fn () => $this->post(route('organization.stock.count.counter'), ['blood_type' => 'O+']);
            case 'log a drive donation':
                return fn () => $this->post(route('organization.drives.log', $this->drive), ['blood_type' => 'O+', 'attended' => 1, 'walk_in_name' => 'Walk In']);
            case 'remove a drive donation':
                $this->post(route('organization.drives.log', $this->drive), ['blood_type' => 'O+', 'attended' => 1, 'walk_in_name' => 'Walk In']);

                return fn () => $this->delete(route('organization.drives.donations.destroy', [$this->drive, $this->drive->driveDonations()->first()]));
            case 'record a request donation':
                $donor = User::factory()->create();
                DonorProfile::create(['user_id' => $donor->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true]);
                $response = Response::create(['blood_request_id' => $this->request->id, 'donor_id' => $donor->id, 'status' => 'confirmed']);

                return fn () => $this->post(route('organization.requests.responses.donation', [$this->request, $response]), ['blood_type' => 'O+']);
            case 'expire bags automatically':
                $bag->update(['expires_at' => now()->subDays(3)->toDateString()]);

                return fn () => $this->artisan('bloodlink:expire-units')->assertSuccessful()->run();
            case 'reconcile with --fix':
                BloodStock::query()->update(['units_available' => 9]);

                return fn () => $this->artisan('bloodlink:reconcile-stock', ['--fix' => true])->assertSuccessful()->run();
        }

        $this->fail("Unknown change {$change}");
    }

    public static function stockForms(): array
    {
        return [
            'log dispatch' => ['log dispatch'],
            'discard one bag' => ['discard one bag'],
            'correct a count' => ['correct a count'],
        ];
    }

    #[DataProvider('stockForms')]
    public function test_a_database_error_is_never_shown_to_staff(string $change): void
    {
        $this->actingAs($this->org->user);
        $send = $this->prepare($change);
        StockMovement::creating(function () {
            throw new QueryException('mysql', 'insert into secret_table', [], new \PDOException('SQLSTATE[HY000]: broke'));
        });

        $response = $send();

        $response->assertStatus(500);
        $response->assertSessionMissing('error');
        $this->assertSame(4, BloodUnit::where('status', 'available')->count(), 'nothing may be half done');
    }
}
