<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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

        // Empty paginator so blood-stock.blade.php renders without throwing errors
        $movements = new LengthAwarePaginator([], 0, 15);

        $stats = [
            'totalStock'    => $stock->sum('units_available'),
            'expiringSoon'  => 0,
            'unitsThisWeek' => 0,
        ];

        return view('organization.blood-stock', [
            'org'        => $org,
            'stock'      => $stock,
            'movements'  => $movements,
            'stats'      => $stats,
            'bloodTypes' => $this->bloodTypes,
        ]);
    }

    public function recordIntake(Request $request)
    {
        $org = $this->org();

        $data = $request->validate([
            'blood_type'   => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units'        => 'required|integer|min:1',
            'source'       => 'nullable|string|in:drive,walk_in,transfer',
            'reference_id' => 'nullable|string',
            'expires_at'   => 'nullable|date|after:today',
        ]);

        $stock = BloodStock::firstOrCreate(
            ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
            ['units_available' => 0]
        );
        $stock->increment('units_available', $data['units']);

        return back()->with('success', "Added {$data['units']} unit(s) of {$data['blood_type']} to stock.");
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
            'attended'      => 'required|boolean',
        ]);

        $data['drive_id'] = $drive->id;

        DriveDonation::create($data);

        if ($data['attended']) {
            BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            )->increment('units_available', $data['units_donated']);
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


    
}