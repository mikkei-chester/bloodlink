<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\DemandHistoryImport;
use App\Models\Organization;
use App\Support\Forecasting\DemandModels;
use App\Support\Forecasting\ModelComparison;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Blood demand over time and a simple forecast.
 *
 * Demand is the units (bags) asked for in requests, counted in the period the request was posted and
 * split by what became of it, so unmet demand shows next to demand that was met. The forecast for the
 * next period is the average of the last three complete periods; with fewer than three complete
 * periods since the first request there is not enough data and the forecast is null.
 *
 * Months before an organization had requests of its own in BloodLink can be filled from monthly totals it
 * imported from its records (bloodlink:import-demand, table demand_history_imports). They count as demand
 * under their own series, "imported", because the outcome of those requests is not known. A month in which
 * the organization has requests of its own always uses those, so nothing is counted twice.
 *
 * Everything here is advisory: it describes past requests and is never used to rank, delay or
 * refuse a blood request.
 */
class DemandForecast
{
    public const PERIODS = [
        'month' => 12,   // last 12 months
        'quarter' => 8,  // last 8 quarters
        'year' => 5,     // last 5 years
    ];

    public const STATUSES = ['open', 'awaiting_stock', 'fulfilled', 'expired'];

    /** The series for bags that came from imported monthly totals (no outcome recorded). */
    public const IMPORTED = 'imported';

    private const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Periods averaged for the forecast. */
    private const WINDOW = 3;

    /**
     * Past forecasts needed before the typical error is shown. A working choice so that one lucky or
     * unlucky period does not stand for the method; not a published figure.
     */
    private const MIN_BACKTESTS = 3;

    /**
     * Every period kind at once, so the page can switch between them without reloading.
     *
     * @return array<string, array>
     */
    public static function all(?Organization $org = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now(config('app.display_timezone'));
        $since = self::startOf('year', $now)->subYears(self::PERIODS['year'] - 1)->utc();

        // A request the requester cancelled was withdrawn, often a duplicate: it is not demand.
        $requests = BloodRequest::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $since)
            ->get(['organization_id', 'created_at', 'status', 'units_needed', 'blood_type_needed']);

        $first = BloodRequest::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->where('status', '!=', 'cancelled')
            ->min('created_at');
        $first = $first ? CarbonImmutable::parse($first)->tz(config('app.display_timezone')) : null;
        $firstOwn = $first;

        // Imported monthly totals fill the months in which an organization has no requests of its own.
        $imports = self::imports($org);
        $rows = $requests->concat(self::importedRows($org, $since, $requests));
        if ($imports['firstMonth']) {
            $firstImport = CarbonImmutable::parse($imports['firstMonth'], config('app.display_timezone'));
            $first = $first && $first->lt($firstImport) ? $first : $firstImport;
        }

        $average = ['key' => 'average', 'label' => DemandModels::MODELS['average']['label']];

        $all = collect(array_keys(self::PERIODS))
            ->mapWithKeys(fn ($kind) => [$kind => self::series($rows, $kind, $now, $first) + ['imports' => $imports, 'model' => $average, 'comparison' => null]])
            ->all();

        // Only the monthly view compares models: quarters and years have too few periods to test on.
        $all['month'] = self::withBestModel($all['month'], $rows, $firstOwn, $now);

