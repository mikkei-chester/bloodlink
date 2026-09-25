<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\DonorProfile;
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

        // Requests posted per month, last 6 months
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
        $trendRaw = BloodRequest::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, count(*) as total")
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('month')
            ->pluck('total', 'month');
        $requestsTrend = $months->mapWithKeys(fn ($m) => [$m => $trendRaw[$m] ?? 0]);

        return view('admin.dashboard', [
            'stats' => [
                'pendingOrganizations' => Organization::where('verification_status', 'pending')->count(),
                'pendingDonors'        => DonorProfile::where('verification_status', 'pending')->count(),
                'totalUsers'           => User::count(),
                'verifiedThisWeek'     => Organization::where('verification_status', 'approved')
                                            ->where('verified_at', '>=', now()->subWeek())->count()
                                        + DonorProfile::where('verification_status', 'approved')
                                            ->where('verified_at', '>=', now()->subWeek())->count(),
            ],
            'pendingOrganizations' => Organization::where('verification_status', 'pending')
                                        ->with('user')->latest()->take(5)->get(),
            'pendingDonors'        => DonorProfile::where('verification_status', 'pending')
                                        ->with('user')->latest()->take(5)->get(),
            'charts' => [
                'donorsByType'     => collect($bloodTypes)->map(fn ($t) => $donorsByType[$t] ?? 0),
                'requestsByStatus' => [
                    'open'           => $requestsByStatus['open'] ?? 0,
                    'awaiting_stock' => $requestsByStatus['awaiting_stock'] ?? 0,
                    'fulfilled'      => $requestsByStatus['fulfilled'] ?? 0,
                    'expired'        => $requestsByStatus['expired'] ?? 0,
                ],
                'orgsByStatus' => [
                    'pending'  => $orgsByStatus['pending'] ?? 0,
                    'approved' => $orgsByStatus['approved'] ?? 0,
                    'rejected' => $orgsByStatus['rejected'] ?? 0,
                ],
                'stockByType'   => collect($bloodTypes)->map(fn ($t) => $stockByType[$t] ?? 0),
                'trendLabels'   => $months->map(fn ($m) => \Carbon\Carbon::parse($m . '-01')->format('M')),
                'trendData'     => $requestsTrend->values(),
                'bloodTypes'    => $bloodTypes,
            ],
        ]);
    }
}