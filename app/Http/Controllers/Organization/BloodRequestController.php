<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\StockMovement;
use App\Notifications\BloodRequestStatusUpdated;
use App\Support\DonorAlerts;
use App\Support\NearbyFacilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Blood requests sent to the organization: the list, one request and its document, confirming priority, dispatching and expiring.
 */
class BloodRequestController extends OrganizationController
{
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
            'all' => (clone $query)->count(),
            'open' => (clone $query)->where('status', 'open')->count(),
            'awaiting_stock' => (clone $query)->where('status', 'awaiting_stock')->count(),
            'fulfilled' => (clone $query)->where('status', 'fulfilled')->count(),
            'expired' => (clone $query)->where('status', 'expired')->count(),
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

        if (! empty($filterSearch)) {
            $query->whereHas('requester', function ($q) use ($filterSearch) {
                $q->where('name', 'like', '%'.$filterSearch.'%');
            });
        }

        $requests = $query->latest()->paginate(10);

        $stockByType = BloodStock::where('organization_id', $org->id)
            ->pluck('units_available', 'blood_type');

        return view('organization.requests.index', [
            'org' => $org,
            'requests' => $requests,
            'counts' => $counts,
            'bloodTypes' => $this->bloodTypes,
            'stockByType' => $stockByType,
        ]);
    }

    /**
     * The request picker on the stock page's Log dispatch: this organization's requests by number,
     * hospital or blood type, open ones first. Never the requester's name, so it is safe at a counter.
     */
    public function search(Request $request)
    {
        $org = auth()->user()->organization;

        $q = trim((string) $request->input('q', ''));
        $number = ltrim($q, '#');
        $type = strtoupper($q);

        // An empty search lists the requests still waiting for bags, so staff can pick one without
        // knowing its number.
        $results = BloodRequest::where('organization_id', $org->id)
            ->when($q === '', fn ($query) => $query->whereIn('status', ['open', 'awaiting_stock']))
            ->when($q !== '', fn ($query) => $query->where(function ($query) use ($q, $number, $type) {
                if (ctype_digit($number)) {
                    $query->orWhere('id', (int) $number);
                }
                if (in_array($type, $this->bloodTypes, true)) {
                    $query->orWhere('blood_type_needed', $type);
                }
                $query->orWhere('hospital_location', 'like', '%'.$q.'%');
            }))
            ->orderByRaw("FIELD(status, 'open', 'awaiting_stock', 'fulfilled', 'expired')")
            ->latest()
            ->limit(10)
            ->get();

        $labels = ['open' => 'Open', 'awaiting_stock' => 'Waiting for stock', 'fulfilled' => 'Fulfilled', 'expired' => 'Expired'];

        return response()->json($results->map(fn (BloodRequest $r) => [
            'id' => $r->id,
            'blood_type' => $r->blood_type_needed,
            'units' => (int) $r->units_needed,
            'hospital' => $r->hospital_location,
            'status' => $r->status,
            'status_label' => $labels[$r->status] ?? ucfirst($r->status),
            'closed' => in_array($r->status, ['fulfilled', 'expired'], true),
            'priority_confirmed' => (bool) $r->priority_confirmed,
            'need_by' => $r->expires_at?->toDisplay()->format('M j, Y'),
            'url' => route('organization.requests.show', $r),
        ])->values());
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
        $nearby = $bloodRequest->status === 'awaiting_stock' ? NearbyFacilities::withStockFor($bloodRequest) : [];

        return view('organization.requests.show', compact('bloodRequest', 'currentStock', 'issuedBags', 'nearby'));
    }

    public function viewRequestDocument(BloodRequest $bloodRequest)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);
        abort_unless($bloodRequest->document_path, 404);

        // Check if file exists before attempting to serve it
        if (! Storage::disk('local')->exists($bloodRequest->document_path)) {
            return back()->with('error', 'The requested document file is missing from storage. The file may have been moved or deleted.');
        }

        return Storage::disk('local')->response($bloodRequest->document_path);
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
            'confirmed_urgency' => $data['confirmed_urgency'],
            'priority_confirmed' => true,
        ]);

        $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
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

            if (! $bloodRequest->priority_confirmed) {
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

                $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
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
                'organization_id' => $org->id,
                'blood_type' => $bloodRequest->blood_type_needed,
                'type' => 'DISPATCH',
                'change' => -$bloodRequest->units_needed,
                'user_id' => auth()->id(),
                'blood_request_id' => $bloodRequest->id,
                'reference' => "Request dispatch · req:#{$bloodRequest->id}",
            ]);

            $bloodRequest->update(['status' => 'fulfilled', 'dispatched_at' => now(), 'dispatched_by' => auth()->id()]);

            $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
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

        if (! in_array($bloodRequest->status, ['open', 'awaiting_stock'])) {
            return back()->with('error', 'Only open or awaiting stock requests can be manually expired.');
        }

        $bloodRequest->update(['status' => 'expired']);

        $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
            $bloodRequest, 'expired'
        ));

        AuditLog::record('Request Expired', "Request #{$bloodRequest->id} manually marked as expired.");

        return back()->with('success', 'Blood request marked as expired.');
    }
}
