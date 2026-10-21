<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\Organization;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\LowStockAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Opens, raises and closes stock alerts after a stock change (App\Jobs\CheckStockLevel).
 *
 * The status comes from StockStatus, so the thresholds are the ones in config/blood.php. A blood type
 * that falls to low, critical or out of stock opens one alert and the organization's staff are told; it
 * tells them again only if it gets worse, and the alert closes when the type is back to normal.
 * Administrators are told for the statuses in blood.stock_alerts.notify_admins. Donors are never told
 * from here: staff decide whether to call donors. The alert is advisory and never touches a request.
 */
class StockAlerts
{
    /**
     * Check one blood type at one organization. Returns the open alert, or null when stock is fine.
     */
    public static function check(Organization $org, string $bloodType): ?StockAlert
    {
        // One check at a time per type, so two stock changes at once cannot open two alerts. The lock
        // lives in the cache store (Redis when configured, the database otherwise).
        return Cache::lock("stock-alert:{$org->id}:{$bloodType}", 10)
            ->block(5, fn () => self::evaluate($org, $bloodType));
    }

    private static function evaluate(Organization $org, string $bloodType): ?StockAlert
    {
        $onHand = (int) BloodStock::where('organization_id', $org->id)
            ->where('blood_type', $bloodType)
            ->value('units_available');

        $now = StockStatus::forUnits(collect([$bloodType => $onHand]), $org)[$bloodType];

        $open = StockAlert::open()
            ->where('organization_id', $org->id)
            ->where('blood_type', $bloodType)
            ->latest('id')
            ->first();

        if (! StockStatus::needsAttention($now['status'])) {
            if ($open) {
                $open->update(['resolved_at' => now(), 'units_on_hand' => $onHand, 'days_of_supply' => $now['days']]);
                AuditLog::record('Stock Alert Resolved', "{$bloodType} stock at {$org->org_name} is back to {$now['label']} ({$onHand} bag(s)).");
            }

            return null;
        }

        $figures = ['status' => $now['status'], 'units_on_hand' => $onHand, 'days_of_supply' => $now['days']];

        if (! $open) {
            $alert = StockAlert::create(['organization_id' => $org->id, 'blood_type' => $bloodType] + $figures);
            self::notify($org, $alert, false);

            return $alert;
        }

        $worse = StockAlert::SEVERITY[$now['status']] > StockAlert::SEVERITY[$open->status];
        $open->update($figures);

        if ($worse) {
            self::notify($org, $open, true);
        }

        return $open;
    }

    private static function notify(Organization $org, StockAlert $alert, bool $worse): void
    {
        $label = StockStatus::META[$alert->status][0];

        if ($org->user) {
            $org->user->notify(new LowStockAlert($alert, $org, $worse, forAdmin: false));
        }

        $admins = in_array($alert->status, (array) config('blood.stock_alerts.notify_admins'), true)
            ? User::where('role', 'admin')->get()
            : collect();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LowStockAlert($alert, $org, $worse, forAdmin: true));
        }

        AuditLog::record(
            $worse ? 'Stock Alert Raised' : 'Stock Alert Opened',
            "{$alert->blood_type} stock at {$org->org_name} is {$label} ({$alert->units_on_hand} bag(s)). Staff".($admins->isNotEmpty() ? ' and administrators' : '').' were told.'
        );
    }
}
