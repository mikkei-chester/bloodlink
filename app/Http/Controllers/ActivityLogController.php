<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Get all notifications for the user
        $allNotifications = $user->notifications()->latest()->get();
        
        // Map notifications to activity log format
        $activities = $allNotifications->map(function ($notification) {
            // Determine icon, type, and color based on notification type
            $type = 'account';
            $icon = 'bell-fill';
            $color = 'primary';
            
            // Map notification types to activity types
            if (str_contains($notification->type, 'BloodRequest')) {
                $type = 'request';
                $icon = 'file-earmark-plus';
                $color = 'primary';
            } elseif (str_contains($notification->type, 'Donation')) {
                $type = 'donation';
                $icon = 'droplet-fill';
                $color = 'success';
            } elseif (str_contains($notification->type, 'Verification')) {
                $type = 'account';
                $icon = 'check-circle-fill';
                $color = 'success';
            }
            
            return [
                'icon' => $icon,
                'label' => $notification->data['title'] ?? 'Notification',
                'desc' => $notification->data['subtitle'] ?? $notification->data['message'] ?? '',
                'type' => $type,
                'color' => $color,
                'when' => $notification->created_at->format('M d, Y · g:i A'),
            ];
        });
        
        $typeLabels = ['all' => 'All', 'account' => 'Account', 'request' => 'Requests', 'donation' => 'Donations'];
        $counts = $activities->countBy('type');
        
        return view('ui.activity-log', compact('activities', 'typeLabels', 'counts'));
    }
}
