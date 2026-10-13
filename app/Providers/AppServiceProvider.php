<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use App\View\Components\Composers\AdminSidebarComposer;
use App\View\Components\Composers\OrgSidebarComposer;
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

        // Dates are stored in UTC; ->toDisplay() converts one to the timezone users see.
        Carbon::macro('toDisplay', function () {
            return $this->copy()->setTimezone(config('app.display_timezone'));
        });

        // The calendar date users are on, as midnight in the app timezone, for comparing
        // with date-only columns: now()->localDate() is "today" in the Philippines.
        Carbon::macro('localDate', function () {
            return static::parse($this->copy()->setTimezone(config('app.display_timezone'))->toDateString());
        });

        View::composer('components.landingPage.orgSidebar', OrgSidebarComposer::class);
        View::composer('components.landingPage.adminSidebar', AdminSidebarComposer::class);
    }
}
