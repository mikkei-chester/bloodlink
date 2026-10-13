<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Response;
use Illuminate\Http\Request;
use App\Models\Organization;
use Illuminate\Validation\Rule;

class BloodRequestController extends Controller
{
    /**
     * Open requests donors can offer to help with. Shows the need only, never the requester.
     */
    public function index()
    {
        $user = auth()->user();

        $requests = BloodRequest::with('organization')
            ->whereIn('status', ['open', 'awaiting_stock'])
            ->latest()
            ->get();

        $myResponses = Response::where('donor_id', $user->id)
            ->whereIn('blood_request_id', $requests->pluck('id'))
            ->get()
            ->keyBy('blood_request_id');

        $donatedTo = Donation::where('donor_id', $user->id)
            ->whereNotNull('blood_request_id')
            ->pluck('blood_request_id')
            ->all();

        return view('requests.index', [
            'requests' => $requests,
            'myResponses' => $myResponses,
            'donatedTo' => $donatedTo,
            'donorProfile' => $user->donorProfile,
        ]);
    }

    /**
     * "I can help": a donor offers to donate for a request.
     */
    public function respond(BloodRequest $bloodRequest)
    {
        $user = auth()->user();

        if ($bloodRequest->requester_id === $user->id) {
            return back()->with('error', 'You cannot respond to your own request.');
        }

        if (! $user->donorProfile) {
            return redirect()->route('donors.create')
                ->with('error', 'Submit a donor card before offering to help with a request.');
        }

        if (! in_array($bloodRequest->status, ['open', 'awaiting_stock'])) {
            return back()->with('error', 'This request is no longer open.');
        }

        $response = Response::firstOrCreate(
            ['blood_request_id' => $bloodRequest->id, 'donor_id' => $user->id],
            ['status' => 'interested']
        );

        if (! $response->wasRecentlyCreated) {
            return back()->with('error', 'You have already responded to this request.');
        }

        AuditLog::record('Donor Response Sent', "{$user->name} offered to donate for request #{$bloodRequest->id}.");

        return back()->with('success', 'Thank you! The blood bank has been told you can help and will confirm with you.');
    }

    /**
     * Withdraw an offer that has not yet turned into a donation.
     */
    public function withdraw(BloodRequest $bloodRequest)
    {
        $user = auth()->user();

        $response = Response::where('blood_request_id', $bloodRequest->id)
            ->where('donor_id', $user->id)
            ->first();

        if (! $response) {
            return back()->with('error', 'You have not responded to this request.');
        }

        if (Donation::where('blood_request_id', $bloodRequest->id)->where('donor_id', $user->id)->exists()) {
            return back()->with('error', 'Your donation for this request has already been recorded.');
        }

        $response->delete();

        AuditLog::record('Donor Response Withdrawn', "{$user->name} withdrew their offer for request #{$bloodRequest->id}.");

        return back()->with('success', 'Your offer has been withdrawn.');
    }

    /**
     * Show the form for creating a new request.
     */
    public function create()
    {
        $organizations = Organization::verified()
        ->whereNotNull('latitude')->whereNotNull('longitude')
        ->with('bloodStock')
        ->get()
        ->map(fn ($org) => [
            'id' => $org->id,
            'name' => $org->org_name,
            'address' => $org->facility_address ?: $org->org_name,
            'city' => $org->city ?? 'Unknown',
            'lat' => (float) $org->latitude,
            'lng' => (float) $org->longitude,
            'phone' => $org->phone,
            'status' => 'Verified',
            'types' => $org->bloodStock->where('units_available', '>', 0)->pluck('blood_type')->values(),
        ]);

        return view('ui.request-donation', compact('organizations'));
    }

    /**
     * Store a newly created request in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => ['required', Rule::exists('organizations', 'id')->where('verification_status', 'approved')],
            'blood_type_needed' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_needed' => 'required|integer|min:1|max:100',
            'urgency' => 'required|in:low,medium,critical',
            'hospital_location' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date|after_or_equal:today',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['document_path'] = $request->file('document')->store('request-documents', 'local');
        unset($validated['document']);

        $validated['requester_id'] = auth()->id();
        $validated['status'] = 'open';
        $validated['priority_confirmed'] = false;

        $bloodRequest = BloodRequest::create($validated);

        AuditLog::record('Request Posted', "Request #{$bloodRequest->id} for {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} was posted.");

        return redirect()->route('ui.my-requests')->with('success', 'Your blood request has been posted and sent to the blood bank for review.');
    }


    public function myRequests()
    {
        $requests = BloodRequest::with('organization')
            ->where('requester_id', auth()->id())
            ->latest()
            ->get()
            ->map(function ($r) {
                $statusMap = [
                    'open' => 'Pending',
                    'awaiting_stock' => 'Awaiting Stock',
                    'fulfilled' => 'Fulfilled',
                    'expired' => 'Expired',
                ];

                return [
                    'id' => $r->id,
                    'org' => $r->organization->org_name ?? 'Unknown',
                    'city' => $r->city,
                    'needBy' => $r->expires_at ? $r->expires_at->format('M j, Y') : '—',
                    'status' => $statusMap[$r->status] ?? 'Pending',
                    'phone' => $r->organization->phone ?? null,
                    'type' => $r->blood_type_needed,
                    'units' => $r->units_needed,
                    'hospital' => $r->hospital_location,
                    'reason' => $r->notes ?? '—',
                    'file' => $r->document_path ? basename($r->document_path) : 'No file attached',
                    'filed' => $r->created_at->toDisplay()->format('M j, Y'),
                ];
            });

        return view('ui.my-requests', compact('requests'));
    }

    // create() and store() already written above; leave show/edit/update/destroy
    // as empty placeholders for now, we'll fill them in later phases
}