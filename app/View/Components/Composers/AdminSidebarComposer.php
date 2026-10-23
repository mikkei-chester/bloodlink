<?php

namespace App\View\Components\Composers;

use App\Models\DonorProfile;
use App\Models\Organization;
use Illuminate\View\View;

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
