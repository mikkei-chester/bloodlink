<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    protected function org()
    {
        $org = auth()->user()->organization;
        abort_unless($org && $org->verification_status === 'approved', 403);
        return $org;
    }

    public function index()
    {
        $org = $this->org();

        $requests = BloodRequest::with('requester')
            ->where('organization_id', $org->id)
            ->latest()->paginate(10, ['*'], 'requests_page');

        $stock = BloodStock::where('organization_id', $org->id)->get()->keyBy('blood_type');

        $drives = DonationDrive::where('organization_id', $org->id)
            ->withCount('driveDonations')
            ->orderBy('date', 'desc')->get();

        $stats = [
            'pendingRequests' => BloodRequest::where('organization_id', $org->id)
                ->where('priority_confirmed', false)->count(),
            'totalStock' => $stock->sum('units_available'),
            'upcomingDrives' => DonationDrive::where('organization_id', $org->id)
                ->where('date', '>=', now()->toDateString())->count(),
            'donationsThisWeek' => DriveDonation::whereHas('drive', fn ($q) =>
                    $q->where('organization_id', $org->id))
                ->where('created_at', '>=', now()->subWeek())->count(),
        ];

        return view('organization.dashboard', [
            'org' => $org,
            'requests' => $requests,
            'stock' => $stock,
            'drives' => $drives,
            'stats' => $stats,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function driveIndex()
    {
        $org = $this->org();

        $drives = DonationDrive::where('organization_id', $org->id)
            ->withCount('driveDonations')
            ->orderBy('date', 'desc')
            ->get();

        return view('organization.donation-drive', [
            'org' => $org,
            'drives' => $drives,
        ]);
    }

    public function driveShow(DonationDrive $drive)
    {
        $org = $this->org();
        abort_unless($drive->organization_id === $org->id, 403);

        $donations = $drive->driveDonations()->with('donor')->latest()->get();
        $attended = $donations->where('attended', true);
        $byType = $attended->groupBy('blood_type')->map->sum('units_donated');

        $stats = [
            'unitsCollected' => $attended->sum('units_donated'),
            'donorsAttended' => $attended->count(),
            'noShows' => $donations->where('attended', false)->count(),
            'totalLogged' => $donations->count(),
        ];

        return view('organization.donation-drive-show', [
            'org' => $org,
            'drive' => $drive,
            'donations' => $donations,
            'byType' => $byType,
            'stats' => $stats,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function driveReports(Request $request)
    {
        $org = $this->org();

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
        $org = $this->org();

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

        if ($filterUrgency !== 'all') {
            $query->where(function ($q) use ($filterUrgency) {
                $q->where(function ($sub) use ($filterUrgency) {
                    $sub->where('priority_confirmed', true)
                        ->where('confirmed_urgency', $filterUrgency);
                })->orWhere(function ($sub) use ($filterUrgency) {
                    $sub->where('priority_confirmed', false)
                        ->where('urgency', $filterUrgency);
                });
            });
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

        return view('organization.blood-requests', [
            'org'        => $org,
            'requests'   => $requests,
            'counts'     => $counts,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function confirmPriority(Request $request, BloodRequest $bloodRequest)
    {
        $org = $this->org();
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        $data = $request->validate([
            'confirmed_urgency' => 'required|in:low,medium,critical',
        ]);

        $bloodRequest->update([
            'confirmed_urgency'  => $data['confirmed_urgency'],
            'priority_confirmed' => true,
        ]);

        return back()->with('success', 'Priority confirmed.');
    }

    public function dispatchRequest(BloodRequest $bloodRequest)
    {
        $org = $this->org();
        abort_unless($bloodRequest->organization_id === $org->id, 403);

        if (!$bloodRequest->priority_confirmed) {
            return back()->with('error', 'You must confirm priority before dispatching.');
        }

        if ($bloodRequest->status === 'fulfilled') {
            return back()->with('error', 'This request has already been dispatched.');
        }

        $stock = BloodStock::where('organization_id', $org->id)
            ->where('blood_type', $bloodRequest->blood_type_needed)
            ->first();

        $available = $stock->units_available ?? 0;

        if ($available < $bloodRequest->units_needed) {
            $bloodRequest->update(['status' => 'awaiting_stock']);

            return back()->with('error', "Not enough {$bloodRequest->blood_type_needed} stock. Available: {$available}, needed: {$bloodRequest->units_needed}. Request moved to Awaiting Stock.");
        }

        $stock->decrement('units_available', $bloodRequest->units_needed);
        $bloodRequest->update(['status' => 'fulfilled']);

        return back()->with('success', "Blood request dispatched — {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} deducted from stock.");
    }


    public function stock()
    {
        $org = $this->org();

        $stock = BloodStock::where('organization_id', $org->id)->get()->keyBy('blood_type');

        $movements = StockMovement::with('actor')
            ->where('organization_id', $org->id)
            ->latest()
            ->paginate(15);

        $expiringUnits = BloodUnit::with('donor')
            ->where('organization_id', $org->id)
            ->where('status', 'available')
            ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(7)->toDateString()])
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
        ];

        return view('organization.blood-stock', [
            'org'           => $org,
            'stock'         => $stock,
            'movements'     => $movements,
            'expiringUnits' => $expiringUnits,
            'stats'         => $stats,
            'bloodTypes'    => $this->bloodTypes,
        ]);
    }

    public function recordIntake(Request $request)
    {
        $org = $this->org();

        $data = $request->validate([
            'blood_type'   => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units'        => 'required|integer|min:1|max:100',
            'source'       => 'nullable|string|in:drive,walk_in,transfer',
            'reference_id' => 'nullable|integer',
            'expires_at'   => 'nullable|date|after:today',
        ]);

        $source = $data['source'] ?? 'walk_in';
        $expiresAt = $data['expires_at'] ?? now()->addDays(42)->toDateString();
        $units = (int) $data['units'];

        // Prefer linking a real donor account; otherwise keep the value as a free-text reference.
        $donorId = null;
        $reference = null;
        if (! empty($data['reference_id'])) {
            $reference = (string) $data['reference_id'];
            if (\App\Models\User::whereKey($data['reference_id'])->exists()) {
                $donorId = (int) $data['reference_id'];
            }
        }

        DB::transaction(function () use ($org, $data, $source, $expiresAt, $donorId, $reference, $units) {
            for ($i = 0; $i < $units; $i++) {
                BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type'      => $data['blood_type'],
                    'source'          => $source,
                    'donor_id'        => $donorId,
                    'expires_at'      => $expiresAt,
                    'status'          => 'available',
                ]);
            }

            $stock = BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            );
            $stock->increment('units_available', $units);

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type'      => $data['blood_type'],
                'type'            => 'INTAKE',
                'change'          => $units,
                'user_id'         => auth()->id(),
                'reference'       => $reference
                    ?? ($source === 'drive' ? 'donation drive' : str_replace('_', ' ', $source)),
            ]);
        });

        return back()->with('success', "Added {$units} unit(s) of {$data['blood_type']} to stock.");
    }

    public function recordDispatch(Request $request)
    {
        $org = $this->org();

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
        }

        try {
            DB::transaction(function () use ($org, $data, $units, $movementType, $unitStatus, $reference) {
                // FIFO: oldest non-expired available units first (soonest expiry, then earliest intake).
                $batch = BloodUnit::where('organization_id', $org->id)
                    ->where('blood_type', $data['blood_type'])
                    ->where('status', 'available')
                    ->whereDate('expires_at', '>=', now()->toDateString())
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

                BloodUnit::whereIn('id', $batch->pluck('id'))->update(['status' => $unitStatus]);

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
                    'reference'       => $reference,
                ]);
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
        $org = $this->org();
        abort_unless($unit->organization_id === $org->id, 403);

        $data = $request->validate([
            'action' => 'required|in:discard,priority_dispatch',
        ]);

        if ($unit->status !== 'available') {
            return back()
                ->with('error', "Unit #{$unit->id} is no longer available.")
                ->with('open_expiring_panel', true);
        }

        $isDiscard = $data['action'] === 'discard';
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
                    throw new \RuntimeException("Unit #{$unit->id} is no longer available.");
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
            });
        } catch (\RuntimeException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->with('open_expiring_panel', true);
        }

        $label = $isDiscard ? 'Discarded' : 'Priority dispatched';

        return back()
            ->with('success', "{$label} 1 unit of {$unit->blood_type} (unit #{$unit->id}).")
            ->with('open_expiring_panel', true);
    }

    public function updateStock(Request $request)
    {
        $org = $this->org();

        $data = $request->validate([
            'blood_type'      => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_available' => 'required|integer|min:0',
        ]);

        BloodStock::updateOrCreate(
            ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
            ['units_available' => $data['units_available']]
        );

        return back()->with('success', 'Stock updated.');
    }

    public function storeDrive(Request $request)
    {
        $org = $this->org();

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city'        => 'required|string|max:255',
            'date'        => 'required|date|after_or_equal:today',
            'start_time'  => 'nullable|date_format:H:i',
            'end_time'    => 'nullable|date_format:H:i|after:start_time',
            'latitude'    => 'nullable|numeric|between:-90,90',
            'longitude'   => 'nullable|numeric|between:-180,180',
        ]);

        $data['organization_id'] = $org->id;

        DonationDrive::create($data);

        return back()->with('success', 'Donation drive posted.');
    }

    public function logDonation(Request $request, DonationDrive $drive)
    {
        $org = $this->org();
        abort_unless($drive->organization_id === $org->id, 403);

        $data = $request->validate([
            'blood_type'    => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_donated' => 'required|integer|min:1',
            'donor_id'      => 'nullable|exists:users,id',
            'walk_in_name'  => 'nullable|string|max:255',
            'attended'      => 'required|boolean',
        ]);

        $data['drive_id'] = $drive->id;
        DriveDonation::create($data);

        if ($data['attended']) {
            BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            )->increment('units_available', $data['units_donated']);

            if (!empty($data['donor_id'])) {
                \App\Models\DonorProfile::updateOrCreate(
                    ['user_id' => $data['donor_id']],
                    [
                        'blood_type'          => $data['blood_type'],
                        'verification_status' => 'approved',
                        'verified_at'         => now(),
                        'verified_by'         => auth()->id(),
                        'last_donation_date'  => $drive->date,
                        'is_available'        => true,
                    ]
                );
            }
        }

        return back()->with('success', 'Donation logged.');
    }

    public function searchDonors(Request $request)
    {
        $this->org();

        $query = trim($request->get('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $donors = \App\Models\User::where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                ->orWhere('email', 'like', "%{$query}%");
            })
            ->limit(8)
            ->get(['id', 'name', 'email']);

        return response()->json($donors);
    }


    public function viewRequestDocument(BloodRequest $bloodRequest)
    {
        $org = $this->org();
        abort_unless($bloodRequest->organization_id === $org->id, 403);
        abort_unless($bloodRequest->document_path, 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($bloodRequest->document_path);
    }

    
    public function updateDriveStatus(Request $request, DonationDrive $drive)
    {
        $org = $this->org();
        abort_unless($drive->organization_id === $org->id, 403);

        $data = $request->validate([
            'status' => 'required|in:upcoming,ongoing,completed,cancelled',
        ]);

        $drive->update($data);

        return back()->with('success', 'Drive status updated.');
    }


}