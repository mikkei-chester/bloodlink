<?php

namespace Tests\Feature;

use App\Models\DemandHistoryImport;
use App\Models\Organization;
use App\Models\User;
use App\Support\DemandForecast;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The monthly forecast uses whichever model tested best on past months (App\Support\Forecasting), keeps the
 * 3-month average when history is short, and shows the comparison on the panel.
 */
class DemandModelSelectionTest extends TestCase
{
    use RefreshDatabase;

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

    /** Imports $months whole months ending the month before $now, following $totalFor(index), split O+ 60% / A+ 40%. */
    private function history(Organization $org, CarbonImmutable $now, int $months, callable $totalFor): void
    {
        foreach (range(0, $months - 1) as $i) {
            $month = $now->startOfMonth()->subMonths($months - $i)->format('Y-m-01');
            $total = $totalFor($i);

            foreach (['O+' => 0.6, 'A+' => 0.4] as $type => $share) {
                DemandHistoryImport::create(['organization_id' => $org->id, 'month' => $month, 'blood_type' => $type, 'bags' => (int) round($total * $share), 'source' => 'Hospital logbook']);
            }
        }
    }

    public function test_a_yearly_pattern_over_three_years_picks_the_seasonal_model(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila');
        $pattern = [20, 18, 16, 15, 14, 14, 16, 18, 22, 28, 32, 30];

        // 36 months ending October 2026; the month index 0 is November 2023.
        $this->history($org, $now, 36, fn ($i) => $pattern[$i % 12]);

        $month = DemandForecast::all($org, $now)['month'];

        $this->assertSame('seasonal', $month['model']['key']);
        $this->assertFalse($month['comparison']['fallback']);
        $this->assertSame(21, $month['comparison']['tests']);
        // November follows October (index 35 -> pattern[11]); next is index 36 -> pattern[0] = 20.
        $this->assertEqualsWithDelta(20.0, $month['forecast'], 0.01);
        $this->assertEqualsWithDelta(20.0, array_sum($month['forecastByType']), 0.2, 'the types add up to the total');
        $this->assertEqualsWithDelta(12.0, $month['forecastByType']['O+'], 0.1);
    }

    public function test_short_history_keeps_the_three_month_average(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila');
        $this->history($org, $now, 6, fn ($i) => 10 + $i);

        $month = DemandForecast::all($org, $now)['month'];

        $this->assertSame('average', $month['model']['key']);
        $this->assertTrue($month['comparison']['fallback']);
        // Months 13, 14 and 15 of the ramp 10..15 are 13, 14, 15: average 14.
        $this->assertEqualsWithDelta(14.0, $month['forecast'], 0.01);
    }

    public function test_quarters_and_years_never_compare_models(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila');
        $this->history($org, $now, 30, fn ($i) => 10 + $i);

        $all = DemandForecast::all($org, $now);

        $this->assertNull($all['quarter']['comparison']);
        $this->assertNull($all['year']['comparison']);
        $this->assertSame('average', $all['quarter']['model']['key']);
        $this->assertSame('average', $all['year']['model']['key']);
    }

    public function test_the_outlook_follows_the_chosen_model(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::parse('2026-11-21 10:00', 'Asia/Manila');
        $this->history($org, $now, 24, fn ($i) => 10 + 2 * $i);

        $month = DemandForecast::all($org, $now)['month'];
        $outlook = DemandForecast::outlook($org, collect(['O+' => 1]), $now);

        $this->assertSame('trend', $month['model']['key']);
        // A steady rise of two bags a month: next month is 58, split 60/40.
        $this->assertEqualsWithDelta(58.0, $month['forecast'], 0.01);
        $this->assertEqualsWithDelta(34.8, $outlook['types']['O+']['expected'], 0.3, 'about 60% of 58 bags; shares come from whole bags');
    }

    public function test_the_panel_shows_the_comparison_and_names_the_model(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::now('Asia/Manila');
        $pattern = [20, 18, 16, 15, 14, 14, 16, 18, 22, 28, 32, 30];
        $this->history($org, $now, 36, fn ($i) => $pattern[$i % 12]);

        $this->actingAs($org->user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertSee('Model comparison: 3 models tested on 21 past months')
            ->assertSee('Same month last year, scaled')
            ->assertSee('(used)', false)
            ->assertSee('missed by the least when tested on past months');
    }

    public function test_short_history_panel_says_the_comparison_is_not_ready(): void
    {
        $org = $this->org();
        $now = CarbonImmutable::now('Asia/Manila');
        $this->history($org, $now, 6, fn ($i) => 10 + $i);

        $this->actingAs($org->user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertSee('Model comparison: not enough history yet')
            ->assertSee('the average of the last 3 complete months');
    }
}
