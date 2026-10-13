<?php

namespace App\Http\Controllers;

use App\Models\DonationDrive;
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
            'fulfilled' => $user->responses()->where('status', 'fulfilled')->count(),
            'pending' => $user->responses()->where('status', 'pending')->count(),
            'expired' => $user->bloodRequests()->where('status', 'expired')->count(),
        ];

        // Calculate lives saved (1 donation ≈ 3 lives)
        $livesSaved = $stats['total_donations'] * 3;

        // Days since last donation
        $daysSinceLast = 0;
        if ($donorProfile && $donorProfile->last_donation_date) {
            $daysSinceLast = \Carbon\Carbon::parse($donorProfile->last_donation_date)->diffInDays(now());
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
            ->whereDate('date', '>=', now()->toDateString())
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('date')
            ->limit(3)
            ->get()
            ->map(function ($drive) {
                return [
                    'name' => $drive->organization->name ?? $drive->title,
                    'lat' => (float) $drive->latitude,
                    'lng' => (float) $drive->longitude,
                    'distance' => '~', // Placeholder until geolocation calculation is added
                    'date' => $drive->date->format('M d, Y'),
                    'time' => ($drive->start_time ?? '8:00 AM') . ' – ' . ($drive->end_time ?? '5:00 PM'),
                ];
            });

        // FIX 2: Recent activity from notifications (already correct query)
        $recentActivity = $user->notifications()
            ->latest()
            ->take(5)
            ->get();

        return view('ui.dashboard', compact(
            'stats',
            'livesSaved',
            'daysSinceLast',
            'donorStatus',
            'nearbyDrives',
            'recentActivity'
        ));
    }
}