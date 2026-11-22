<?php

namespace App\Support;

use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Organization;
use App\Models\User;

/**
 * Read-only checks that BloodLink's records agree with themselves, for the admin dashboard's System
 * health card (SystemHealth::checks() includes them). They only report: nothing here changes data, and
 * the fix stays where it already lives (an organization's "Correct a count" on its stock page, or
 * `php artisan bloodlink:reconcile-stock --fix`).
 *
 * The rules checked are ones the database cannot enforce by itself and the application keeps:
 * the stock counter equals the bags available (the unit ledger is the truth), a bag past its expiry is
 * taken out of stock, and every account is exactly one of administrator, organization account or member.
 * A finding is "warn" (worth a look), never "bad": this is not background work that has stopped, so it
 * must not raise the red banner.
 */
class DataChecks
{
    /** A bag past its expiry is removed by an hourly job, so only one expired by more than this many days is reported. */
    public const EXPIRED_GRACE_DAYS = 1;

    /** How many examples a finding names before saying "and more". */
    private const EXAMPLES = 3;

    /**
     * @return list<array{key: string, label: string, status: string, detail: string}>
     */
    public static function checks(): array
    {
        return [self::stock(), self::expiredBags(), self::accountTypes()];
    }

    /**
     * Counters that differ from the bags actually available, one row each:
     * [organization id, blood type, counter, bags available, bags minus counter].
     * The same comparison `bloodlink:reconcile-stock` reports and fixes.
     *
     * @return list<array{0: int|string, 1: string, 2: int, 3: int, 4: int}>
     */
    public static function stockMismatches(): array
    {
        $units = BloodUnit::where('status', 'available')
            ->selectRaw('organization_id, blood_type, count(*) as total')
            ->groupBy('organization_id', 'blood_type')
            ->get()
            ->keyBy(fn ($r) => $r->organization_id.'|'.$r->blood_type);
        $counters = BloodStock::all()->keyBy(fn ($s) => $s->organization_id.'|'.$s->blood_type);

        $rows = [];
        foreach ($counters->keys()->merge($units->keys())->unique()->sort() as $key) {
            [$orgId, $type] = explode('|', $key);
            $counter = (int) ($counters[$key]->units_available ?? 0);
            $available = (int) ($units[$key]->total ?? 0);
            if ($counter !== $available) {
                $rows[] = [$orgId, $type, $counter, $available, $available - $counter];
            }
        }

        return $rows;
    }

    /** Bags still counted as available although their expiry date passed more than the grace period ago. */
    public static function expiredStillCounted(): int
    {
        $before = now()->localDate()->subDays(self::EXPIRED_GRACE_DAYS)->toDateString();

        return BloodUnit::where('status', 'available')->whereDate('expires_at', '<', $before)->count();
    }

    /**
     * Accounts that break "exactly one of administrator, organization account or member": an
     * administrator with a donor card or an organization, an organization owner or staff member with a
     * donor card, and an owner who is also on the staff. Ids, oldest first.
     *
     * @return list<int>
     */
    public static function accountTypeViolations(): array
    {
        $admins = User::where('role', 'admin')
            ->where(fn ($q) => $q->has('donorProfile')->orHas('organization')->orHas('staffMembership'))
            ->pluck('id');

        $organizationDonors = User::has('donorProfile')
            ->where(fn ($q) => $q->has('organization')->orHas('staffMembership'))
            ->pluck('id');

        $ownerAndStaff = User::has('organization')->has('staffMembership')->pluck('id');

        return $admins->merge($organizationDonors)->merge($ownerAndStaff)->unique()->sort()->values()->all();
    }

    private static function stock(): array
    {
        $check = ['key' => 'data_stock', 'label' => 'Stock counters match the bags'];
        $rows = self::stockMismatches();

        if ($rows === []) {
            return $check + ['status' => 'ok', 'detail' => 'Every blood type at every organization has a counter equal to the bags actually available.'];
        }

        $names = Organization::whereIn('id', collect($rows)->pluck(0)->unique())->pluck('org_name', 'id');
        $examples = collect($rows)->take(self::EXAMPLES)->map(
            fn ($r) => ($names[$r[0]] ?? "Organization #{$r[0]}")." {$r[1]}: counter {$r[2]}, bags {$r[3]}"
        )->implode('; ');
        $more = count($rows) > self::EXAMPLES ? ' and '.(count($rows) - self::EXAMPLES).' more' : '';

        return $check + ['status' => 'warn', 'detail' => count($rows).(count($rows) === 1 ? ' counter differs' : ' counters differ')." from the bags available ({$examples}{$more}). The organization can fix its own under Correct a count on its stock page, or run php artisan bloodlink:reconcile-stock."];
    }

    private static function expiredBags(): array
    {
        $check = ['key' => 'data_expired', 'label' => 'Expired bags taken out of stock'];
        $count = self::expiredStillCounted();

        if ($count === 0) {
            return $check + ['status' => 'ok', 'detail' => 'No bag past its expiry date is still counted as available.'];
        }

        return $check + ['status' => 'warn', 'detail' => "{$count} bag".($count === 1 ? ' is' : 's are').' still counted as available although '.($count === 1 ? 'it' : 'they').' expired more than a day ago. The hourly job takes them out; if this stays, check Hourly jobs above.'];
    }

    private static function accountTypes(): array
    {
        $check = ['key' => 'data_accounts', 'label' => 'Every account is one type'];
        $ids = self::accountTypeViolations();

        if ($ids === []) {
            return $check + ['status' => 'ok', 'detail' => 'Every account is exactly one of administrator, organization account or member.'];
        }

        $shown = collect($ids)->take(self::EXAMPLES)->map(fn ($id) => "#{$id}")->implode(', ');
        $more = count($ids) > self::EXAMPLES ? ' and '.(count($ids) - self::EXAMPLES).' more' : '';

        return $check + ['status' => 'warn', 'detail' => count($ids).' account'.(count($ids) === 1 ? '' : 's')." break the rule that an account is only one of administrator, organization account or member (user {$shown}{$more}). Open them under Users."];
    }
}
