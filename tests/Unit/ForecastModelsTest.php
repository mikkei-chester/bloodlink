<?php

namespace Tests\Unit;

use App\Support\Forecasting\DemandModels;
use App\Support\Forecasting\ModelComparison;
use PHPUnit\Framework\TestCase;

/**
 * The three forecasting models and the rolling-origin comparison that picks one. Pure functions over lists
 * of monthly totals, so no database is needed.
 */
class ForecastModelsTest extends TestCase
{
    /** @return list<string> */
    private function labels(int $n): array
    {
        return array_map(fn ($i) => 'm'.$i, range(1, $n));
    }

    /** A yearly pattern repeated, e.g. a busy winter. */
    private function seasonal(int $months): array
    {
        $pattern = [20, 18, 16, 15, 14, 14, 16, 18, 22, 28, 32, 30];

        return array_map(fn ($i) => $pattern[$i % 12], range(0, $months - 1));
    }

    public function test_the_average_is_the_mean_of_the_last_three_months(): void
    {
        $this->assertSame(20.0, DemandModels::forecast('average', [99, 10, 20, 30]));
    }

    public function test_the_trend_model_follows_a_steady_rise_exactly(): void
    {
        $this->assertEqualsWithDelta(24.0, DemandModels::forecast('trend', [10, 12, 14, 16, 18, 20, 22]), 1e-9);
    }

    public function test_the_seasonal_model_repeats_the_same_month_last_year(): void
    {
        // Two identical years: next month is January again.
        $this->assertEqualsWithDelta(20.0, DemandModels::forecast('seasonal', $this->seasonal(24)), 1e-9);
    }

    public function test_the_seasonal_model_scales_by_how_this_year_compares_and_keeps_the_scaling_in_range(): void
    {
        $lastYear = $this->seasonal(12);
        $thisYear = array_map(fn ($v) => $v * 1.2, $this->seasonal(12));
        // After 15 months: month 16 = January... the same month last year is index 3 of the pattern's next year.
        $history = [...$lastYear, ...array_slice($thisYear, 0, 3)];
        $expected = $lastYear[3] * 1.2;
        $this->assertEqualsWithDelta($expected, DemandModels::forecast('seasonal', $history), 1e-9);

        // A year ago was nearly empty: the scaling stops at double instead of exploding.
        $history = [0, 0, 1, ...array_fill(0, 9, 10), 50, 50, 50];
        $this->assertEqualsWithDelta($history[3] * 2.0, DemandModels::forecast('seasonal', $history), 1e-9);
    }

    public function test_a_model_with_too_little_history_gives_nothing(): void
    {
        $this->assertNull(DemandModels::forecast('average', [1, 2]));
        $this->assertNull(DemandModels::forecast('trend', [1, 2, 3, 4, 5]));
        $this->assertNull(DemandModels::forecast('seasonal', array_fill(0, 14, 5)));
        $this->assertNull(DemandModels::forecast('no-such-model', [1, 2, 3]));
    }

    public function test_a_forecast_is_never_below_zero(): void
    {
        $this->assertSame(0.0, DemandModels::forecast('trend', [30, 24, 18, 12, 6, 2, 0, 0]));
    }

    public function test_too_little_history_falls_back_to_the_average_and_says_so(): void
    {
        $result = ModelComparison::compare([10, 12, 11, 13, 12, 14, 13, 12], $this->labels(8));

        $this->assertTrue($result['fallback']);
        $this->assertSame('average', $result['winner']);
        $this->assertSame([], $result['models']);
        $this->assertStringContainsString('Not enough history', $result['note']);
    }

    public function test_eighteen_months_compare_the_average_and_trend_only(): void
    {
        $result = ModelComparison::compare(array_map(fn ($i) => 10 + 2 * $i, range(0, 17)), $this->labels(18));

        $this->assertFalse($result['fallback']);
        $this->assertSame(['average', 'trend'], array_keys($result['models']));
        $this->assertArrayHasKey('seasonal', $result['excluded']);
        $this->assertSame(12, $result['tests'], 'every model is scored on the same months, from the sixth');
    }

    public function test_the_trend_model_wins_a_steady_rise_because_the_average_lags(): void
    {
        $result = ModelComparison::compare(array_map(fn ($i) => 10 + 2 * $i, range(0, 23)), $this->labels(24));

        $this->assertSame('trend', $result['winner']);
        $this->assertSame(0.0, $result['models']['trend']['mae']);
        $this->assertGreaterThan(3.0, $result['models']['average']['mae']);
    }

    public function test_the_seasonal_model_wins_a_yearly_pattern(): void
    {
        $result = ModelComparison::compare($this->seasonal(36), $this->labels(36));

        $this->assertSame('seasonal', $result['winner']);
        $this->assertSame(0.0, $result['models']['seasonal']['mae']);
        $this->assertSame(21, $result['tests']);
        $this->assertSame('m16', $result['from']);
        $this->assertSame('m36', $result['to']);
    }

    public function test_a_flat_history_keeps_the_average_because_nothing_beats_it(): void
    {
        $result = ModelComparison::compare(array_fill(0, 30, 20), $this->labels(30));

        $this->assertSame('average', $result['winner']);
        $this->assertNull($result['note'], 'nothing scored lower, so there is nothing to explain');
    }

    public function test_a_model_that_is_only_slightly_better_does_not_replace_the_average(): void
    {
        // Noisy flat history: any model can come out a hair ahead by chance. Whatever wins, it must have
        // beaten the average's error by at least the margin, or the average is kept.
        $noisy = [21, 18, 23, 19, 22, 20, 17, 24, 21, 19, 22, 20, 18, 23, 21, 19, 22, 20, 21, 18, 23, 19, 22, 20, 17, 24, 21, 19, 22, 20, 18, 23, 21, 19, 22, 20];
        $result = ModelComparison::compare($noisy, $this->labels(36));

        if ($result['winner'] !== 'average') {
            $this->assertLessThanOrEqual(
                $result['models']['average']['mae'] * (1 - ModelComparison::MARGIN),
                $result['models'][$result['winner']]['mae'],
            );
        } else {
            $this->assertFalse($result['fallback']);
        }
    }

    public function test_the_comparison_uses_only_past_months_for_each_forecast(): void
    {
        // A huge spike in the last month must not influence how earlier months were scored.
        $base = array_fill(0, 24, 20);
        $withSpike = [...array_slice($base, 0, 23), 500];

        $a = ModelComparison::compare($base, $this->labels(24));
        $b = ModelComparison::compare($withSpike, $this->labels(24));

        // Only the last test month differs: the spike alone (a miss of 480 bags, by a forecast made from the
        // months before it) accounts for the whole of the average's error. Errors are kept to two decimals.
        $this->assertEqualsWithDelta(480 / $b['tests'], $b['models']['average']['mae'], 0.01);
        $this->assertSame(0.0, $a['models']['average']['mae']);
    }
}
