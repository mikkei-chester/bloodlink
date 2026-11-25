<?php

namespace App\Support;

use App\Models\LoginEvent;
use App\Models\User;
use App\Notifications\AdminNewDeviceSignIn;
use App\Notifications\AdminSignInLockout;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The sign-in record (table login_events). Written from LoginRequest and the sign-in controller;
 * read by the account's own sign-in page, the organization manager's team page and the admin page.
 * Nothing here changes whether a sign-in works: a failure to write the record is logged and ignored.
 */
class LoginHistory
{
    /**
     * Write one attempt. $user is the account it was for (null when the email has no account).
     * $portal is the portal the account really belongs to, for a successful sign-in.
     */
    public static function record(Request $request, string $result, ?User $user = null, ?string $portal = null): void
    {
        try {
            $user ??= User::where('email', (string) $request->input('email'))->first();
            $device = self::device((string) $request->userAgent());

            $newDevice = $result === LoginEvent::SUCCESS && $user
                && LoginEvent::where('user_id', $user->id)->where('result', LoginEvent::SUCCESS)->exists()
                && ! LoginEvent::where('user_id', $user->id)->where('result', LoginEvent::SUCCESS)->where('device', $device)->exists();

            LoginEvent::create([
                'user_id' => $user?->id,
                'email_attempted' => $user ? null : mb_substr(mb_strtolower(trim((string) $request->input('email'))), 0, 255),
                'result' => $result,
                'tab' => in_array($request->input('portal'), ['donor', 'organization', 'admin'], true) ? $request->input('portal') : null,
                'portal' => $portal,
                'device' => $device,
                'ip' => $request->ip(),
                'new_device' => $newDevice,
                'created_at' => now(),
            ]);

            // An administrator account is worth more to an attacker than any other, so its owner is told
            // about a sign-in from a device it has not been used from before (bell, plus email unless
            // they turned email off). The notification is queued; a failure here never blocks the sign-in.
            if ($newDevice && $user->isAdmin()) {
                $user->notify(new AdminNewDeviceSignIn($device, $request->ip(), now()->toDisplay()->format('M j, Y g:i A')));
            }

            // A lockout of an administrator account means someone is hammering it. Tell its owner once
            // an hour at most (every blocked attempt writes a row, but not an email).
            if ($result === LoginEvent::LOCKED && $user && $user->isAdmin()
                && Cache::add('admin-lockout-alert:'.$user->id, 1, now()->addHour())) {
                $user->notify(new AdminSignInLockout($device, $request->ip(), now()->toDisplay()->format('M j, Y g:i A')));
            }

            // Old rows are cleared as new ones arrive, so there is no job to schedule or forget.
            if (random_int(1, 50) === 1) {
                self::prune();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Delete rows past the retention period (security.login_history_days). */
    public static function prune(): int
    {
        return LoginEvent::where('created_at', '<', now()->subDays((int) config('security.login_history_days', 180)))->delete();
    }

    /**
     * A short, readable device label from the browser's user-agent string: "Chrome on Windows".
     * The full string is never stored.
     */
    public static function device(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'Unknown device';
        }

        $browser = match (true) {
            (bool) preg_match('~Edg(e|A|iOS)?/~', $userAgent) => 'Edge',
            (bool) preg_match('~OPR/|Opera~', $userAgent) => 'Opera',
            (bool) preg_match('~Firefox/|FxiOS/~', $userAgent) => 'Firefox',
            (bool) preg_match('~Chrome/|CriOS/~', $userAgent) => 'Chrome',
            (bool) preg_match('~Safari/~', $userAgent) => 'Safari',
            default => 'Browser',
        };

        $system = match (true) {
            (bool) preg_match('~Android~', $userAgent) => 'Android',
            (bool) preg_match('~iPhone|iPad|iPod~', $userAgent) => 'iOS',
            (bool) preg_match('~Windows~', $userAgent) => 'Windows',
            (bool) preg_match('~Mac OS X|Macintosh~', $userAgent) => 'Mac',
            (bool) preg_match('~CrOS~', $userAgent) => 'Chromebook',
            (bool) preg_match('~Linux~', $userAgent) => 'Linux',
            default => null,
        };

        return $system ? "{$browser} on {$system}" : $browser;
    }

    /**
     * Counts for the last $days days, for a set of accounts (null = every account and every attempt,
     * including those for an email with no account).
     *
     * @param  array<int>|null  $userIds
     * @return array{signins:int, failed:int, locked:int, new_devices:int, wrong_tab:int, unknown:int, last:?Carbon}
     */
    public static function summary(?array $userIds, int $days = 30): array
    {
        $rows = LoginEvent::query()
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->where('created_at', '>=', now()->subDays($days));

        $counts = (clone $rows)->selectRaw(
            "sum(result = 'success') as signins,
             sum(result = 'failed') as failed,
             sum(result = 'locked') as locked,
             sum(new_device = 1) as new_devices,
             sum(result = 'success' and tab is not null and portal is not null and tab <> portal) as wrong_tab,
             sum(user_id is null) as unknown"
        )->first();

        // The latest successful sign-in ever (not only within the window).
        $last = LoginEvent::query()
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->where('result', LoginEvent::SUCCESS)
            ->max('created_at');

        return [
            'signins' => (int) $counts->signins,
            'failed' => (int) $counts->failed,
            'locked' => (int) $counts->locked,
            'new_devices' => (int) $counts->new_devices,
            'wrong_tab' => (int) $counts->wrong_tab,
            'unknown' => (int) $counts->unknown,
            'last' => $last ? Carbon::parse($last) : null,
        ];
    }
}
