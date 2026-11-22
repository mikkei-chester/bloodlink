<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/**
 * The administrator's notifications (stock alerts for types that ran out, and sign-ins from a new device). Opening the page
 * counts as having seen them, so the sidebar badge clears.
 */
class NotificationController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $user = auth()->user();
        $notifications = $user->notifications()->latest()->paginate(20);

        // Worked out before marking them read, so this page can still show which ones were new.
        $items = $notifications->getCollection()->map(fn ($n) => [
            'title' => $n->data['title'] ?? 'Notification',
            'subtitle' => $n->data['subtitle'] ?? '',
            'at' => $n->created_at,
            'unread' => $n->read_at === null,
            'url' => isset($n->data['stock_alert_id'])
                ? route('admin.dashboard').'#stockAlertsPanel'
                : (isset($n->data['sign_ins']) ? route('admin.sign-ins.index') : null),
            'action' => isset($n->data['stock_alert_id'])
                ? 'See open stock alerts'
                : (isset($n->data['sign_ins']) ? 'See the sign-in history' : null),
        ]);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('admin.notifications', compact('notifications', 'items'));
    }
}
