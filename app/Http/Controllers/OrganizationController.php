<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use App\Models\BloodRequest;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    /**
     * Show the form for registering a new organization.
     */
    public function create()
    {
        return view('organizations.create');
    }

    /**
     * Store a newly registered organization (pending admin review).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'org_name' => 'required|string|max:255',
            'org_type' => 'required|in:hospital,blood_bank,ngo,other',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['document_path'] = $request->file('document')->store('org-documents', 'local');
        unset($validated['document']);

        $validated['user_id'] = auth()->id();
        $validated['verification_status'] = 'pending';

        $organization = Organization::create($validated);
        

        return redirect()->route('organizations.show', $organization)
            ->with('success', 'Your organization has been submitted for verification.');
    }

    /**
     * Show this organization's verification status.
     */
    public function show(Organization $organization)
    {
        abort_unless($organization->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('organizations.show', compact('organization'));
    }

    /**
     * Admin: list all organizations awaiting review.
     */

    /**
     * Admin: dashboard showing platform stats + verification queue.
     */
   public function adminIndex()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $organizations = Organization::with('user')->latest()->get();

        $stats = [
            'pending' => $organizations->where('verification_status', 'pending')->count(),
            'approved' => $organizations->where('verification_status', 'approved')->count(),
            'rejected' => $organizations->where('verification_status', 'rejected')->count(),
            'total_requests' => BloodRequest::count(),
            'awaiting_priority' => BloodRequest::where('priority_confirmed', false)->count(),
        ];

        return view('admin.organizations.index', compact('organizations', 'stats'));
    }   

    /**
     * Admin: approve an organization.
     */
    public function approve(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $organization->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        AuditLog::record('Organization Approved', "{$organization->org_name} was approved.");

        return back()->with('success', "{$organization->org_name} has been approved.");
    }

    /**
     * Admin: reject an organization.
     */
    public function reject(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $organization->update([
            'verification_status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        AuditLog::record('Organization Rejected', "{$organization->org_name} was rejected.");

        return back()->with('success', "{$organization->org_name} has been rejected.");
    }

    /**
     * Admin: view an organization's verification document.
     */
    public function adminDocument(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_unless($organization->document_path, 404);

        if (! Storage::disk('local')->exists($organization->document_path)) {
            return back()->with('error', 'The verification document is missing from storage.');
        }

        return Storage::disk('local')->response($organization->document_path);
    }
}