        return $all;
    }

    /**
     * The monthly view with the forecasting model that tested best on past months (ModelComparison): its
     * forecast replaces the 3-month average's when it won, and the comparison is kept for the panel. By blood
     * type, the winner's total is split by each type's share of the last six complete months. With too little
     * history the 3-month average stays and the comparison says so.
     */
    private static function withBestModel(array $month, Collection $rows, ?CarbonImmutable $firstOwn, CarbonImmutable $now): array
    {
        $tz = config('app.display_timezone');
        [$keys, $totals] = self::monthlyHistory($rows, $firstOwn, $now);
        $comparison = ModelComparison::compare(
            $totals,
            array_map(fn ($key) => CarbonImmutable::createFromFormat('Y-m-d', $key.'-01', $tz)->format('M Y'), $keys),
        );

        $month['comparison'] = $comparison;
        $month['model'] = ['key' => $comparison['winner'], 'label' => DemandModels::MODELS[$comparison['winner']]['label']];

        if ($month['forecast'] === null || $comparison['winner'] === 'average') {
            return $month;
        }

        $month['forecast'] = $comparison['models'][$comparison['winner']]['next'];

        $recent = array_slice($keys, -6);
        $byType = $rows
            ->filter(fn ($r) => in_array(self::localTime($r)->format('Y-m'), $recent, true))
            ->groupBy('blood_type_needed')
            ->map(fn ($group) => (int) $group->sum('units_needed'));

        if ($byType->sum() > 0) {
            $month['forecastByType'] = collect(self::BLOOD_TYPES)
                ->mapWithKeys(fn ($type) => [$type => round($month['forecast'] * ($byType[$type] ?? 0) / $byType->sum(), 1)])
                ->all();
        }

        return $month;
    }

    /**
     * Total bags requested in each complete calendar month, oldest first, gaps as zero, from the first month
     * with data to the last complete one. A month in which the organization's own first request arrived after its first
     * day is skipped as partial (imported totals are whole months).
     *
     * @return array{0: list<string>, 1: list<int>} month keys ("2025-03") and their totals
     */
    private static function monthlyHistory(Collection $rows, ?CarbonImmutable $firstOwn, CarbonImmutable $now): array
    {
        $tz = config('app.display_timezone');
        $byMonth = [];
        $imported = [];

        foreach ($rows as $row) {
            $key = self::localTime($row)->format('Y-m');
            $byMonth[$key] = ($byMonth[$key] ?? 0) + (int) $row->units_needed;
            if ($row->status === self::IMPORTED) {
                $imported[$key] = true;
            }
        }

        if ($byMonth === []) {
            return [[], []];
        }

        ksort($byMonth);
        $start = CarbonImmutable::createFromFormat('Y-m-d', array_key_first($byMonth).'-01', $tz);

        if ($firstOwn && $firstOwn->format('Y-m') === $start->format('Y-m') && ! isset($imported[$start->format('Y-m')]) && $firstOwn->day > 1) {
            $start = $start->addMonth();
        }

        $current = $now->tz($tz)->format('Y-m');
        $keys = [];
        $totals = [];
        for ($month = $start; $month->format('Y-m') < $current; $month = $month->addMonth()) {
            $keys[] = $month->format('Y-m');
            $totals[] = $byMonth[$month->format('Y-m')] ?? 0;
        }

        return [$keys, $totals];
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

        $statuses = [...self::STATUSES, self::IMPORTED];
        $empty = array_fill_keys($statuses, 0);
        $byPeriod = $keys->mapWithKeys(fn ($key) => [$key => $empty])->all();
        $byType = [];

        foreach ($requests as $request) {
            $key = self::key(self::localTime($request), $kind);
            if (! isset($byPeriod[$key]) || ! in_array($request->status, $statuses, true)) {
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
        $totals = $keys->map(fn ($key) => array_sum($byPeriod[$key]))->values();

        return [
            'labels' => $starts->map(fn ($start) => self::label($start, $kind))->all(),
            'current' => self::label($current, $kind),
            'series' => collect($statuses)->mapWithKeys(fn ($status) => [
                $status => $keys->map(fn ($key) => $byPeriod[$key][$status])->all(),
            ])->all(),
            'totals' => $totals->all(),
            'forecast' => $enough ? $average(fn ($key) => array_sum($byPeriod[$key])) : null,
            'forecastLabel' => self::label($next, $kind),
            'forecastByType' => $enough
                ? collect(self::BLOOD_TYPES)->mapWithKeys(fn ($type) => [
                    $type => $average(fn ($key) => $byType[$type][$key] ?? 0),
                ])->all()
                : null,
            'completePeriods' => $completeSinceFirst,
            'window' => self::WINDOW,
            'accuracy' => self::backtest($totals, $starts, $kind, $first),
        ];
    }

    /**
     * How far off the forecast would have been in past periods: for every complete period with three
     * complete periods before it (all on or after the first request), the average of those three is
     * compared with what was actually asked for. The same is done for the simplest possible guess,
     * "the same as the period before", so the method can be judged against it. Null until there are
     * MIN_BACKTESTS such periods.
     *
     * @return array{tests: int, error: float, naiveError: float}|null
     */
    private static function backtest(Collection $totals, Collection $starts, string $kind, ?CarbonImmutable $first): ?array
    {
        if (! $first) {
            return null;
        }

        // The first period that contains the first request (or 0 if it came before the chart starts).
        $from = (int) $starts->search(fn ($start) => self::shift($start, $kind, 1)->gt($first));
        $errors = [];
        $naive = [];

        // The last period is still running, so it is never tested.
        for ($i = $from + self::WINDOW; $i < $totals->count() - 1; $i++) {
            $predicted = $totals->slice($i - self::WINDOW, self::WINDOW)->sum() / self::WINDOW;
            $errors[] = abs($totals[$i] - $predicted);
            $naive[] = abs($totals[$i] - $totals[$i - 1]);
        }

        if (count($errors) < self::MIN_BACKTESTS) {
            return null;
        }

        return [
            'tests' => count($errors),
            'error' => round(array_sum($errors) / count($errors), 1),
            'naiveError' => round(array_sum($naive) / count($naive), 1),
        ];
    }

    /**
     * What has been imported for the scope: bags, months, the first month and where the figures came from,
     * so the panel can name its source. Zero bags and no sources when nothing was imported.
     *
     * @return array{bags: int, months: int, firstMonth: ?string, sources: list<string>}
     */
    public static function imports(?Organization $org = null): array
    {
        $rows = DemandHistoryImport::query()->when($org, fn ($q) => $q->where('organization_id', $org->id));

        return [
            'bags' => (int) (clone $rows)->sum('bags'),
            'months' => (clone $rows)->distinct()->count('month'),
            'firstMonth' => (clone $rows)->min('month'),
            'sources' => (clone $rows)->distinct()->orderBy('source')->pluck('source')->all(),
        ];
    }

    /**
     * A row's created_at in the display timezone, worked out once per row. The panel reads every row several
     * times (each period view, the model comparison, the type split) and parsing the date each time was most of
     * the admin dashboard's time. Rows are objects; the timezone is kept with the result in case it changes.
     */
    private static function localTime(object $row): CarbonImmutable
    {
        static $memo = null;
        $memo ??= new \WeakMap;
        $tz = config('app.display_timezone');

        if (isset($memo[$row]) && $memo[$row][0] === $tz) {
            return $memo[$row][1];
        }

        $time = CarbonImmutable::parse($row->created_at)->tz($tz);
        $memo[$row] = [$tz, $time];

        return $time;
    }

    /**
     * Imported totals as request-shaped rows (status "imported"), dated mid-month, for the months in which
     * the organization has no request of its own. $requests are the organization's requests since $since.
     */
    private static function importedRows(?Organization $org, CarbonImmutable $since, Collection $requests): Collection
    {
        $tz = config('app.display_timezone');
        $own = $requests
            ->map(fn ($r) => $r->organization_id.'|'.self::localTime($r)->format('Y-m'))
            ->flip();

        return DemandHistoryImport::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->whereDate('month', '>=', $since->tz($tz)->toDateString())
            ->get()
            ->reject(fn ($import) => $own->has($import->organization_id.'|'.$import->month->format('Y-m')))
            ->map(fn ($import) => (object) [
                'organization_id' => $import->organization_id,
                'created_at' => CarbonImmutable::parse($import->month->format('Y-m').'-15 12:00', $tz)->utc()->toDateTimeString(),
                'status' => self::IMPORTED,
                'units_needed' => $import->bags,
                'blood_type_needed' => $import->blood_type,
            ])
            ->values();
    }

    /**
     * Requests in scope that came from the opt-in demo seeders (demo accounts end in @bloodlink.demo,
     * and the history seeder marks its notes "[Demo history]"), so pages can say the chart is not real demand.
     */
    public static function demoRequests(?Organization $org = null): int
    {
        return BloodRequest::query()
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->where(fn ($q) => $q->where('notes', 'like', '[Demo history]%')
                ->orWhereHas('requester', fn ($q) => $q->where('email', 'like', '%@bloodlink.demo')))
            ->count();
    }

    /**
     * Next month's forecast for each blood type set against the bags on hand now. A blood type is
     * short when more bags are expected to be asked for than are on hand. Only requests for that exact
     * type are counted, units on hand may expire during the month, and compatible types are left out,
     * so this is a prompt to look, not an order. Null when there is not enough data for a forecast.
     *
     * @param  Collection<string, int>  $onHand  bags on hand keyed by blood type
     * @return array{label: string, types: array<string, array{expected: float, onHand: int, short: float}>}|null
     */
    public static function outlook(Organization $org, Collection $onHand, ?CarbonImmutable $now = null): ?array
    {
        $month = self::all($org, $now)['month'];

        if ($month['forecastByType'] === null) {
            return null;
        }

        return [
            'label' => $month['forecastLabel'],
            'types' => collect($month['forecastByType'])->map(fn ($expected, $type) => [
                'expected' => $expected,
                'onHand' => (int) ($onHand[$type] ?? 0),
                'short' => max(0.0, round($expected - (int) ($onHand[$type] ?? 0), 1)),
            ])->all(),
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
