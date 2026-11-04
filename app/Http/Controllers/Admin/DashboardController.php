<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockAlert;
use App\Support\DemandForecast;
use App\Support\NearbyFacilities;
use App\Support\StockStatus;
use App\Support\SystemHealth;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        // Donor cards by blood type. Rejected cards are not donors.
        $donorsByType = DonorProfile::where('verification_status', '!=', 'rejected')
            ->selectRaw('blood_type, count(*) as total')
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

        // Blood stock across approved organizations, by type (a suspended or rejected one's shelf is not
        // part of the network).
        $approved = fn ($q) => $q->where('verification_status', 'approved');
        $stockByType = BloodStock::whereHas('organization', $approved)
            ->selectRaw('blood_type, sum(units_available) as total')
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        // Bags requested and bags collected per month, last 6 months. Both in bags, so the two lines
        // compare; months as users see them, starting at midnight Manila time on the 1st, not UTC.
        $since = now()->toDisplay()->startOfMonth()->subMonths(5)->utc();
        $months = collect(range(5, 0))->map(fn ($i) => now()->toDisplay()->startOfMonth()->subMonths($i)->format('Y-m'));
        $byMonth = fn ($rows) => $rows->groupBy(fn ($row) => $row->created_at->toDisplay()->format('Y-m'))
            ->map(fn ($group) => (int) $group->sum('bags'));

        $requestTrend = $byMonth(BloodRequest::where('created_at', '>=', $since)
            ->get(['created_at', 'units_needed as bags']));
        // Every bag taken in, from drives, walk-ins, members and request donations (INTAKE movements),
        // not only drive and request donations. Transfers are left out: moving a bag between two
        // BloodLink facilities collects nothing new.
        $donationTrend = $byMonth(StockMovement::where('type', 'INTAKE')
            ->where('created_at', '>=', $since)
            ->where(fn ($q) => $q->whereNull('reference')->orWhere('reference', 'not like', 'transfer%'))
            ->get(['created_at', 'change as bags']));

        // Every account is exactly one of: admin, organization account, member.
        $totalUsers = User::count();
        $admins = User::where('role', 'admin')->count();
        $orgAccounts = User::where('role', '!=', 'admin')
            ->where(fn ($q) => $q->whereHas('organization')->orWhereHas('staffMembership'))->count();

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

        $health = SystemHealth::checks();

        return view('admin.dashboard', [
            'health' => $health,
            'healthStatus' => SystemHealth::overall($health),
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
                'orgsWithStock'        => BloodStock::whereHas('organization', $approved)->where('units_available', '>', 0)->distinct()->count('organization_id'),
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
