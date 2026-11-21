<?php

namespace App\Support\Forecasting;

/**
 * The three ways BloodLink can forecast next month's bags requested, as plain functions over a list of
 * monthly totals (oldest first). They know nothing about the database; ModelComparison scores them and
 * App\Support\DemandForecast uses the winner. All three run in PHP, so no extra service is needed.
 *
 *  - average:  the mean of the last three months. The simplest guess and the baseline everything must beat.
 *  - trend:    Holt's linear exponential smoothing: a level and a slope, each updated a little by every
 *              month, so a steady rise or fall is followed instead of lagged behind.
 *  - seasonal: the same month a year ago, scaled by how the last three months compare with the same three
 *              months a year ago. Needs more than a year of history.
 *
 * The smoothing constants and the scaling limits are working values, not fitted or published figures; the
 * comparison tests the whole method on past months, so a poor choice shows up as a higher error.
 */
final class DemandModels
{
    /** Holt smoothing: how fast the level and the slope follow the latest month (working values). */
    private const ALPHA = 0.4;

    private const BETA = 0.2;

    /** The seasonal scaling is kept between half and double the same month last year. */
    private const RATIO_MIN = 0.5;

    private const RATIO_MAX = 2.0;

    /**
     * Label and the fewest past months each model needs before it can forecast.
     *
     * @var array<string, array{label: string, min: int}>
     */
    public const MODELS = [
        'average' => ['label' => '3-month average', 'min' => 3],
        'trend' => ['label' => 'Trend (Holt exponential smoothing)', 'min' => 6],
        'seasonal' => ['label' => 'Same month last year, scaled', 'min' => 15],
    ];

    /**
     * The forecast for the month after $history, from the months in it only. Null when the model needs
     * more history than there is. Never below zero.
     *
     * @param  list<int|float>  $history  monthly totals, oldest first
     */
    public static function forecast(string $model, array $history): ?float
    {
        $n = count($history);

        if (! isset(self::MODELS[$model]) || $n < self::MODELS[$model]['min']) {
            return null;
        }

        $value = match ($model) {
            'average' => array_sum(array_slice($history, -3)) / 3,
            'trend' => self::trend($history),
            'seasonal' => self::seasonal($history),
        };

        return max(0.0, (float) $value);
    }

    /** @param list<int|float> $y */
    private static function trend(array $y): float
    {
        $level = (float) $y[0];
        $slope = (float) ($y[1] - $y[0]);

        for ($j = 1, $n = count($y); $j < $n; $j++) {
            $before = $level;
            $level = self::ALPHA * $y[$j] + (1 - self::ALPHA) * ($level + $slope);
            $slope = self::BETA * ($level - $before) + (1 - self::BETA) * $slope;
        }

        return $level + $slope;
    }

    /** @param list<int|float> $y */
    private static function seasonal(array $y): float
    {
        $n = count($y);
        $lastYear = (float) $y[$n - 12];

        $recent = array_sum(array_slice($y, $n - 3, 3));
        $before = array_sum(array_slice($y, $n - 15, 3));
        $ratio = $before > 0 ? min(self::RATIO_MAX, max(self::RATIO_MIN, $recent / $before)) : 1.0;

        return $lastYear * $ratio;
    }
}
