<?php

namespace App\View\Composers;

use App\Models\DonorProfile;
use App\Models\Organization;
use Illuminate\View\View;

/**
 * Gives the admin layout's sidebar its badge counts: organizations and donor cards
 * waiting for review, and the administrator's unread notifications.
 *
 * Registered in AppServiceProvider, so every admin page gets the same numbers.
 */
class AdminSidebarComposer
{
    public function compose(View $view)
    {
        $view->with([
            'pendingOrgCount' => Organization::where('verification_status', 'pending')->count(),
            'pendingDonorCount' => DonorProfile::where('verification_status', 'pending')->count(),
            'unreadNotificationCount' => auth()->user()?->unreadNotifications()->count() ?? 0,
        ]);
    }
}
