<?php

namespace App\Http\Controllers\Organization;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\StockMovement;
use App\Support\DemandForecast;

/**
 * The organization dashboard: requests, stock, drives and demand at a glance.
 */
class DashboardController extends OrganizationController
{
    public function index()
    {
        $org = auth()->user()->organization;

        $requests = BloodRequest::with('requester')
            ->where('organization_id', $org->id)
            ->latest()->limit(4)->get();

        $requestCounts = BloodRequest::where('organization_id', $org->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stock = BloodStock::where('organization_id', $org->id)->get()->keyBy('blood_type');

        // Drives still to come, soonest first.
        $drives = DonationDrive::where('organization_id', $org->id)
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->whereDate('date', '>=', now()->localDate()->toDateString())
            ->withCount(['driveDonations', 'activeSignups'])
            ->orderBy('date')->limit(4)->get();

        $movements = StockMovement::where('organization_id', $org->id)->latest()->limit(5)->get();

        $stats = [
            'pendingRequests' => BloodRequest::where('organization_id', $org->id)
                ->where('status', 'open')
                ->where('priority_confirmed', false)->count(),
            'totalStock' => $stock->sum('units_available'),
            // Same drives as the list below, so cancelled ones are not counted.
            'upcomingDrives' => DonationDrive::where('organization_id', $org->id)
                ->whereIn('status', ['upcoming', 'ongoing'])
                ->whereDate('date', '>=', now()->localDate()->toDateString())->count(),
            'donationsThisWeek' => DriveDonation::whereHas('drive', fn ($q) => $q->where('organization_id', $org->id))
                ->where('created_at', '>=', now()->subWeek())->sum('units_donated'),
        ];

        return view('organization.dashboard', [
            'org' => $org,
            'requests' => $requests,
            'requestCounts' => $requestCounts,
            'stock' => $stock,
            'drives' => $drives,
            'movements' => $movements,
            'stats' => $stats,
            'stockStatus' => $this->stockStatus($stock, $org),
            'forecast' => DemandForecast::all($org),
            'forecastDemo' => DemandForecast::demoRequests($org),
            'bloodTypes' => $this->bloodTypes,
        ]);
    }
}
