<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Organization;
use App\Models\Response;
use App\Support\DriveBloodTypes;
use App\Support\RequestStatuses;
use Illuminate\Http\Request;

/**
 * The administrator's read-only view of blood requests across every organization, for looking into a
 * complaint or spot-checking the platform. Nothing here changes a request: only the blood bank handling
 * it can set its priority, dispatch bags or close it.
 *
 * The list never shows who asked (the same rule as the CSV export). The detail page names the requester
 * account so an administrator can follow up, and leaves out the notes and the supporting document, which
 * only the blood bank handling the request sees (/privacy).
 */
class RequestController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $status = in_array($request->query('status'), array_keys(RequestStatuses::ALL), true) ? $request->query('status') : null;
        $type = in_array($request->query('type'), DriveBloodTypes::ALL, true) ? $request->query('type') : null;
        $organizationId = Organization::whereKey((int) $request->query('organization'))->value('id');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        // Everything but the status, so the status tabs can show how many each would give.
        $filtered = fn () => BloodRequest::query()
            ->when($type, fn ($q) => $q->where('blood_type_needed', $type))
            ->when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->when($search !== '', function ($q) use ($search) {
                // "123" or "#123" is a request number; anything else looks in the place it was needed.
                if (preg_match('/^#?(\d{1,10})$/', $search, $m)) {
                    $q->where('id', (int) $m[1]);
                } else {
                    $q->where(fn ($w) => $w->where('hospital_location', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('province', 'like', "%{$search}%"));
                }
            });

        $counts = $filtered()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $requests = $filtered()
            ->with('organization:id,org_name')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $organizations = Organization::whereIn('verification_status', ['approved', 'suspended'])
            ->orderBy('org_name')
            ->pluck('org_name', 'id');

        return view('admin.requests.index', [
            'requests' => $requests,
            'counts' => $counts,
            'status' => $status,
            'type' => $type,
            'organizationId' => $organizationId,
            'search' => $search,
            'organizations' => $organizations,
            'bloodTypes' => DriveBloodTypes::ALL,
        ]);
    }

    public function show(BloodRequest $bloodRequest)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $bloodRequest->load(['organization:id,org_name,verification_status,city', 'requester:id,name,email']);

        // The bags issued to this request, by their numbers; and how many donors answered, never who.
        $units = BloodUnit::where('dispatched_request_id', $bloodRequest->id)
            ->orderBy('unit_number')
            ->get(['unit_number', 'blood_type', 'volume_ml']);
        $responses = Response::where('blood_request_id', $bloodRequest->id)
            ->selectRaw('status, count(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        return view('admin.requests.show', [
            'bloodRequest' => $bloodRequest,
            'units' => $units,
            'responses' => $responses,
        ]);
    }
}
