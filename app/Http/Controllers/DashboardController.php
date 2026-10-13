<?php

namespace App\Http\Controllers;

use App\Models\DonationDrive;
use App\Support\UserActivityFeed;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $donorProfile = $user->donorProfile;

        // Real stats from database
        $totalDonations = $user->donations()->count();
        $totalDriveDonations = DB::table('drive_donations')
            ->where('donor_id', $user->id)
            ->where('attended', true)
            ->count();
        
        $stats = [
            'total_donations' => $totalDonations + $totalDriveDonations,
            'expired' => $user->bloodRequests()->where('status', 'expired')->count(),
        ];

        // The requester side: this member's own blood requests
        $requestCounts = $user->bloodRequests()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $requestStats = [
            'total' => (int) $requestCounts->sum(),
            'pending' => (int) ($requestCounts['open'] ?? 0),
            'awaiting_stock' => (int) ($requestCounts['awaiting_stock'] ?? 0),
            'fulfilled' => (int) ($requestCounts['fulfilled'] ?? 0),
        ];

        // Calculate lives saved (1 donation ≈ 3 lives)
        $livesSaved = $stats['total_donations'] * 3;

        // Days since last donation
        $daysSinceLast = 0;
        if ($donorProfile && $donorProfile->last_donation_date) {
            $daysSinceLast = (int) floor(\Carbon\Carbon::parse($donorProfile->last_donation_date)->diffInDays(now()));
        }

        // Donor status based on activity
        $donorStatus = 'New Donor';
        if ($stats['total_donations'] > 20) {
            $donorStatus = 'Elite Donor';
        } elseif ($stats['total_donations'] > 10) {
            $donorStatus = 'Gold Donor';
        } elseif ($stats['total_donations'] > 5) {
            $donorStatus = 'Active Donor';
        }

        // FIX 1: Get nearby donation drives - real query, no fallback
        $nearbyDrives = DonationDrive::with('organization')
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->whereDate('date', '>=', now()->localDate()->toDateString())
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('date')
            ->limit(3)
            ->get()
            ->map(function ($drive) {
                return [
                    'name' => $drive->title,
                    'org' => $drive->organization->org_name ?? null,
                    'url' => route('ui.donationDriveDetails', $drive),
                    'lat' => (float) $drive->latitude,
                    'lng' => (float) $drive->longitude,
                    'distance' => '~', // Placeholder until geolocation calculation is added
                    'date' => $drive->date->format('M d, Y'),
                    'time' => $drive->timeRange(),
                ];
            });

        // Recent activity: the user's own actions plus notifications sent to them
        $recentActivity = UserActivityFeed::forUser($user, 5);

        // Bell: latest notifications, with a badge for the unread ones
        $notifications = $user->notifications()->latest()->take(5)->get();
        $unreadCount = $user->unreadNotifications()->count();

        return view('ui.dashboard', compact(
            'stats',
            'livesSaved',
            'daysSinceLast',
            'donorStatus',
            'nearbyDrives',
            'recentActivity',
            'notifications',
            'unreadCount',
            'requestStats'
        ));
    }
}