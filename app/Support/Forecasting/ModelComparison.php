<?php

namespace App\Support\Forecasting;

/**
 * Scores the forecasting models (DemandModels) on the same past months and picks the one to use.
 *
 * Rolling origin: for each past month, every model forecasts it from only the months before it, and the
 * forecast is compared with what was actually asked for. The models are all scored on the same months, so
 * the numbers can be compared. Two figures per model: the average miss in bags (MAE), and total miss over
 * total bags requested (WAPE, a percentage that stays meaningful when a month is small). The winner is
 * chosen on MAE.
 *
 * Two guards keep it from fooling itself:
 *  - a model is only scored when it has MIN_TESTS months to be tested on, and the comparison needs two such
 *    models; otherwise the 3-month average is used and the result says why;
 *  - a model replaces the 3-month average only if its MAE is at least MARGIN lower, because a few percent
 *    on a few dozen months is noise, not a better model.
 *
 * Advisory only: the result never ranks, delays or refuses a blood request.
 */
final class ModelComparison
{
    /** Past months a model needs to be tested on before it takes part (a working choice). */
    public const MIN_TESTS = 6;

    /** How much lower than the 3-month average's error a model's must be to replace it (a working choice). */
    public const MARGIN = 0.05;

    /**
     * @param  list<int|float>  $totals  monthly totals of complete months, oldest first
     * @param  list<string>  $labels  a label per month ("2025-03"), same order and length
     * @return array{
     *     winner: string,
     *     fallback: bool,
     *     note: ?string,
     *     tests: int,
     *     from: ?string,
     *     to: ?string,
     *     models: array<string, array{label: string, mae: float, wape: float, next: float}>,
     *     excluded: array<string, string>
     * }
     */
    public static function compare(array $totals, array $labels): array
    {
        $n = count($totals);
        $eligible = [];
        $excluded = [];

        foreach (DemandModels::MODELS as $key => $meta) {
            if ($n - $meta['min'] >= self::MIN_TESTS) {
                $eligible[] = $key;
            } else {
                $excluded[$key] = 'needs at least '.($meta['min'] + self::MIN_TESTS).' months of history to be tested ('.$n.' so far)';
            }
        }

        if (count($eligible) < 2) {
            return [
                'winner' => 'average',
                'fallback' => true,
                'note' => 'Not enough history to compare models yet: the 3-month average is used.',
                'tests' => 0,
                'from' => null,
                'to' => null,
                'models' => [],
                'excluded' => $excluded,
            ];
        }

        // Every model is tested on the same months: from the first month all of them can forecast.
        $start = max(array_map(fn ($key) => DemandModels::MODELS[$key]['min'], $eligible));
        $tests = $n - $start;
        $models = [];

        foreach ($eligible as $key) {
            $miss = 0.0;
            $requested = 0.0;

            for ($i = $start; $i < $n; $i++) {
                $forecast = DemandModels::forecast($key, array_slice($totals, 0, $i));
                $miss += abs($totals[$i] - $forecast);
                $requested += $totals[$i];
            }

            $models[$key] = [
                'label' => DemandModels::MODELS[$key]['label'],
                'mae' => round($miss / $tests, 2),
                'wape' => $requested > 0 ? round(100 * $miss / $requested, 1) : 0.0,
                'next' => round(DemandModels::forecast($key, $totals), 1),
            ];
        }

        // The lowest error wins, but only by a clear margin over the 3-month average; ties go to the average.
        $best = 'average';
        foreach ($models as $key => $scores) {
            if ($scores['mae'] < $models[$best]['mae']) {
                $best = $key;
            }
        }
        $winner = $best !== 'average' && $models[$best]['mae'] <= $models['average']['mae'] * (1 - self::MARGIN)
            ? $best
            : 'average';

        return [
            'winner' => $winner,
            'fallback' => false,
            'note' => $winner === 'average' && $best !== 'average'
                ? DemandModels::MODELS[$best]['label'].' scored slightly lower but not by '.(int) (self::MARGIN * 100).'%, so the 3-month average is kept.'
                : null,
            'tests' => $tests,
            'from' => $labels[$start],
            'to' => $labels[$n - 1],
            'models' => $models,
            'excluded' => $excluded,
        ];
    }
}
