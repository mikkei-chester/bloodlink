<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Groups audit_logs entries by what they are about, so the audit pages can show requests, drive
 * sign-ups, stock changes and account changes on their own. Entries are matched on the start of the
 * action name (SQL LIKE), so a new action named like its neighbours lands in the right group;
 * anything unmatched is "Other". Sign-ins are not here: they live in login_events (the Sign-ins pages).
 */
class AuditCategories
{
    /** key => [label, action patterns] */
    public const ALL = [
        'requests' => ['Blood requests', ['Request%', 'Priority%', 'Dispatch%', 'Donor Response%', 'Donors Alerted']],
        'drives' => ['Drive sign-ups and check-ins', ['Drive%', 'Donation Logged', 'Donation Removed']],
        'stock' => ['Stock changes', ['Stock%', 'Units%', 'Donor Look-back', 'Donors Called']],
        'accounts' => ['Accounts and staff', [
            'Account%', 'Organization%', 'Staff%', 'Role Changed', 'User Deleted', 'Email Confirmed', 'Password%',
            'Profile%', 'Donor Verified', 'Donor Rejected', 'Donor Card%', 'Donor Availability%', 'Data Exported',
        ]],
    ];

    /** @return array<string, string> key => label, with "other" last */
    public static function labels(): array
    {
        return collect(self::ALL)->map(fn ($c) => $c[0])->all() + ['other' => 'Other'];
    }

    public static function valid(?string $key): ?string
    {
        return $key !== null && array_key_exists($key, self::labels()) ? $key : null;
    }

    /** Limit an audit_logs query to one group. */
    public static function scope(Builder $query, ?string $key): Builder
    {
        if ($key === null) {
            return $query;
        }

        if ($key === 'other') {
            $all = collect(self::ALL)->flatMap(fn ($c) => $c[1]);

            return $query->where(fn ($q) => $all->each(fn ($p) => $q->where('action', 'not like', $p)));
        }

        return $query->where(fn ($q) => collect(self::ALL[$key][1])->each(fn ($p) => $q->orWhere('action', 'like', $p)));
    }

    /**
     * Entries per group for a base query (without any group filter), keyed like labels().
     *
     * @return array<string, int>
     */
    public static function counts(Builder $base): array
    {
        $counts = [];
        foreach (array_keys(self::labels()) as $key) {
            $counts[$key] = self::scope(clone $base, $key)->count();
        }

        return $counts;
    }

    /** The group an action belongs to, for code that has a name rather than a query. */
    public static function of(string $action): string
    {
        foreach (self::ALL as $key => [, $patterns]) {
            foreach ($patterns as $pattern) {
                $prefix = strtolower(rtrim($pattern, '%'));
                $matches = str_ends_with($pattern, '%')
                    ? str_starts_with(strtolower($action), $prefix)
                    : strtolower($action) === $prefix;

                if ($matches) {
                    return $key;
                }
            }
        }

        return 'other';
    }
}
