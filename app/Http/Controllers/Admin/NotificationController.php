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
            'url' => match (true) {
                isset($n->data['stock_alert_id']) => route('admin.dashboard').'#stockAlertsPanel',
                isset($n->data['sign_ins']) => route('admin.sign-ins.index'),
                in_array($n->data['review'] ?? null, ['organizations', 'donors'], true) => route("admin.{$n->data['review']}.index", ['status' => 'pending']),
                default => null,
            },
            'action' => match (true) {
                isset($n->data['stock_alert_id']) => 'See open stock alerts',
                isset($n->data['sign_ins']) => 'See the sign-in history',
                ($n->data['review'] ?? null) === 'organizations' => 'Review organizations',
                ($n->data['review'] ?? null) === 'donors' => 'Review donor cards',
                default => null,
            },
        ]);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('admin.notifications', compact('notifications', 'items'));
    }
}
