<?php

namespace App\Providers;

use App\View\Composers\AdminSidebarComposer;
use App\View\Composers\MemberSidebarComposer;
use App\View\Composers\OrgSidebarComposer;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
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

        // Every password in the app (registration, reset, change): at least 8 characters,
        // with upper and lower case letters and a number.
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());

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
}
