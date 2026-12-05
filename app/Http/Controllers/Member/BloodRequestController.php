<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Organization;
use App\Models\Response;
use App\Notifications\DonorOfferedHelp;
use App\Notifications\NewBloodRequest;
use App\Notifications\RequestCancelled;
use App\Rules\PhilippinePlace;
use App\Support\BloodCompatibility;
use App\Support\CloseBloodRequest;
use App\Support\DonorAlerts;
use App\Support\MapLinks;
use App\Support\NearbyFacilities;
use App\Support\PhilippinePlaces;
use App\Support\RequestProgress;
use App\Support\RequestStatuses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BloodRequestController extends Controller
{
    /**
     * Open requests donors can offer to help with. Shows the need only, never the requester.
     */
    public function index()
    {
        $user = auth()->user();

        $ownCount = BloodRequest::where('requester_id', $user->id)
            ->whereIn('status', ['open', 'awaiting_stock'])
            ->count();

        // Other people's open requests: highest priority set by the blood bank first (not yet reviewed
        // counts as lowest), then the soonest needed-by date, then the oldest request.
        // A member's own requests are on My Requests; they cannot respond to those.
        $rank = ['critical' => 0, 'medium' => 1, 'low' => 2];
        $requests = BloodRequest::with('organization')
            ->whereIn('status', ['open', 'awaiting_stock'])
            ->where(fn ($q) => $q->where('requester_id', '!=', $user->id)->orWhereNull('requester_id'))
            ->get()
            ->sortBy(fn ($r) => [$rank[$r->effective_urgency] ?? 3, $r->expires_at?->timestamp ?? PHP_INT_MAX, $r->created_at->timestamp])
            ->values();

        // The requests this donor's blood type can actually help come first.
        $matchTypes = BloodCompatibility::recipientsOf($user->donorProfile?->blood_type);
        $requests = $requests
            ->sortBy(fn ($r) => in_array($r->blood_type_needed, $matchTypes, true) ? 0 : 1)
            ->values();

        $myResponses = Response::where('donor_id', $user->id)
            ->whereIn('blood_request_id', $requests->pluck('id'))
            ->get()
            ->keyBy('blood_request_id');

        $donatedTo = Donation::where('donor_id', $user->id)
            ->whereNotNull('blood_request_id')
            ->pluck('blood_request_id')
            ->all();

        return view('member.requests.open', [
            'requests' => $requests,
            'myResponses' => $myResponses,
            'donatedTo' => $donatedTo,
            'donorProfile' => $user->donorProfile,
            'matchTypes' => $matchTypes,
            'ownCount' => $ownCount,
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

        // An offer the blood bank could not use is not sent: the donor's type must be able to give to the type needed.
        if (! BloodCompatibility::canGive($user->donorProfile->blood_type, $bloodRequest->blood_type_needed)) {
            return back()->with('error', "Your blood type ({$user->donorProfile->blood_type}) cannot be given to a patient who needs {$bloodRequest->blood_type_needed}. Look for the requests marked as matching your type.");
        }

        $response = Response::firstOrCreate(
            ['blood_request_id' => $bloodRequest->id, 'donor_id' => $user->id],
            ['status' => 'interested']
        );

        if (! $response->wasRecentlyCreated) {
            return back()->with('error', 'You have already responded to this request.');
        }

        AuditLog::record('Donor Response Sent', "{$user->name} offered to donate for request #{$bloodRequest->id}.");

        // The blood bank's team hears about the offer at once, instead of finding it on the request page later.
        if ($bloodRequest->organization) {
            Notification::send($bloodRequest->organization->teamUsers(), new DonorOfferedHelp($bloodRequest, $response->setRelation('donor', $user)));
        }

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
        $organizations = Organization::takesRequests()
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
                // Google starts the route from the member's own device; their location never comes here.
                'directions' => MapLinks::directions((float) $org->latitude, (float) $org->longitude),
                'phone' => $org->phone,
                'status' => 'Verified',
                'types' => $org->bloodStock->where('units_available', '>', 0)->pluck('blood_type')->values(),
            ]);

        // So the form can say "you already have an open request for this type" before a second one is sent.
        // It only warns: the second request may be for another patient.
        $openRequests = auth()->user()->bloodRequests()
            ->with('organization')
            ->whereIn('status', RequestStatuses::OPEN)
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'type' => $r->blood_type_needed,
                'units' => $r->units_needed,
                'org' => $r->organization->org_name ?? 'Unknown',
                'filed' => $r->created_at->toDisplay()->format('M j, Y'),
            ]);

        return view('member.requests.create', compact('organizations', 'openRequests'));
    }

    /**
     * The requester withdraws a request they no longer need. The blood bank is told.
     */
    public function cancel(BloodRequest $bloodRequest)
    {
        abort_unless($bloodRequest->requester_id === auth()->id(), 403);

        if (! CloseBloodRequest::handle($bloodRequest, 'cancelled')) {
            return back()->with('error', 'This request is already closed, so there is nothing to cancel.');
        }

        AuditLog::record('Request Cancelled', "Request #{$bloodRequest->id} was cancelled by the requester.");

        if ($organization = $bloodRequest->organization) {
            Notification::send($organization->teamUsers(), new RequestCancelled($bloodRequest));
        }

        return redirect()->route('ui.my-requests')->with('success', "Request #{$bloodRequest->id} was cancelled. The blood bank has been told.");
    }

    /**
     * Store a newly created request in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', Rule::in(Organization::takesRequests()->pluck('id'))],
            'blood_type_needed' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_needed' => 'required|integer|min:1|max:100',
            'hospital_location' => 'required|string|max:255',
            'city' => ['required', 'string', 'max:255', new PhilippinePlace],
            'province' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date|after_or_equal:'.now()->localDate()->toDateString(),
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['document_path'] = $request->file('document')->store('request-documents', 'local');
        unset($validated['document']);

        $validated['requester_id'] = auth()->id();
        $validated['city'] = PhilippinePlaces::find($validated['city']);
        $validated['status'] = 'open';
        $validated['priority_confirmed'] = false;

        $bloodRequest = BloodRequest::create($validated);

        AuditLog::record('Request Posted', "Request #{$bloodRequest->id} for {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} was posted.");

        // The blood bank's team is told a request has arrived (bell, and email unless they turned it off).
        Notification::send($bloodRequest->organization->teamUsers(), new NewBloodRequest($bloodRequest));

        // If the blood bank does not have enough of this type, tell matching donors nearby now.
        DonorAlerts::forRequest($bloodRequest);

        return redirect()->route('ui.my-requests')->with('success', 'Your blood request has been posted and sent to the blood bank for review.');
    }

    public function myRequests()
    {
        $events = RequestProgress::eventsFor(auth()->user());

        $own = BloodRequest::with('organization')
            ->withCount('responses')
            ->where('requester_id', auth()->id())
            ->latest()
            ->get();

        // Open requests whose blood type has since been received on another one: ask if they are still needed.
        $maybeDone = $own->filter(fn ($r) => $r->receivedElsewhereAt() !== null)->values();

        $requests = $own
            ->map(function ($r) use ($events) {
                $statusMap = [
                    'open' => 'Pending',
                    'awaiting_stock' => 'Awaiting Stock',
                    'fulfilled' => 'Fulfilled',
                    'expired' => 'Expired',
                    'cancelled' => 'Cancelled',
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
                    'bags' => $r->units_needed.' '.Str::plural('bag', $r->units_needed),
                    'hospital' => $r->hospital_location,
                    'reason' => $r->notes ?? '—',
                    'file' => $r->document_path ? basename($r->document_path) : 'No file attached',
                    'filed' => $r->created_at->toDisplay()->format('M j, Y'),
                    'urgency' => $r->effective_urgency ? ucfirst($r->effective_urgency) : null,
                    'priorityConfirmed' => (bool) $r->priority_confirmed,
                    'offers' => $r->responses_count,
                    'hasFile' => (bool) $r->document_path,
                    // Each step with its date where known, for the details pop-up.
                    'progress' => RequestProgress::steps($r, $events[$r->id] ?? []),
                    // Waiting for stock: other blood banks that have this type now, nearest first.
                    'alternatives' => $r->status === 'awaiting_stock' ? NearbyFacilities::withStockFor($r) : [],
                    'daysLeft' => $r->expires_at && $r->isOpen()
                        ? (int) floor(now()->localDate()->diffInDays($r->expires_at->copy()->startOfDay(), false))
                        : null,
                    'cancelUrl' => $r->isOpen() ? route('requests.cancel', $r) : null,
                ];
            });

        return view('member.requests.mine', compact('requests', 'maybeDone'));
    }
}
