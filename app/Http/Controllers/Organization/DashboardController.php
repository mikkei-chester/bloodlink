<?php

namespace App\Http\Controllers\Organization;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorCall;
use App\Models\StockAlert;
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

        // Requests still being worked on come first, then the newest of the rest: a list of mostly
        // fulfilled history says nothing about what is happening now.
        $requests = BloodRequest::with('requester')
            ->where('organization_id', $org->id)
            ->orderByRaw("status in ('open', 'awaiting_stock') desc")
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

        $movements = StockMovement::with('drive')->where('organization_id', $org->id)->latest()->limit(5)->get();

        // "Needs your attention": what staff can act on now. It only lists; it never ranks or holds a request.
        $today = now()->localDate();
        $awaitingStock = BloodRequest::where('organization_id', $org->id)
            ->where('status', 'awaiting_stock')->oldest()->get();
        $attention = [
            'priority' => BloodRequest::with('requester')
                ->where('organization_id', $org->id)
                ->where('status', 'open')
                ->where('priority_confirmed', false)
                ->oldest()->limit(3)->get(),
            // Held for stock, and there are now enough bags of the type to release it.
            'fillable' => $awaitingStock
                ->filter(fn ($r) => (int) ($stock[$r->blood_type_needed]->units_available ?? 0) >= $r->units_needed)
                ->values(),
            'alerts' => StockAlert::open()->where('organization_id', $org->id)
                ->orderByRaw("FIELD(status, 'out_of_stock', 'critical', 'low')")->get(),
            'expiring' => BloodUnit::where('organization_id', $org->id)->where('status', 'available')
                ->whereDate('expires_at', '<=', $today->copy()->addDays(config('blood.expiring_soon_days'))->toDateString())
                ->count(),
            'expired' => BloodUnit::where('organization_id', $org->id)->where('status', 'available')
                ->whereDate('expires_at', '<', $today->toDateString())
                ->count(),
        ];

        $stats = [
            'pendingRequests' => BloodRequest::where('organization_id', $org->id)
                ->where('status', 'open')
                ->where('priority_confirmed', false)->count(),
            'totalStock' => $stock->sum('units_available'),
            // Same drives as the list below, so cancelled ones are not counted.
            'upcomingDrives' => DonationDrive::where('organization_id', $org->id)
                ->whereIn('status', ['upcoming', 'ongoing'])
                ->whereDate('date', '>=', now()->localDate()->toDateString())->count(),
            // Every bag received in the last 7 days: drive donations, walk-ins, request donations and transfers.
            'receivedThisWeek' => (int) StockMovement::where('organization_id', $org->id)
                ->where('type', 'INTAKE')
                ->where('created_at', '>=', now()->subWeek())
                ->sum('change'),
        ];

        return view('organization.dashboard', [
            'org' => $org,
            'requests' => $requests,
            'requestCounts' => $requestCounts,
            'stock' => $stock,
            'drives' => $drives,
            'movements' => $movements,
            'stats' => $stats,
            'attention' => $attention,
            // Donor calls still inside the cooldown, so an alert can say it was already called.
            'recentCalls' => DonorCall::where('organization_id', $org->id)
                ->where('created_at', '>=', now()->subHours((int) config('blood.donor_alerts.call_cooldown_hours')))
                ->latest()->get()->unique('blood_type')->keyBy('blood_type'),
            'stockStatus' => $this->stockStatus($stock, $org),
            'forecast' => DemandForecast::all($org),
            'forecastDemo' => DemandForecast::demoRequests($org),
            'bloodTypes' => $this->bloodTypes,
        ]);
    }
}
