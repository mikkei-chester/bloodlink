<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Notifications\ReviewWaiting;
use Illuminate\Http\Request;

/**
 * The applicant's side of verification. These pages are open before approval,
 * so this does not extend OrganizationController and sits outside `org.approved`.
 */
class ApplicationController extends Controller
{
    /**
     * Show this organization's verification status.
     */
    public function show(Organization $organization)
    {
        // The owner, an administrator, and (once the organization is suspended, which sends the whole
        // team here) its active staff.
        abort_unless(
            $organization->user_id === auth()->id()
                || auth()->user()->role === 'admin'
                || $organization->teamUsers()->contains('id', auth()->id()),
            403
        );

        return view('organization.application', compact('organization'));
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
        ReviewWaiting::toAdmins('organizations', "{$organization->org_name} sent a new document after a rejection.", 'Its application is waiting for review again.');

        return back()->with('success', 'Your new document was sent. The application is waiting for review again.');
    }
}
