<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;

/**
 * The organization's notifications (stock alerts and changes to requests), the staff counterpart of the member bell.
 * Opening the page counts as having seen them, so the sidebar badge clears.
 */
class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $org = $user->organization;

        $notifications = $user->notifications()->latest()->paginate(20);

        // Worked out before marking them read, so this page can still show which ones were new.
        $items = $notifications->getCollection()->map(function ($n) {
            [$url, $action] = match (true) {
                isset($n->data['stock_alert_id']) || ($n->data['link'] ?? null) === 'stock' => [route('organization.stock.index'), 'Open the stock page'],
                ($n->data['link'] ?? null) === 'request' => [route('organization.requests.show', $n->data['request_id']), 'Open the request'],
                default => [null, null],
            };

            return [
                'title' => $n->data['title'] ?? 'Notification',
                'subtitle' => $n->data['subtitle'] ?? '',
                'at' => $n->created_at,
                'unread' => $n->read_at === null,
                'url' => $url,
                'action' => $action,
            ];
        });

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('organization.notifications', compact('org', 'notifications', 'items'));
    }
}
