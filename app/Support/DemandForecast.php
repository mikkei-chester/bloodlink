<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Blood demand over time and a simple forecast.
 *
 * Demand is the units (bags) asked for in requests, counted in the period the request was posted and
 * split by what became of it, so unmet demand shows next to demand that was met. The forecast for the
 * next period is the average of the last three complete periods; with fewer than three complete
 * periods since the first request there is not enough data and the forecast is null.
 */
class DemandForecast
{
    public const PERIODS = [
        'month' => 12,   // last 12 months
        'quarter' => 8,  // last 8 quarters
        'year' => 5,     // last 5 years
    ];

    public const STATUSES = ['open', 'awaiting_stock', 'fulfilled', 'expired'];

    private const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Periods averaged for the forecast. */
    private const WINDOW = 3;

    /**
     * Every period kind at once, so the page can switch between them without reloading.
     *
     * @return array<string, array>
     */
    public static function all(?Organization $org = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now(config('app.display_timezone'));
        $since = self::startOf('year', $now)->subYears(self::PERIODS['year'] - 1)->utc();

        $requests = BloodRequest::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->where('created_at', '>=', $since)
            ->get(['created_at', 'status', 'units_needed', 'blood_type_needed']);

        $first = BloodRequest::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->min('created_at');
        $first = $first ? CarbonImmutable::parse($first)->tz(config('app.display_timezone')) : null;

        return collect(array_keys(self::PERIODS))
            ->mapWithKeys(fn ($kind) => [$kind => self::series($requests, $kind, $now, $first)])
            ->all();
    }

    /**
     * Demand per period for one period kind, oldest first, with the forecast for the next period.
     */
    public static function series(Collection $requests, string $kind, CarbonImmutable $now, ?CarbonImmutable $first): array
    {
        $count = self::PERIODS[$kind];
        $current = self::startOf($kind, $now);

        // Period keys from oldest to the current (still running) one.
        $starts = collect(range($count - 1, 0))->map(fn ($i) => self::shift($current, $kind, -$i));
        $keys = $starts->map(fn ($start) => self::key($start, $kind));

        $empty = array_fill_keys(self::STATUSES, 0);
        $byPeriod = $keys->mapWithKeys(fn ($key) => [$key => $empty])->all();
        $byType = [];

        foreach ($requests as $request) {
            $key = self::key(CarbonImmutable::parse($request->created_at)->tz(config('app.display_timezone')), $kind);
            if (! isset($byPeriod[$key]) || ! in_array($request->status, self::STATUSES, true)) {
                continue;
            }
            $byPeriod[$key][$request->status] += (int) $request->units_needed;
            $byType[$request->blood_type_needed][$key] = ($byType[$request->blood_type_needed][$key] ?? 0) + (int) $request->units_needed;
        }

        // The forecast averages the last complete periods: the ones before the current period.
        $complete = $keys->slice(-self::WINDOW - 1, self::WINDOW)->values();
        $completeSinceFirst = $first
            ? $starts->filter(fn ($start) => $start->lt($current) && self::shift($start, $kind, 1)->gt($first))->count()
            : 0;
        $enough = $completeSinceFirst >= self::WINDOW;

        $average = fn (callable $unitsFor) => round($complete->sum($unitsFor) / self::WINDOW, 1);
        $next = self::shift($current, $kind, 1);

        return [
            'labels' => $starts->map(fn ($start) => self::label($start, $kind))->all(),
            'current' => self::label($current, $kind),
            'series' => collect(self::STATUSES)->mapWithKeys(fn ($status) => [
                $status => $keys->map(fn ($key) => $byPeriod[$key][$status])->all(),
            ])->all(),
            'totals' => $keys->map(fn ($key) => array_sum($byPeriod[$key]))->all(),
            'forecast' => $enough ? $average(fn ($key) => array_sum($byPeriod[$key])) : null,
            'forecastLabel' => self::label($next, $kind),
            'forecastByType' => $enough
                ? collect(self::BLOOD_TYPES)->mapWithKeys(fn ($type) => [
                    $type => $average(fn ($key) => $byType[$type][$key] ?? 0),
                ])->all()
                : null,
            'completePeriods' => $completeSinceFirst,
            'window' => self::WINDOW,
        ];
    }

    private static function startOf(string $kind, CarbonImmutable $date): CarbonImmutable
    {
        return match ($kind) {
            'month' => $date->startOfMonth(),
            'quarter' => $date->startOfQuarter(),
            'year' => $date->startOfYear(),
        };
    }

    private static function shift(CarbonImmutable $start, string $kind, int $by): CarbonImmutable
    {
        return match ($kind) {
            'month' => $start->addMonths($by),
            'quarter' => $start->addMonths(3 * $by),
            'year' => $start->addYears($by),
        };
    }

    private static function key(CarbonImmutable $date, string $kind): string
    {
        return match ($kind) {
            'month' => $date->format('Y-m'),
            'quarter' => $date->format('Y').'-Q'.$date->quarter,
            'year' => $date->format('Y'),
        };
    }

    private static function label(CarbonImmutable $start, string $kind): string
    {
        return match ($kind) {
            'month' => $start->format('M Y'),
            'quarter' => 'Q'.$start->quarter.' '.$start->format('Y'),
            'year' => $start->format('Y'),
        };
    }
}
