<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockAlert;
use App\Support\DemandForecast;
use App\Support\NearbyFacilities;
use App\Support\StockStatus;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\Donation;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\Organization;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        // Donors by blood type
        $donorsByType = DonorProfile::selectRaw('blood_type, count(*) as total')
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        // Requests by status
        $requestsByStatus = BloodRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Organizations by verification status
        $orgsByStatus = Organization::selectRaw('verification_status, count(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        // Aggregate blood stock across all orgs, by type
        $stockByType = BloodStock::selectRaw('blood_type, sum(units_available) as total')
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        // Requests posted and donations recorded per month, last 6 months (months as users see them)
        $since = now()->startOfMonth()->subMonths(5);
        $months = collect(range(5, 0))->map(fn ($i) => now()->toDisplay()->startOfMonth()->subMonths($i)->format('Y-m'));
        $byMonth = fn ($dates) => $dates->countBy(fn ($date) => $date->toDisplay()->format('Y-m'));

        $requestTrend = $byMonth(BloodRequest::where('created_at', '>=', $since)->pluck('created_at'));
        $donationTrend = $byMonth(
            DriveDonation::where('attended', true)->where('created_at', '>=', $since)->pluck('created_at')
                ->concat(Donation::where('created_at', '>=', $since)->pluck('created_at'))
        );

        // Every account is exactly one of: admin, organization account, member.
        $totalUsers = User::count();
        $admins = User::where('role', 'admin')->count();
        $orgAccounts = User::where('role', '!=', 'admin')->whereHas('organization')->count();

        $pendingOrganizations = Organization::where('verification_status', 'pending')->count();
        $pendingDonors = DonorProfile::where('verification_status', 'pending')->count();

        // Open automatic stock alerts across every organization, worst first.
        $stockAlerts = StockAlert::open()->with('organization')
            ->orderByRaw("FIELD(status, 'out_of_stock', 'critical', 'low')")->latest('id')
            ->limit(10)->get();

        // For each alert, the nearest facilities with that type to spare (no open alert of their own),
        // so an administrator can point the organization to them. Admins suggest; they never move stock.
        $spare = $stockAlerts->mapWithKeys(fn ($alert) => [
            $alert->id => $alert->organization ? NearbyFacilities::nearest($alert->organization, $alert->blood_type, 2, onlyWithoutAlert: true) : [],
        ]);

        return view('admin.dashboard', [
            'stockAlerts' => $stockAlerts,
            'stockAlertCount' => StockAlert::open()->count(),
            'stockAlertSpare' => $spare,
            'stats' => [
                'pendingOrganizations' => $pendingOrganizations,
                'pendingDonors'        => $pendingDonors,
                'totalUsers'           => $totalUsers,
                'admins'               => $admins,
                'orgAccounts'          => $orgAccounts,
                'members'              => $totalUsers - $admins - $orgAccounts,
                'donorCards'           => (int) $donorsByType->sum(),
                'openRequests'         => (int) ($requestsByStatus['open'] ?? 0) + (int) ($requestsByStatus['awaiting_stock'] ?? 0),
                'unitsInStock'         => (int) $stockByType->sum(),
                'orgsWithStock'        => BloodStock::where('units_available', '>', 0)->distinct()->count('organization_id'),
                'verifiedThisWeek'     => Organization::where('verification_status', 'approved')
                                            ->where('verified_at', '>=', now()->subWeek())->count()
                                        + DonorProfile::where('verification_status', 'approved')
                                            ->where('verified_at', '>=', now()->subWeek())->count(),
            ],
            'pendingOrganizations' => Organization::where('verification_status', 'pending')
                                        ->with('user')->latest()->take(4)->get(),
            'pendingDonors'        => DonorProfile::where('verification_status', 'pending')
                                        ->with('user')->latest()->take(4)->get(),
            'recentActions'        => AuditLog::with('admin')->latest()->take(5)->get(),
            'charts' => [
                'donorsByType'     => collect($bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($donorsByType[$t] ?? 0)]),
                'requestsByStatus' => [
                    'open'           => (int) ($requestsByStatus['open'] ?? 0),
                    'awaiting_stock' => (int) ($requestsByStatus['awaiting_stock'] ?? 0),
                    'fulfilled'      => (int) ($requestsByStatus['fulfilled'] ?? 0),
                    'expired'        => (int) ($requestsByStatus['expired'] ?? 0),
                ],
                'orgsByStatus' => [
                    'approved' => (int) ($orgsByStatus['approved'] ?? 0),
                    'pending'  => (int) ($orgsByStatus['pending'] ?? 0),
                    'rejected' => (int) ($orgsByStatus['rejected'] ?? 0),
                ],
                'stockByType'    => collect($bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($stockByType[$t] ?? 0)]),
                // Status across all organizations, from network-wide days of supply.
                'forecast'       => DemandForecast::all(),
                'forecastDemo'   => DemandForecast::demoRequests(),
                'stockStatus'    => StockStatus::forUnits(collect($bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($stockByType[$t] ?? 0)])),
                'trendLabels'    => $months->map(fn ($m) => \Carbon\Carbon::parse($m . '-01')->format('M Y')),
                'requestTrend'   => $months->map(fn ($m) => $requestTrend[$m] ?? 0),
                'donationTrend'  => $months->map(fn ($m) => $donationTrend[$m] ?? 0),
                'bloodTypes'     => $bloodTypes,
            ],
        ]);
    }
}
