<?php

namespace App\Providers;

use App\Support\SystemHealth;
use App\View\Composers\AdminSidebarComposer;
use App\View\Composers\MemberSidebarComposer;
use App\View\Composers\OrgSidebarComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The default pagination view is written for Tailwind, which this app does not compile.
        Paginator::useBootstrapFive();

        // An email the mail server accepted means sending works again: clear the System health warning
        // (SystemHealth::markMailFailed) at once rather than leaving it yellow for a day.
        Event::listen(MessageSent::class, function () {
            if (! in_array(config('mail.default'), ['log', 'array'], true)) {
                Cache::forget(SystemHealth::MAIL_FAILED_KEY);
            }
        });

        // Every password in the app (registration, reset, change): at least 8 characters,
        // with upper and lower case letters and a number.
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());

        $this->configureRateLimits();

        // Behind a tunnel or proxy, take the visitor's IP and https from X-Forwarded-* (config/app.php).
        if (filled($proxies = config('app.trusted_proxies'))) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Dates are stored in UTC; ->toDisplay() converts one to the timezone users see.
        Carbon::macro('toDisplay', function () {
            return $this->copy()->setTimezone(config('app.display_timezone'));
        });

        // The calendar date users are on, as midnight in the app timezone, for comparing
        // with date-only columns: now()->localDate() is "today" in the Philippines.
        Carbon::macro('localDate', function () {
            return static::parse($this->copy()->setTimezone(config('app.display_timezone'))->toDateString());
        });

        // `artisan dev` (composer dev) starts the server, a queue worker and Vite but not the scheduler,
        // so without this BloodLink's jobs in routes/console.php never ran during development.
        if ($this->app->runningInConsole()) {
            DevCommands::artisan('schedule:work', 'scheduler');
        }

        // When the stock-alert pipeline queues on Redis (failover), `artisan dev` also runs a Redis worker.
        // Its own worker keeps reading the default database queue, where jobs land when Redis is down.
        if ($this->app->runningInConsole() && config('blood.stock_alerts.queue_connection') === 'failover') {
            DevCommands::artisan('queue:listen redis --tries=1 --timeout=0', 'queue-redis');
        }

        View::composer('components.layouts.organization', OrgSidebarComposer::class);
        View::composer('components.layouts.admin', AdminSidebarComposer::class);
        View::composer('components.layouts.member', MemberSidebarComposer::class);
    }

    /**
     * Limits in config/security.php. Routes may add stricter ones of their own (throttle:6,1 and so on);
     * each limit is counted separately, and the first one reached answers 429.
     */
    private function configureRateLimits(): void
    {
        // Every web request (bootstrap/app.php): a ceiling per account, or per IP for visitors,
        // so one client cannot tie up the server, plus a lower one for form submissions.
        RateLimiter::for('global', function (Request $request) {
            $who = $request->user() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();

            $limits = [Limit::perMinute(config('security.rate_limits.per_minute'))->by('all|'.$who)];

            if (! $request->isMethodSafe()) {
                $limits[] = Limit::perMinute(config('security.rate_limits.writes_per_minute'))->by('write|'.$who);
            }

            return $limits;
        });

        // Sign-in attempts per IP, whatever emails are tried. LoginRequest separately limits
        // failures per email+IP (Breeze) and per email from any IP.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(config('security.rate_limits.login_per_minute'))->by($request->ip()));
    }
}
