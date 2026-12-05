<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\DonationDrive;
use App\Models\LoginEvent;
use App\Support\RequestProgress;
use App\Support\UserActivityFeed;
use App\Support\UserDonationHistory;
use Carbon\Carbon;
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
            'expired' => (int) ($requestCounts['expired'] ?? 0),
        ];

        // The newest request still in progress and the step it is on, for the strip above the tiles.
        $requestsInProgress = $user->bloodRequests()->with('organization')
            ->whereIn('status', ['open', 'awaiting_stock'])->latest()->get();
        $activeRequest = $requestsInProgress->first();
        // Where it stands in plain words (the step list's "current" step is a step name, not a state).
        $activeStep = $activeRequest ? RequestProgress::summary($activeRequest) : null;

        // Calculate lives saved (1 donation ≈ 3 lives)
        $livesSaved = $stats['total_donations'] * 3;

        // Units given across drive and request donations
        $unitsDonated = (int) UserDonationHistory::forUser($user)->sum('units');

        // Days since last donation (null when there is none on record)
        $daysSinceLast = null;
        $lastDonationDate = null;
        if ($donorProfile && $donorProfile->last_donation_date) {
            $last = Carbon::parse($donorProfile->last_donation_date);
            $daysSinceLast = (int) floor($last->diffInDays(now()->localDate()));
            $lastDonationDate = $last->format('M j, Y');
        }

        // When they can give again: the donation interval (config/blood.php) after the last donation.
        $nextEligible = UserDonationHistory::nextEligible($donorProfile);

        // Donor status based on activity
        $donorStatus = 'New Donor';
        if ($stats['total_donations'] > 20) {
            $donorStatus = 'Elite Donor';
        } elseif ($stats['total_donations'] > 10) {
            $donorStatus = 'Gold Donor';
        } elseif ($stats['total_donations'] > 5) {
            $donorStatus = 'Active Donor';
        }

        // Progress to the next status, from the same thresholds as above
        $nextTier = null;
        foreach ([6 => 'Active Donor', 11 => 'Gold Donor', 21 => 'Elite Donor'] as $target => $label) {
            if ($stats['total_donations'] < $target) {
                $nextTier = [
                    'label' => $label,
                    'target' => $target,
                    'remaining' => $target - $stats['total_donations'],
                    'percent' => (int) round($stats['total_donations'] / $target * 100),
                ];
                break;
            }
        }

        // The next three upcoming drives. Drives with no map position still count, now that no map is drawn here (Find a Drive has it).
        $nearbyDrives = DonationDrive::with('organization')
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->whereDate('date', '>=', now()->localDate()->toDateString())
            ->orderBy('date')
            ->limit(3)
            ->get()
            ->map(function ($drive) {
                return [
                    'name' => $drive->title,
                    'org' => $drive->organization->org_name ?? null,
                    'url' => route('ui.donationDriveDetails', $drive),
                    'date' => $drive->date->format('M d, Y'),
                    'time' => $drive->timeRange(),
                ];
            });

        // Recent activity: the user's own actions plus notifications sent to them
        $recentActivity = UserActivityFeed::forUser($user, 4, onePerDrive: true);

        // "Welcome back" only to someone who has signed in before; a new account arrives from sign-up, which
        // writes no sign-in row.
        $welcomeBack = LoginEvent::where('user_id', $user->id)->where('result', LoginEvent::SUCCESS)->exists();

        // Bell: latest notifications, with a badge for the unread ones
        $notifications = $user->notifications()->latest()->take(5)->get();
        $unreadCount = $user->unreadNotifications()->count();

        return view('member.dashboard', compact(
            'stats',
            'livesSaved',
            'daysSinceLast',
            'donorStatus',
            'nearbyDrives',
            'recentActivity',
            'notifications',
            'unreadCount',
            'requestStats',
            'unitsDonated',
            'lastDonationDate',
            'nextTier',
            'nextEligible',
            'donorProfile',
            'requestsInProgress',
            'welcomeBack',
            'activeRequest',
            'activeStep'
        ));
    }
}
