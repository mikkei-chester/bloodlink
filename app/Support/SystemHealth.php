<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Whether BloodLink's background work is running, for the admin dashboard. Emails, stock alerts and the
 * hourly jobs all happen out of sight, so without this nobody notices when the queue worker or the
 * scheduler stops. Each check is ok, warn (worth a look) or bad (something has stopped).
 */
class SystemHealth
{
    /** Cache key the scheduled jobs write after each run (routes/console.php). */
    public const SCHEDULER_KEY = 'bloodlink:scheduler:last_ran';

    /** The jobs run hourly, so two hours without a run means the scheduler is not running. */
    public const SCHEDULER_STALE_MINUTES = 120;

    /** A job waiting longer than this means no queue worker is picking jobs up. */
    public const QUEUE_STALE_MINUTES = 10;

    public const FAILED_WINDOW_DAYS = 7;

    /**
     * @return list<array{key: string, label: string, status: string, detail: string}>
     */
    public static function checks(): array
    {
        // Background work first (these can be "bad"), then whether the records agree with themselves
        // (DataChecks, never worse than "warn").
        return [self::scheduler(), self::queue(), self::failedJobs(), self::mail(), ...DataChecks::checks()];
    }

    /** The worst status among the checks: bad, then warn, then ok. */
    public static function overall(array $checks): string
    {
        $statuses = array_column($checks, 'status');

        return in_array('bad', $statuses, true) ? 'bad' : (in_array('warn', $statuses, true) ? 'warn' : 'ok');
    }

    /** Called by every scheduled job when it finishes. */
    public static function markSchedulerRan(): void
    {
        Cache::forever(self::SCHEDULER_KEY, now()->timestamp);
    }

    private static function scheduler(): array
    {
        $last = Cache::get(self::SCHEDULER_KEY);
        $check = ['key' => 'scheduler', 'label' => 'Hourly jobs'];

        if (! $last) {
            // On a development machine the scheduler is only there when composer dev started it, so
            // "not run yet" is expected; on a real server it means the cron entry is missing.
            $server = app()->isProduction();

            return $check + [
                'status' => $server ? 'warn' : 'ok',
                'detail' => ($server ? 'Have not run yet.' : 'Not started on this machine yet (composer dev starts it).')
                    .' A server runs php artisan schedule:run every minute.',
            ];
        }

        $ago = Carbon::createFromTimestamp($last);
        if ($ago->lt(now()->subMinutes(self::SCHEDULER_STALE_MINUTES))) {
            return $check + ['status' => 'bad', 'detail' => 'Last ran '.$ago->diffForHumans().'. Expired bags, overdue requests and drive dates are not being updated: the scheduler has stopped.'];
        }

        return $check + ['status' => 'ok', 'detail' => 'Last ran '.$ago->diffForHumans().'.'];
    }

    private static function queue(): array
    {
        $check = ['key' => 'queue', 'label' => 'Emails and stock alerts'];

        if (config('queue.default') === 'sync') {
            return $check + ['status' => 'ok', 'detail' => 'Sent straight away (QUEUE_CONNECTION=sync), so no worker is needed.'];
        }

        if (config('queue.default') !== 'database') {
            return $check + ['status' => 'ok', 'detail' => 'The queue is not the database queue, so it cannot be checked here.'];
        }

        $waiting = DB::table(config('queue.connections.database.table', 'jobs'))
            ->whereNull('reserved_at')
            ->where('available_at', '<=', now()->timestamp);
        $count = (clone $waiting)->count();
        $oldest = (clone $waiting)->min('available_at');

        if ($count > 0 && Carbon::createFromTimestamp($oldest)->lt(now()->subMinutes(self::QUEUE_STALE_MINUTES))) {
            return $check + ['status' => 'bad', 'detail' => "{$count} waiting, the oldest since ".Carbon::createFromTimestamp($oldest)->diffForHumans().'. No queue worker is running, so emails and stock alerts are not going out.'];
        }

        return $check + ['status' => 'ok', 'detail' => $count === 0 ? 'Nothing waiting.' : "{$count} waiting, being sent."];
    }

    private static function failedJobs(): array
    {
        $check = ['key' => 'failed', 'label' => 'Failed background work'];
        $table = config('queue.failed.table', 'failed_jobs');
        $since = now()->subDays(self::FAILED_WINDOW_DAYS);

        $count = DB::table($table)->where('failed_at', '>=', $since)->count();
        if ($count === 0) {
            return $check + ['status' => 'ok', 'detail' => 'None in the last '.self::FAILED_WINDOW_DAYS.' days.'];
        }

        $latest = Carbon::parse(DB::table($table)->max('failed_at'));

        return $check + ['status' => 'warn', 'detail' => "{$count} in the last ".self::FAILED_WINDOW_DAYS.' days, the latest '.$latest->diffForHumans().'. Often an email the mail server refused; see php artisan queue:failed.'];
    }

    private static function mail(): array
    {
        $check = ['key' => 'mail', 'label' => 'Email delivery'];

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $detail = 'Emails are written to storage/logs/laravel.log, not sent (MAIL_MAILER='.config('mail.default').'). See README "Email".';

            // Only a problem where real people are meant to get the email.
            return $check + ['status' => app()->isProduction() ? 'warn' : 'ok', 'detail' => $detail];
        }

        return $check + ['status' => 'ok', 'detail' => 'Sent through '.config('mail.default').'.'];
    }
}
