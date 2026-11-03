<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * How healthy the stock of each blood type is, from days of supply: units on hand divided by
 * average daily use (units dispatched recently). The cutoffs live in config/blood.php.
 */
class StockStatus
{
    /** Label and badge class for each status. */
    public const META = [
        'out_of_stock' => ['Out of stock', 'ob-badge-red'],
        'critical' => ['Critical', 'ob-badge-red'],
        'low' => ['Low', 'ob-badge-amber'],
        'normal' => ['Normal', 'ob-badge-green'],
        'oversupply' => ['Oversupply', 'ob-badge-blue'],
    ];

    /**
     * The status for one blood type and its days of supply (null when there is no usage to divide by).
     *
     * @return array{0: string, 1: float|null}
     */
    public static function status(int $onHand, float $dailyUse): array
    {
        $c = config('blood.stock');

        if ($onHand <= 0) {
            return ['out_of_stock', null];
        }

        // No dispatches yet: fall back to fixed unit floors.
        if ($dailyUse <= 0) {
            $status = match (true) {
                $onHand < $c['min_units'] => 'critical',
                $onHand < $c['low_units'] => 'low',
                default => 'normal',
            };

            return [$status, null];
        }

        $days = $onHand / $dailyUse;
        $status = match (true) {
            $onHand < $c['min_units'], $days < $c['critical_days'] => 'critical',
            // Inclusive: Canadian Blood Services counts 2-3 days as AMBER, so exactly 3 days is still low.
            $days <= $c['low_days'] => 'low',
            $days <= $c['oversupply_days'] => 'normal',
            default => $onHand >= $c['min_surplus_units'] ? 'oversupply' : 'normal',
        };

        return [$status, round($days, 1)];
    }

    /** Whether a status should be flagged to staff. */
    public static function needsAttention(string $status): bool
    {
        return in_array($status, ['out_of_stock', 'critical', 'low'], true);
    }

    /**
     * Average units dispatched per day for each blood type, for one organization or (null) all of them.
     *
     * @return Collection<string, float>
     */
    public static function dailyUse(?Organization $org = null): Collection
    {
        $days = (int) config('blood.stock.usage_window_days');

        // A newer organization is averaged over the days it has existed, not the full window.
        if ($org?->created_at) {
            $days = max(1, min($days, (int) floor($org->created_at->diffInDays(now())) + 1));
        }

        return StockMovement::where('type', 'DISPATCH')
            ->when($org, fn ($q) => $q->where('organization_id', $org->id))
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('blood_type, -sum(`change`) as units')
            ->groupBy('blood_type')
            ->pluck('units', 'blood_type')
            ->map(fn ($units) => (float) $units / $days);
    }

    /**
     * Status of every blood type given the units on hand. runs_out is the day the type would run out if
     * bags keep going out at the recent daily rate and none come in (null without dispatch history).
     * Advisory: it is never used to order or hold a request.
     *
     * @param  Collection<string, int>  $units  units on hand keyed by blood type
     * @return Collection<string, array{units: int, daily_use: float, days: float|null, runs_out: Carbon|null, status: string, label: string, class: string}>
     */
    public static function forUnits(Collection $units, ?Organization $org = null): Collection
    {
        $use = static::dailyUse($org);

        return $units->map(function ($onHand, $type) use ($use) {
            $daily = (float) ($use[$type] ?? 0);
            [$status, $days] = static::status((int) $onHand, $daily);

            return [
                'units' => (int) $onHand,
                'daily_use' => round($daily, 2),
                'days' => $days,
                'runs_out' => $days !== null ? now()->localDate()->addDays((int) floor($days)) : null,
                'status' => $status,
                'label' => static::META[$status][0],
                'class' => static::META[$status][1],
            ];
        });
    }
}
