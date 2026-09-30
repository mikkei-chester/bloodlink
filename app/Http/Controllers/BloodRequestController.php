<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use Illuminate\Http\Request;
use App\Models\Organization;

class BloodRequestController extends Controller
{
    /**
     * Display a listing of open blood requests.
     */
    public function index()
    {
        $requests = BloodRequest::with(['requester', 'organization'])
            ->where('status', 'open')
            ->latest()
            ->get();

        return view('requests.index', compact('requests'));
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
            'organization_id' => 'required|exists:organizations,id',
            'blood_type_needed' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'units_needed' => 'required|integer|min:1',
            'urgency' => 'required|in:low,medium,critical',
            'hospital_location' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date', // I added
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['document_path'] = $request->file('document')->store('request-documents', 'local');
        unset($validated['document']);

        $validated['requester_id'] = auth()->id();
        $validated['status'] = 'open';
        $validated['priority_confirmed'] = false;

        BloodRequest::create($validated);

        return redirect()->route('requests.index')->with('success', 'Your blood request has been posted and sent to the blood bank for review.');
    }


    public function myRequests()
    {
        $requests = auth()->user()->bloodRequests()
            ->with('organization')
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id' => 'REQ-' . str_pad($r->id, 6, '0', STR_PAD_LEFT),
                'org' => $r->organization->org_name ?? '—',
                'city' => $r->city,
                'phone' => $r->organization->phone ?? null,
                'needBy' => $r->expires_at ? $r->expires_at->format('M j, Y') : '—',
                'status' => match ($r->status) {
                    'open' => 'Pending',
                    'awaiting_stock' => 'Awaiting Stock',
                    'fulfilled' => 'Fulfilled',
                    'expired' => 'Expired',
                    default => ucfirst($r->status),
                },
                'type' => $r->blood_type_needed,
                'units' => $r->units_needed,
                'hospital' => $r->hospital_location,
                'reason' => $r->notes ?: '—',
                'file' => $r->document_path ? basename($r->document_path) : '—',
                'filed' => $r->created_at->format('M j, Y'),
            ]);

        return view('ui.my-requests', compact('requests'));
    }

    // create() and store() already written above; leave show/edit/update/destroy
    // as empty placeholders for now, we'll fill them in later phases
}