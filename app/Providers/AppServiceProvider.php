<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use App\View\Components\Composers\AdminSidebarComposer;
use App\View\Components\Composers\OrgSidebarComposer;
use Illuminate\Support\ServiceProvider;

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
        // Dates are stored in UTC; ->toDisplay() converts one to the timezone users see.
        Carbon::macro('toDisplay', function () {
            return $this->copy()->setTimezone(config('app.display_timezone'));
        });

        View::composer('components.landingPage.orgSidebar', OrgSidebarComposer::class);
        View::composer('components.landingPage.adminSidebar', AdminSidebarComposer::class);
    }
}
