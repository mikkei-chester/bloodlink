<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\StockMovement;
use App\Models\AuditLog;
use App\Support\DemandForecast;
use App\Support\DonorAlerts;
use App\Support\StockStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    protected $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    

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
            'upcomingDrives' => DonationDrive::where('organization_id', $org->id)
                ->where('date', '>=', now()->localDate()->toDateString())->count(),
            'donationsThisWeek' => DriveDonation::whereHas('drive', fn ($q) =>
                $q->where('organization_id', $org->id))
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

    /**
     * Units on hand and their status (days of supply) for every blood type.
     */
    private function stockStatus($stock, $org)
    {
        $units = collect($this->bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($stock[$t]->units_available ?? 0)]);

        return StockStatus::forUnits($units, $org);
    }

    public function driveIndex()
    {
        $org = auth()->user()->organization;

        $drives = DonationDrive::where('organization_id', $org->id)
            ->withCount(['driveDonations', 'activeSignups'])
            ->orderBy('date', 'desc')
            ->get();

        return view('organization.donation-drive', [
            'org' => $org,
            'drives' => $drives,
        ]);
    }

    public function createDrive()
    {
        return view('organization.donation-drive-create', [
            'org' => auth()->user()->organization,
        ]);
    }

    public function driveShow(DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        $donations = $drive->driveDonations()->with('donor')->latest()->get();
        $attended = $donations->where('attended', true);
        $byType = $attended->groupBy('blood_type')->map->sum('units_donated');

        // Sign-ups, each with what became of it. Attendance is read from the logged donations:
        // a sign-up with no donation on a completed drive is a no-show.
        $loggedByDonor = $donations->whereNotNull('donor_id')->keyBy('donor_id');
        $signups = $drive->activeSignups()->with('user.donorProfile')->oldest()->get()
            ->map(function ($signup) use ($loggedByDonor, $drive) {
                $logged = $loggedByDonor->get($signup->user_id);

                $signup->outcome = match (true) {
                    $logged && $logged->attended => 'attended',
                    (bool) $logged, $drive->status === 'completed' => 'no_show',
                    default => 'signed_up',
                };

                return $signup;
            });

        $stats = [
            'unitsCollected' => $attended->sum('units_donated'),
            'donorsAttended' => $attended->count(),
            'noShows' => $donations->where('attended', false)->count()
                + $signups->filter(fn ($s) => $s->outcome === 'no_show' && ! $loggedByDonor->has($s->user_id))->count(),
            'totalLogged' => $donations->count(),
        ];

        return view('organization.donation-drive-show', [
            'org' => $org,
            'drive' => $drive,
            'donations' => $donations,
            'signups' => $signups,
            'byType' => $byType,
            'stats' => $stats,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function driveReports(Request $request)
    {
        $org = auth()->user()->organization;

        $query = DonationDrive::where('organization_id', $org->id)
            ->withCount(['driveDonations as donors_attended' => fn ($q) => $q->where('attended', true)])
            ->withSum(['driveDonations as units_collected' => fn ($q) => $q->where('attended', true)], 'units_donated');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('city', 'like', '%' . $request->search . '%');
            });
        }
        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->to);
        }

        $drives = $query->orderBy('date', 'desc')->get();

        $completedCount = $drives->where('status', 'completed')->count();

        $stats = [
            'totalDrives' => $drives->count(),
            'unitsCollected' => $drives->sum('units_collected'),
            'donorsReached' => $drives->sum('donors_attended'),
            'avgUnitsPerDrive' => $completedCount > 0
                ? round($drives->where('status', 'completed')->sum('units_collected') / $completedCount)
                : 0,
        ];

        return view('organization.donation-report', [
            'org' => $org,
            'drives' => $drives,
            'stats' => $stats,
        ]);
    }

    public function bloodRequests(Request $request)
    {
        $org = auth()->user()->organization;

        $filterStatus = $request->input('status', 'all');
        $filterUrgency = $request->input('urgency', 'all');
        $filterType = $request->input('blood_type', 'all');
        $filterSearch = $request->input('search', '');

        $query = BloodRequest::with('requester')
            ->where('organization_id', $org->id);

        $counts = [
            'all'            => (clone $query)->count(),
            'open'           => (clone $query)->where('status', 'open')->count(),
            'awaiting_stock' => (clone $query)->where('status', 'awaiting_stock')->count(),
            'fulfilled'      => (clone $query)->where('status', 'fulfilled')->count(),
            'expired'        => (clone $query)->where('status', 'expired')->count(),
        ];

        if ($filterStatus !== 'all') {
            $query->where('status', $filterStatus);
        }

        // Priority is whatever the organization set; requests it has not reviewed yet have none.
        if ($filterUrgency === 'unset') {
            $query->where('priority_confirmed', false);
        } elseif (in_array($filterUrgency, ['low', 'medium', 'critical'], true)) {
            $query->where('priority_confirmed', true)->where('confirmed_urgency', $filterUrgency);
        }

        if ($filterType !== 'all') {
            $query->where('blood_type_needed', $filterType);
        }

        if (!empty($filterSearch)) {
            $query->whereHas('requester', function ($q) use ($filterSearch) {
                $q->where('name', 'like', '%' . $filterSearch . '%');
            });
        }

        $requests = $query->latest()->paginate(10);

        $stockByType = BloodStock::where('organization_id', $org->id)
            ->pluck('units_available', 'blood_type');

        return view('organization.blood-requests', [
            'org'        => $org,
            'requests'   => $requests,
            'counts'     => $counts,
            'bloodTypes' => $this->bloodTypes,
            'stockByType' => $stockByType,
        ]);
    }

    public function showRequest(BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        $bloodRequest->load('requester', 'donations.donor', 'responses.donor.donorProfile');

        // The bags issued to this request, so each one can be traced back to its source.
        $issuedBags = BloodUnit::where('dispatched_request_id', $bloodRequest->id)->orderBy('unit_number')->get();
        
        // Calculate current stock for comparison
        $currentStock = BloodStock::where('organization_id', $org->id)
            ->where('blood_type', $bloodRequest->blood_type_needed)
            ->first();

        // Waiting for stock: other blood banks that have the type, to refer the requester or arrange a transfer.
        $nearby = $bloodRequest->status === 'awaiting_stock' ? \App\Support\NearbyFacilities::withStockFor($bloodRequest) : [];

        return view('organization.blood-request-show', compact('bloodRequest', 'currentStock', 'issuedBags', 'nearby'));
    }

    public function confirmPriority(Request $request, BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        if ($bloodRequest->status !== 'open') {
            return back()->with('error', 'Priority can only be confirmed on open requests.');
        }

        $data = $request->validate([
            'confirmed_urgency' => 'required|in:low,medium,critical',
        ]);

        $bloodRequest->update([
            'confirmed_urgency'  => $data['confirmed_urgency'],
            'priority_confirmed' => true,
        ]);

        $bloodRequest->requester?->notify(new \App\Notifications\BloodRequestStatusUpdated(
            $bloodRequest, 'priority_confirmed', $data['confirmed_urgency']
        ));

        AuditLog::record('Priority Confirmed', "Request #{$bloodRequest->id} ({$bloodRequest->blood_type_needed}) set to {$data['confirmed_urgency']}.");

        return back()->with('success', 'Priority confirmed.');
    }

    public function dispatchRequest(BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        return DB::transaction(function () use ($org, $bloodRequest) {
            // Lock the request, then its stock row, so two dispatches cannot both pass the checks.
            $bloodRequest = BloodRequest::whereKey($bloodRequest->id)->lockForUpdate()->first();

            if (!$bloodRequest->priority_confirmed) {
                return back()->with('error', 'You must confirm priority before dispatching.');
            }

            if ($bloodRequest->status === 'fulfilled') {
                return back()->with('error', 'This request has already been dispatched.');
            }

            if ($bloodRequest->status === 'expired') {
                return back()->with('error', 'This request has expired and can no longer be dispatched.');
            }

            $stock = BloodStock::where('organization_id', $org->id)
                ->where('blood_type', $bloodRequest->blood_type_needed)
                ->lockForUpdate()
                ->first();

            // FIFO: oldest non-expired available units first (soonest expiry, then earliest intake).
            $batch = BloodUnit::where('organization_id', $org->id)
                ->where('blood_type', $bloodRequest->blood_type_needed)
                ->where('status', 'available')
                ->whereDate('expires_at', '>=', now()->localDate()->toDateString())
                ->orderBy('expires_at')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->limit($bloodRequest->units_needed)
                ->get();

            // What can actually be issued: unexpired units, never more than the counter says.
            $available = min($batch->count(), $stock->units_available ?? 0);

            if ($available < $bloodRequest->units_needed) {
                $bloodRequest->update(['status' => 'awaiting_stock']);

                $bloodRequest->requester?->notify(new \App\Notifications\BloodRequestStatusUpdated(
                    $bloodRequest, 'awaiting_stock'
                ));

                AuditLog::record('Dispatch Blocked', "Request #{$bloodRequest->id} blocked — insufficient {$bloodRequest->blood_type_needed} stock (had {$available}, needed {$bloodRequest->units_needed}).");

                // Waiting for stock: tell matching donors nearby, unless they were told when it was posted.
                DonorAlerts::forRequest($bloodRequest, $available);

                return back()->with('error', "Not enough {$bloodRequest->blood_type_needed} stock to dispatch (have {$available}, need {$bloodRequest->units_needed}). The request is now awaiting stock.");
            }

            BloodUnit::whereIn('id', $batch->pluck('id'))->update(['status' => 'used', 'dispatched_request_id' => $bloodRequest->id]);
            $stock->decrement('units_available', $bloodRequest->units_needed);

            StockMovement::create([
                'organization_id'  => $org->id,
                'blood_type'       => $bloodRequest->blood_type_needed,
                'type'             => 'DISPATCH',
                'change'           => -$bloodRequest->units_needed,
                'user_id'          => auth()->id(),
                'blood_request_id' => $bloodRequest->id,
                'reference'        => "Request dispatch · req:#{$bloodRequest->id}",
            ]);

            $bloodRequest->update(['status' => 'fulfilled', 'dispatched_at' => now(), 'dispatched_by' => auth()->id()]);

            $bloodRequest->requester?->notify(new \App\Notifications\BloodRequestStatusUpdated(
                $bloodRequest, 'dispatched'
            ));

            AuditLog::record('Request Dispatched', "Request #{$bloodRequest->id} fulfilled — {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} deducted.");

            return back()->with('success', "Blood request dispatched — {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} deducted from stock.");
        });
    }

    public function expireRequest(BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        if ($bloodRequest->status === 'expired') {
            return back()->with('error', 'This request is already marked as expired.');
        }

        if (!in_array($bloodRequest->status, ['open', 'awaiting_stock'])) {
            return back()->with('error', 'Only open or awaiting stock requests can be manually expired.');
        }

        $bloodRequest->update(['status' => 'expired']);

        $bloodRequest->requester?->notify(new \App\Notifications\BloodRequestStatusUpdated(
            $bloodRequest, 'expired'
        ));

        AuditLog::record('Request Expired', "Request #{$bloodRequest->id} manually marked as expired.");

        return back()->with('success', 'Blood request marked as expired.');
    }


    public function stock()
    {
        $org = auth()->user()->organization;

        $stock = BloodStock::where('organization_id', $org->id)->get()->keyBy('blood_type');

        // Only the latest few are shown here; the full history has its own page.
        $movements = StockMovement::with('actor')
            ->where('organization_id', $org->id)
            ->latest()
            ->limit(6)
            ->get();

        $movementTotal = StockMovement::where('organization_id', $org->id)->count();

        $expiringUnits = BloodUnit::with('donor')
            ->where('organization_id', $org->id)
            ->where('status', 'available')
            // Already expired units are included so they can be discarded.
            ->whereDate('expires_at', '<=', now()->localDate()->addDays(config('blood.expiring_soon_days'))->toDateString())
            ->orderBy('expires_at')
            ->orderBy('created_at')
            ->get();

        $stats = [
            'totalStock'    => $stock->sum('units_available'),
            'expiringSoon'  => $expiringUnits->count(),
            'unitsThisWeek' => (int) StockMovement::where('organization_id', $org->id)
                ->where('type', 'INTAKE')
                ->where('created_at', '>=', now()->startOfWeek())
                ->sum('change'),
            'wastage'       => $this->wastage($org),
        ];

        return view('organization.blood-stock', [
            'org'           => $org,
            'stock'         => $stock,
            'movements'     => $movements,
            'movementTotal' => $movementTotal,
            'expiringUnits' => $expiringUnits,
            'stats'         => $stats,
            'stockStatus'   => $this->stockStatus($stock, $org),
            // Next month's expected requests against bags on hand (advisory, never used to rank requests).
            'openAlerts'    => \App\Models\StockAlert::open()->where('organization_id', $org->id)
                ->orderByRaw("FIELD(status, 'out_of_stock', 'critical', 'low')")->latest('id')->get(),
            'outlook'       => DemandForecast::outlook($org, $stock->map(fn ($s) => (int) $s->units_available)),
            'forecastDemo'  => DemandForecast::demoRequests($org),
            // Donor calls still inside the cooldown, so the page can say when each type was last called.
            'recentCalls'   => \App\Models\DonorCall::where('organization_id', $org->id)
                ->where('created_at', '>=', now()->subHours((int) config('blood.donor_alerts.call_cooldown_hours')))
                ->latest()->get()->unique('blood_type')->keyBy('blood_type'),
            'bloodTypes'    => $this->bloodTypes,
        ]);
    }

    /**
     * Units discarded (expired or unusable) against units taken in over the wastage window.
     */
    private function wastage($org): array
    {
        $since = now()->subDays(config('blood.wastage_window_days'));
        $totals = StockMovement::where('organization_id', $org->id)
            ->whereIn('type', ['INTAKE', 'DISCARD'])
            ->where('created_at', '>=', $since)
            ->selectRaw('type, sum(abs(`change`)) as units')
            ->groupBy('type')
            ->pluck('units', 'type');

        $intake = (int) ($totals['INTAKE'] ?? 0);
        $discarded = (int) ($totals['DISCARD'] ?? 0);

        return [
            'discarded' => $discarded,
            'intake' => $intake,
            'percent' => $intake > 0 ? round($discarded / $intake * 100, 1) : null,
            'days' => (int) config('blood.wastage_window_days'),
        ];
    }

    public function stockMovements(Request $request)
    {
        $org = auth()->user()->organization;

        $types = ['INTAKE', 'DISPATCH', 'DISCARD', 'ADJUST'];
        $type = in_array($request->input('type'), $types, true) ? $request->input('type') : null;
        $bloodType = in_array($request->input('blood_type'), $this->bloodTypes, true) ? $request->input('blood_type') : null;

        $movements = StockMovement::with('actor')
            ->where('organization_id', $org->id)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($bloodType, fn ($q) => $q->where('blood_type', $bloodType))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('organization.stock-movements', [
            'org' => $org,
            'movements' => $movements,
            'types' => $types,
            'type' => $type,
            'bloodType' => $bloodType,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function recordIntake(Request $request)
    {
        $org = auth()->user()->organization;

        // Sources: walk_in is a donor without a BloodLink account (name typed by staff), drive is a
        // registered member found by search (the stored value keeps its old name; donations at one of
        // the organization's drives are logged from the drive's page), transfer is bags from another facility.
        $today = now()->localDate();
        $data = $request->validate([
            'blood_type'   => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units'        => 'required|integer|min:1|max:100',
            'source'       => 'nullable|string|in:drive,walk_in,transfer',
            'reference_id' => 'nullable|required_if:source,drive|integer',
            'walk_in_name' => 'nullable|string|max:255',
            'collected_on' => 'nullable|date|before_or_equal:' . $today->toDateString() . '|after:' . $today->copy()->subYear()->toDateString(),
            'expires_at'   => 'nullable|date|before:' . $today->copy()->addYear()->toDateString(),
            'volume_ml'    => 'nullable|integer|min:' . config('blood.bag_volume_min_ml') . '|max:' . config('blood.bag_volume_max_ml'),
        ], [
            'reference_id.required_if' => 'Choose the registered member who gave the blood, or pick "Walk-in donor" instead.',
        ]);

        $source = $data['source'] ?? 'walk_in';
        $volume = (int) ($data['volume_ml'] ?? config('blood.bag_volume_ml'));
        $units = (int) $data['units'];

        // Without an expiry date from the bag's label, the bag keeps the configured shelf life from the
        // day it was collected (today unless staff say otherwise). Bags already past it are refused.
        $collectedOn = isset($data['collected_on']) ? \Illuminate\Support\Carbon::parse($data['collected_on']) : $today;
        $expiresAt = $data['expires_at'] ?? $collectedOn->copy()->addDays(config('blood.shelf_life_days'))->toDateString();
        if ($expiresAt <= $today->toDateString()) {
            return back()->withInput()->withErrors(['expires_at' => 'These bags would already be expired. Check the collection date or the expiry date on the label.']);
        }

        // A registered donor must be a member; admin and organization accounts are never credited.
        // A transfer's reference is another facility's number, never a donor.
        $donorId = null;
        $reference = null;
        if ($source === 'drive') {
            if (! \App\Models\User::find($data['reference_id'])?->isMember()) {
                return back()->withInput()->withErrors(['reference_id' => 'Only a BloodLink member can be recorded as the donor.']);
            }
            $donorId = (int) $data['reference_id'];
            $reference = 'registered donor';
        } elseif ($source === 'transfer' && ! empty($data['reference_id'])) {
            $reference = 'transfer #' . $data['reference_id'];
        } elseif ($source === 'walk_in' && filled($data['walk_in_name'] ?? null)) {
            $reference = 'walk-in: ' . trim($data['walk_in_name']);
        }

        $numbers = DB::transaction(function () use ($org, $data, $source, $expiresAt, $donorId, $reference, $units, $volume) {
            $numbers = [];
            for ($i = 0; $i < $units; $i++) {
                $numbers[] = BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type'      => $data['blood_type'],
                    'volume_ml'       => $volume,
                    'source'          => $source,
                    'donor_id'        => $donorId,
                    'expires_at'      => $expiresAt,
                    'status'          => 'available',
                ])->unit_number;
            }

            $stock = BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            );
            $stock->increment('units_available', $data['units']);

            $via = ['walk_in' => 'a walk-in donor', 'drive' => 'a registered donor', 'transfer' => 'a transfer'][$source];
            AuditLog::record('Stock Intake', "Added {$data['units']} bag(s) of {$data['blood_type']} from {$via} (" . self::bagRange($numbers) . ').');

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type'      => $data['blood_type'],
                'type'            => 'INTAKE',
                'change'          => $units,
                'user_id'         => auth()->id(),
                'reference'       => $reference ?? str_replace('_', ' ', $source),
            ]);

            return $numbers;
        });

        return back()->with('success', "Added {$units} bag(s) of {$data['blood_type']} to stock: " . self::bagRange($numbers) . '.');
    }

    /**
     * "BL-3-2026-000012" for one bag, "BL-3-2026-000012 to BL-3-2026-000014" for several.
     */
    private static function bagRange(array $numbers): string
    {
        return count($numbers) > 1 ? reset($numbers) . ' to ' . end($numbers) : (string) reset($numbers);
    }

    public function recordDispatch(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units'      => 'required|integer|min:1|max:100',
            'reason'     => 'required|in:hospital_order,expired_discarded,transfer',
            'request_id' => 'nullable|integer',
        ]);

        $units = (int) $data['units'];
        $movementType = $data['reason'] === 'expired_discarded' ? 'DISCARD' : 'DISPATCH';
        $unitStatus = $data['reason'] === 'expired_discarded' ? 'expired' : 'used';

        $reasonLabels = [
            'hospital_order'     => 'Hospital Order',
            'expired_discarded'  => 'Expired/Discarded',
            'transfer'           => 'Transfer',
        ];
        $reasonLabel = $reasonLabels[$data['reason']];

        $reference = $reasonLabel;
        $linkedRequestId = null;
        if (! empty($data['request_id'])) {
            $bloodRequest = BloodRequest::where('organization_id', $org->id)
                ->whereKey($data['request_id'])
                ->first();

            if (! $bloodRequest) {
                return back()
                    ->withInput()
                    ->with('error', "Blood request #{$data['request_id']} was not found for your organization.")
                    ->with('stock_tab', 'dispatch');
            }

            $reference = "{$reasonLabel} · req:#{$bloodRequest->id}";
            $linkedRequestId = $bloodRequest->id;
        }

        try {
            DB::transaction(function () use ($org, $data, $units, $movementType, $unitStatus, $reference, $linkedRequestId) {
                // FIFO: soonest expiry first, then earliest intake. Orders and transfers only take
                // unexpired units; a discard takes expired units too, and takes those first.
                $batch = BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->where('status', 'available')
                    ->when($data['reason'] !== 'expired_discarded', fn ($q) => $q->whereDate('expires_at', '>=', now()->localDate()->toDateString()))
                    ->orderBy('expires_at')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->limit($units)
                    ->get();

                if ($batch->count() < $units) {
                    throw new \RuntimeException(
                        "Not enough non-expired {$data['blood_type']} stock. Available: {$batch->count()}, requested: {$units}."
                    );
                }

                BloodUnit::whereIn('id', $batch->pluck('id'))->update([
                    'status' => $unitStatus,
                    'dispatched_request_id' => $unitStatus === 'used' ? $linkedRequestId : null,
                ]);

                $stock = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->units_available < $units) {
                    throw new \RuntimeException(
                        "Stock count for {$data['blood_type']} is out of sync or too low."
                    );
                }

                $stock->decrement('units_available', $units);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type'      => $data['blood_type'],
                    'type'            => $movementType,
                    'change'          => -$units,
                    'user_id'         => auth()->id(),
                    'blood_request_id' => $linkedRequestId,
                    'reference'       => $reference,
                ]);

                AuditLog::record('Stock ' . ucfirst(strtolower($movementType)), "Removed {$units} unit(s) of {$data['blood_type']} from stock ({$reference}).");
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->with('stock_tab', 'dispatch');
        }

        return back()
            ->with('success', "Logged {$movementType}: {$units} unit(s) of {$data['blood_type']} ({$reasonLabel}).")
            ->with('stock_tab', 'dispatch');
    }

    public function recordUnitAction(Request $request, BloodUnit $unit)
    {
        $org = auth()->user()->organization;
        abort_unless($unit->organization_id === $org->id, 403);

        $data = $request->validate([
            'action' => 'required|in:discard,priority_dispatch',
        ]);

        if ($unit->status !== 'available') {
            return back()
                ->with('error', "Bag {$unit->unit_number} is no longer available.")
                ->with('open_expiring_panel', true);
        }

        $isDiscard = $data['action'] === 'discard';

        if (! $isDiscard && $unit->expires_at->lt(now()->localDate())) {
            return back()
                ->with('error', "Bag {$unit->unit_number} has expired and can only be discarded.")
                ->with('open_expiring_panel', true);
        }

        $movementType = $isDiscard ? 'DISCARD' : 'DISPATCH';
        $unitStatus = $isDiscard ? 'expired' : 'used';
        $reference = $isDiscard ? 'Expired/Discarded' : 'Priority Dispatch';

        try {
            DB::transaction(function () use ($org, $unit, $movementType, $unitStatus, $reference) {
                $locked = BloodUnit::whereKey($unit->id)
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if (! $locked) {
                    throw new \RuntimeException("Bag {$unit->unit_number} is no longer available.");
                }

                $locked->update(['status' => $unitStatus]);

                $stock = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $locked->blood_type)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->units_available < 1) {
                    throw new \RuntimeException("Stock count for {$locked->blood_type} is out of sync or too low.");
                }

                $stock->decrement('units_available');

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type'      => $locked->blood_type,
                    'type'            => $movementType,
                    'change'          => -1,
                    'user_id'         => auth()->id(),
                    'reference'       => "{$reference} · unit:#{$locked->id}",
                ]);

                AuditLog::record('Stock ' . ucfirst(strtolower($movementType)), "Removed bag {$locked->unit_number} ({$locked->blood_type}) from stock ({$reference}).");
            });
        } catch (\RuntimeException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->with('open_expiring_panel', true);
        }

        $label = $isDiscard ? 'Discarded' : 'Priority dispatched';

        return back()
            ->with('success', "{$label} 1 bag of {$unit->blood_type} ({$unit->unit_number}).")
            ->with('open_expiring_panel', true);
    }

    public function storeDrive(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city'        => 'required|string|max:255',
            'date'        => 'required|date|after_or_equal:' . now()->localDate()->toDateString(),
            'start_time'  => 'nullable|date_format:H:i',
            'end_time'    => 'nullable|date_format:H:i|after:start_time',
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
            'max_signups' => 'nullable|integer|min:1|max:10000',
        ]);

        $data['organization_id'] = $org->id;
        $drive = DonationDrive::create($data);

        AuditLog::record('Drive Posted', "Posted drive \"{$drive->title}\" in {$drive->city} on {$drive->date->format('M j, Y')}.");

        return redirect()->route('organization.drives.show', $drive)->with('success', 'Donation drive posted.');
    }

    public function logDonation(Request $request, DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        if ($drive->status === 'cancelled') {
            return back()->with('error', 'Donations cannot be logged for a cancelled drive.');
        }

        $data = $request->validate([
            'blood_type'    => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'donor_id'      => [
                'nullable',
                'exists:users,id',
                Rule::unique('drive_donations', 'donor_id')->where('drive_id', $drive->id),
            ],
            'attended'      => 'required|boolean',
            'walk_in_name'  => 'nullable|string|max:255',
        ], [
            'donor_id.unique' => 'This donor has already been logged for this drive.',
        ]);

        if (! empty($data['donor_id']) && ! \App\Models\User::find($data['donor_id'])->isMember()) {
            return back()->withInput()->withErrors(['donor_id' => 'Admin and organization accounts cannot be logged as donors.']);
        }

        $data['drive_id'] = $drive->id;
        // One person gives one bag of whole blood per donation; the number is not typed in.
        $data['units_donated'] = (int) config('blood.bags_per_donation');

        DB::transaction(function () use ($org, $drive, $data) {
            $donation = DriveDonation::create($data);

            $donorLabel = $donation->donor_id ? "donor #{$donation->donor_id}" : ($data['walk_in_name'] ?? 'a walk-in');
            AuditLog::record('Donation Logged', "Logged {$data['units_donated']} bag of {$data['blood_type']} from {$donorLabel} at drive #{$drive->id}.");

            if ($data['attended']) {
                // One bag record per bag donated, expiring the shelf life after the drive.
                for ($i = 0; $i < $data['units_donated']; $i++) {
                    BloodUnit::create([
                        'organization_id' => $org->id,
                        'blood_type'      => $data['blood_type'],
                        'source'          => 'drive',
                        'donor_id'        => $data['donor_id'] ?? null,
                        'drive_donation_id' => $donation->id,
                        'expires_at'      => $drive->date->copy()->addDays(config('blood.shelf_life_days'))->toDateString(),
                        'status'          => 'available',
                    ]);
                }

                BloodStock::firstOrCreate(
                    ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                    ['units_available' => 0]
                )->increment('units_available', $data['units_donated']);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type'      => $data['blood_type'],
                    'type'            => 'INTAKE',
                    'change'          => $data['units_donated'],
                    'user_id'         => auth()->id(),
                    'drive_id'        => $drive->id,
                    'reference'       => "donation drive · drive:#{$drive->id}",
                ]);

                if (!empty($data['donor_id'])) {
                    // Donating verifies the donor. A blood type already on their card is kept;
                    // the type logged here is only used when they have no card yet.
                    $profile = \App\Models\DonorProfile::firstOrNew(
                        ['user_id' => $data['donor_id']],
                        ['blood_type' => $data['blood_type']]
                    );

                    $profile->fill([
                        'verification_status' => 'approved',
                        'verified_at'         => now(),
                        'verified_by'         => auth()->id(),
                        'last_donation_date'  => $drive->date,
                        'is_available'        => true,
                    ])->save();

                    // Tell the donor their donation is on record.
                    \App\Models\User::find($data['donor_id'])?->notify(new \App\Notifications\DriveDonationRecorded($donation));
                }
            }
        });

        return back()->with('success', 'Donation logged.');
    }

    public function deleteDonation(DonationDrive $drive, DriveDonation $donation)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);
        abort_unless($donation->drive_id === $drive->id, 404);

        $stockAdjusted = DB::transaction(function () use ($org, $drive, $donation) {
            $stockAdjusted = false;

            // If donation was marked attended, reverse the stock increment
            if ($donation->attended) {
                $stockEntry = BloodStock::where('organization_id', $org->id)
                    ->where('blood_type', $donation->blood_type)
                    ->lockForUpdate()
                    ->first();
            
                // The unit records this donation added. Units logged since the ledger links were added carry
                // drive_donation_id; older ones are matched by donor, then by any drive unit of the type.
                $unitQuery = fn () => BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $donation->blood_type)
                    ->where('source', 'drive')
                    ->where('status', 'available')
                    ->latest('id')
                    ->lockForUpdate();

                $unitIds = $unitQuery()
                    ->where('drive_donation_id', $donation->id)
                    ->limit($donation->units_donated)
                    ->pluck('id');

                if ($unitIds->count() < $donation->units_donated) {
                    $unitIds = $unitIds->merge(
                        $unitQuery()->whereNull('drive_donation_id')->where('donor_id', $donation->donor_id)
                            ->limit($donation->units_donated - $unitIds->count())->pluck('id')
                    );
                }

                if ($unitIds->count() < $donation->units_donated) {
                    $unitIds = $unitIds->merge(
                        $unitQuery()->whereNull('drive_donation_id')->whereNotIn('id', $unitIds)
                            ->limit($donation->units_donated - $unitIds->count())->pluck('id')
                    );
                }

                if ($stockEntry && $stockEntry->units_available >= $donation->units_donated && $unitIds->count() >= $donation->units_donated) {
                    BloodUnit::whereIn('id', $unitIds)->delete();
                    $stockEntry->decrement('units_available', $donation->units_donated);

                    StockMovement::create([
                        'organization_id' => $org->id,
                        'blood_type'      => $donation->blood_type,
                        'type'            => 'ADJUST',
                        'change'          => -$donation->units_donated,
                        'user_id'         => auth()->id(),
                        'drive_id'        => $drive->id,
                        'reference'       => "donation removed · drive:#{$drive->id}",
                    ]);

                    $stockAdjusted = true;
                }
            }

            $donorLabel = $donation->donor_id
                ? ($donation->donor->name ?? "donor #{$donation->donor_id}")
                : ($donation->walk_in_name ?? 'walk-in');

            AuditLog::record('Donation Removed', "Deleted {$donation->units_donated} unit(s) of {$donation->blood_type} from {$donorLabel} at drive \"{$drive->title}\"" . ($donation->attended && ! $stockAdjusted ? ' (stock not reduced).' : '.'));

            $donation->delete();

            return $stockAdjusted;
        });

        if (! $donation->attended) {
            return back()->with('success', 'Donation record removed.');
        }

        if (! $stockAdjusted) {
            return back()->with('success', "Donation record removed. Stock was not reduced, because fewer {$donation->blood_type} units remain than this donation added.");
        }

        return back()->with('success', 'Donation record removed and stock adjusted.');
    }

    public function deleteDrive(DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        // Check if drive has donations
        $donationCount = $drive->driveDonations()->count();
        
        if ($donationCount > 0) {
            return back()->with('error', "Cannot delete drive with {$donationCount} donation record(s). Remove donations first.");
        }

        // Deleting would silently drop the sign-ups; cancelling tells the people who signed up.
        $signupCount = $drive->activeSignups()->count();

        if ($signupCount > 0) {
            return back()->with('error', "{$signupCount} member(s) signed up for this drive. Set its status to Cancelled instead, so they are notified.");
        }

        $title = $drive->title;
        AuditLog::record('Drive Deleted', "Deleted donation drive \"{$title}\" ({$drive->city}, {$drive->date->format('M j, Y')}).");

        $drive->delete();

        return redirect()->route('organization.drives.index')->with('success', 'Drive deleted successfully.');
    }

    public function searchDonors(Request $request)
    {
        $query = trim($request->get('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        // A donor is anyone with a donor profile, but first-time donors have none yet
        // (logging their donation creates it), so search every personal account and
        // list the ones that already have a profile first. Only members can donate, so admin and
        // organization accounts are left out. Staff never see a member's email or phone: a member can
        // be found by name, or by their exact email if they give it, and results show only the name,
        // city and donor card (Data Privacy Act: data minimization).
        $donors = \App\Models\User::select('id', 'name', 'city')
            ->where('role', '!=', 'admin')
            ->whereDoesntHave('organization')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                ->orWhere('email', $query);
            })
            ->with('donorProfile:user_id,blood_type,verification_status')
            ->withCount('donorProfile')
            ->orderByDesc('donor_profile_count')
            ->orderBy('name')
            ->limit(8)
            ->get();

        // Enrich results with blood type and verification badge
        $enriched = $donors->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'city' => $user->city,
                'blood_type' => $user->donorProfile->blood_type ?? 'Unknown',
                'verification_status' => $user->donorProfile->verification_status ?? 'unverified',
                'display' => $user->name . ' (' . ($user->donorProfile->blood_type ?? 'Unknown') . ')' .
                            ($user->donorProfile && $user->donorProfile->verification_status === 'approved' ? ' ✓' : ''),
            ];
        });

        return response()->json($enriched);
    }


    public function viewRequestDocument(BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);
        abort_unless($bloodRequest->document_path, 404);

        // Check if file exists before attempting to serve it
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($bloodRequest->document_path)) {
            return back()->with('error', 'The requested document file is missing from storage. The file may have been moved or deleted.');
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->response($bloodRequest->document_path);
    }

    
    public function updateDriveStatus(Request $request, DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);

        $data = $request->validate([
            'status' => 'required|in:upcoming,ongoing,completed,cancelled',
        ]);

        $wasCancelled = $drive->status === 'cancelled';

        $drive->update($data);

        AuditLog::record('Drive Status Updated', "Drive \"{$drive->title}\" set to {$data['status']}.");

        // Tell everyone who signed up when a drive is called off.
        if ($data['status'] === 'cancelled' && ! $wasCancelled) {
            $drive->activeSignups()->with('user')->get()
                ->each(fn ($signup) => $signup->user?->notify(new \App\Notifications\DriveCancelled($drive)));
        }

        return back()->with('success', 'Drive status updated.');
    }


    public function auditLog(Request $request)
    {
        $org = auth()->user()->organization;
        $search = trim((string) $request->input('q', ''));

        $logs = AuditLog::where('admin_id', auth()->id())
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('action', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('organization.audit-log', compact('org', 'logs', 'search'));
    }



    public function settingsEdit()
    {
        $org = auth()->user()->organization;

        return view('organization.settings', compact('org'));
    }

    public function settingsUpdate(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'org_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'representative' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city' => 'required|string|max:255',
            'facility_name' => 'nullable|string|max:255',
            'facility_address' => 'nullable|string|max:255',
            'facility_type' => 'nullable|string|max:255',
            'facility_contact' => 'nullable|string|max:255',
            'facility_person' => 'nullable|string|max:255',
        ]);

        $org->update($data);

        AuditLog::record('Organization Settings Updated', "{$org->org_name} updated their profile information.");

        return back()->with('success', 'Your organization details have been updated.');
    }


}