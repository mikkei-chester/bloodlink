<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\BloodRequest;
use App\Models\AuditLog;
use App\Notifications\OrganizationVerificationUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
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

        // Approving gives the account an organization portal and the right to receive blood requests,
        // so its email must be shown to belong to the applicant first.
        if ($organization->verification_status !== 'approved' && ! $organization->user?->hasVerifiedEmail()) {
            return back()->with('error', "{$organization->org_name} cannot be approved yet: the applicant has not confirmed their email address. BloodLink sent them a link when they registered.");
        }

        // A repeated or double-clicked Approve changes nothing, so it tells nobody again.
        $changed = $organization->verification_status !== 'approved';

        $organization->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'rejection_note' => null,
        ]);

        AuditLog::record('Organization Approved', "{$organization->org_name} was approved.");
        if ($changed) {
            // The owner and any active staff: messages for an organization go to its whole team.
            Notification::send($organization->teamUsers(), new OrganizationVerificationUpdated($organization, 'approved'));
        }

        return back()->with('success', "{$organization->org_name} has been approved.");
    }

    /**
     * Admin: reject an organization.
     */
    public function reject(Request $request, Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate(['note' => 'nullable|string|max:1000']);

        // Rejecting again only tells them again when the note they will read is different.
        $changed = $organization->verification_status !== 'rejected'
            || $organization->rejection_note !== ($data['note'] ?? null);

        $organization->update([
            'verification_status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'rejection_note' => $data['note'] ?? null,
        ]);

        AuditLog::record('Organization Rejected', "{$organization->org_name} was rejected.");
        if ($changed) {
            Notification::send($organization->teamUsers(), new OrganizationVerificationUpdated($organization, 'rejected'));
        }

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
