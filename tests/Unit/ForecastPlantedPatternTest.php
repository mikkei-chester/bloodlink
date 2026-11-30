<?php

namespace Tests\Unit;

use App\Support\Forecasting\DemandModels;
use App\Support\Forecasting\ModelComparison;
use PHPUnit\Framework\TestCase;

/**
 * Does choosing a model help on noisy data, and does a wrong choice cost much?
 *
 * ForecastModelsTest plants clean patterns. Real monthly totals are noisy, so here each history is a
 * planted pattern (flat, or a yearly cycle) with Poisson noise, the way counts of requests vary. For each
 * history the comparison picks a model on the past months only; then the picked model and the plain
 * 3-month average both forecast the next six months, and their errors are added up over many histories.
 *
 * What this shows is that the selection behaves sensibly on data with a known shape, not that it fits
 * real Philippine demand: that needs real totals (bloodlink:import-demand).
 * Measured 2026-11-30 over 300 histories each: with no pattern the selection's error stayed within 1-7%
 * of the average's; with a strong yearly cycle at 60 bags a month it was 15-19% lower.
 */
class ForecastPlantedPatternTest extends TestCase
{
    private const HISTORIES = 120;

    private const AHEAD = 6;

    protected function tearDown(): void
    {
        mt_srand();
        parent::tearDown();
    }

    public function test_with_no_pattern_choosing_a_model_costs_little_against_the_average(): void
    {
        foreach ([[20, 24], [20, 36], [60, 24], [60, 36]] as [$bags, $months]) {
            $ratio = $this->selectedErrorOverAverage(fn (int $i) => $bags, $months, seed: 11);

            $this->assertLessThan(1.10, $ratio, "Flat {$bags} bags a month, {$months} months of history");
        }
    }

    public function test_with_a_strong_yearly_cycle_at_a_busy_bank_choosing_a_model_beats_the_average(): void
    {
        $cycle = fn (int $i) => 60 * (1 + 0.35 * sin(2 * M_PI * $i / 12));

        foreach ([24, 36] as $months) {
            $ratio = $this->selectedErrorOverAverage($cycle, $months, seed: 12);

            $this->assertLessThan(0.92, $ratio, "Yearly cycle, {$months} months of history");
        }
    }

    public function test_with_a_yearly_cycle_at_a_small_bank_choosing_a_model_still_costs_little(): void
    {
        // At 20 bags a month the noise hides most of the cycle; the selection must not make things worse.
        $ratio = $this->selectedErrorOverAverage(fn (int $i) => 20 * (1 + 0.35 * sin(2 * M_PI * $i / 12)), 24, seed: 13);

        $this->assertLessThan(1.10, $ratio);
    }

    /**
     * Total error of the chosen model over the next AHEAD months, divided by the 3-month average's.
     *
     * @param  callable(int): float  $expected  bags expected in month $i
     */
    private function selectedErrorOverAverage(callable $expected, int $months, int $seed): float
    {
        mt_srand($seed);
        $labels = array_map(fn ($i) => 'm'.$i, range(1, $months));
        $chosenError = 0.0;
        $averageError = 0.0;

        for ($t = 0; $t < self::HISTORIES; $t++) {
            $y = array_map(fn ($i) => $this->poisson($expected($i)), range(0, $months + self::AHEAD - 1));
            $winner = ModelComparison::compare(array_slice($y, 0, $months), $labels)['winner'];

            for ($h = 0; $h < self::AHEAD; $h++) {
                $past = array_slice($y, 0, $months + $h);
                $actual = $y[$months + $h];
                $chosenError += abs($actual - DemandModels::forecast($winner, $past));
                $averageError += abs($actual - DemandModels::forecast('average', $past));
            }
        }

        return $chosenError / $averageError;
    }

    /** A Poisson count (Knuth's method; fine for the means used here). */
    private function poisson(float $mean): int
    {
        $limit = exp(-$mean);
        $k = 0;
        $p = 1.0;

        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $limit);

        return $k - 1;
    }
}
