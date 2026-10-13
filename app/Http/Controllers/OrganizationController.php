<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\BloodRequest;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    /**
     * Show this organization's verification status.
     */
    public function show(Organization $organization)
    {
        abort_unless($organization->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('organizations.show', compact('organization'));
    }

    /**
     * Admin: dashboard showing platform stats + verification queue.
     */
    public function adminIndex()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $all = Organization::with('user')->latest()->get();
        $status = in_array(request('status'), ['pending', 'approved', 'rejected'], true) ? request('status') : null;

        // Pending registrations come first; they are the ones waiting on an admin.
        $organizations = $all
            ->when($status, fn ($list) => $list->where('verification_status', $status))
            ->sortBy(fn ($org) => $org->verification_status === 'pending' ? 0 : 1)
            ->values();

        $stats = [
            'total' => $all->count(),
            'pending' => $all->where('verification_status', 'pending')->count(),
            'approved' => $all->where('verification_status', 'approved')->count(),
            'rejected' => $all->where('verification_status', 'rejected')->count(),
            'total_requests' => BloodRequest::count(),
            'awaiting_priority' => BloodRequest::where('status', 'open')->where('priority_confirmed', false)->count(),
        ];

        return view('admin.organizations.index', compact('organizations', 'stats', 'status'));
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
            'rejection_note' => null,
        ]);

        AuditLog::record('Organization Approved', "{$organization->org_name} was approved.");

        return back()->with('success', "{$organization->org_name} has been approved.");
    }

    /**
     * Admin: reject an organization.
     */
    public function reject(Request $request, Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate(['note' => 'nullable|string|max:1000']);

        $organization->update([
            'verification_status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'rejection_note' => $data['note'] ?? null,
        ]);

        AuditLog::record('Organization Rejected', "{$organization->org_name} was rejected.");

        return back()->with('success', "{$organization->org_name} has been rejected.");
    }

    /**
     * A rejected applicant sends a new verification document; the application goes back to pending.
     */
    public function resubmit(Request $request, Organization $organization)
    {
        abort_unless($organization->user_id === auth()->id(), 403);

        if ($organization->verification_status !== 'rejected') {
            return back()->with('error', 'Only an application that was not approved can be sent again.');
        }

        $request->validate([
            'verification_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $organization->update([
            'document_path' => $request->file('verification_document')->store('org-documents', 'local'),
            'verification_status' => 'pending',
            'verified_at' => null,
            'verified_by' => null,
            'rejection_note' => null,
        ]);

        AuditLog::record('Organization Resubmitted', "{$organization->org_name} sent a new verification document for review.");

        return back()->with('success', 'Your new document was sent. The application is waiting for review again.');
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