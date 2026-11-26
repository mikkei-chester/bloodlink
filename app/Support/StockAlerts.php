<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\Organization;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\LowStockAlert;
use App\Support\Simulation\SimulatedWorld;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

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
        // One check at a time per type, so two stock changes at once cannot open two alerts.
        return self::withLock("stock-alert:{$org->id}:{$bloodType}", fn () => self::evaluate($org, $bloodType));
    }

    /**
     * Check every blood type every organization has a stock counter for (bloodlink:check-stock, daily),
     * so a type that drifts low because daily use went up, with no stock change to trigger a check, is
     * still caught. With $simulatedOnly, only the simulated bank of bloodlink:simulate is checked.
     * Returns how many types were checked.
     */
    public static function checkAll(bool $simulatedOnly = false): int
    {
        $checked = 0;

        BloodStock::with('organization')->tap(SimulatedWorld::organizationRows($simulatedOnly))->get()->each(function (BloodStock $stock) use (&$checked) {
            if ($stock->organization) {
                self::check($stock->organization, $stock->blood_type);
                $checked++;
            }
        });

        return $checked;
    }

    /**
     * Run the callback holding a lock from the first lock store that answers (blood.stock_alerts.lock_stores,
     * e.g. Redis then the database). Laravel's failover cache cannot do this for locks: it hands back a
     * Redis lock without contacting Redis, and the error only comes when the lock is taken.
     */
    private static function withLock(string $key, Closure $callback): mixed
    {
        $stores = config('blood.stock_alerts.lock_stores') ?: [null];

        foreach ($stores as $i => $store) {
            try {
                $lock = Cache::store($store)->lock($key, 10);
                $lock->block(5);
            } catch (LockTimeoutException $e) {
                throw $e;
            } catch (Throwable $e) {
                if ($i === array_key_last($stores)) {
                    throw $e;
                }
                Log::warning("Stock alert lock store [{$store}] could not be reached; using the next one.", ['error' => $e->getMessage()]);

                continue;
            }

            try {
                return $callback();
            } finally {
                rescue(fn () => $lock->release(), report: false);
            }
        }

        return null;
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
                AuditLog::system('Stock Alert Resolved', "{$bloodType} stock at {$org->org_name} is back to {$now['label']} ({$onHand} bag(s)).");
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

        // Everyone who works there now: the owner and active staff.
        if (($team = $org->teamUsers())->isNotEmpty()) {
            Notification::send($team, new LowStockAlert($alert, $org, $worse, forAdmin: false));
        }

        $admins = in_array($alert->status, (array) config('blood.stock_alerts.notify_admins'), true)
            ? User::where('role', 'admin')->get()
            : collect();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LowStockAlert($alert, $org, $worse, forAdmin: true));
        }

        AuditLog::system(
            $worse ? 'Stock Alert Raised' : 'Stock Alert Opened',
            "{$alert->blood_type} stock at {$org->org_name} is {$label} ({$alert->units_on_hand} bag(s)). Staff".($admins->isNotEmpty() ? ' and administrators' : '').' were told.'
        );
    }
}
