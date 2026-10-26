<?php

namespace App\View\Composers;

use Illuminate\View\View;

/**
 * Unread count for the member layout: the Activity Log item and the phone top bar bell.
 * Opening the Activity Log marks them read, as the organization and admin notification pages do.
 */
class MemberSidebarComposer
{
    public function compose(View $view)
    {
        $view->with([
            'unreadNotificationCount' => auth()->user()?->unreadNotifications()->count() ?? 0,
        ]);
    }
}
