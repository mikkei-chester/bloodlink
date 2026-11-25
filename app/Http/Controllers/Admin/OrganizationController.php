<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\Organization;
use App\Notifications\AccountAccessChanged;
use App\Notifications\OrganizationVerificationUpdated;
use App\Support\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $status = in_array(request('status'), ['pending', 'approved', 'rejected', 'suspended'], true) ? request('status') : null;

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
            'suspended' => $all->where('verification_status', 'suspended')->count(),
            'total_requests' => BloodRequest::count(),
            'awaiting_priority' => BloodRequest::where('status', 'open')->where('priority_confirmed', false)->count(),
        ];

        // Shown in the Suspend dialog: what stays open at an organization when it is suspended.
        $openByOrg = BloodRequest::whereIn('status', ['open', 'awaiting_stock'])
            ->whereNotNull('organization_id')
            ->selectRaw('organization_id, count(*) as n')
            ->groupBy('organization_id')
            ->pluck('n', 'organization_id');

        return view('admin.organizations.index', compact('organizations', 'stats', 'status', 'openByOrg'));
    }

    /**
     * Admin: approve an organization.
     */
    public function approve(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        if ($organization->isSuspended()) {
            return back()->with('error', "{$organization->org_name} is suspended. Use Reinstate to open it again.");
        }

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

        if ($organization->isSuspended()) {
            return back()->with('error', "{$organization->org_name} is suspended. Reinstate it first if you want to review it again.");
        }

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
     * Admin: suspend an approved organization. Its portal closes for the whole team (they see a
     * notice on the application page, as an unapproved organization does), it drops out of every
     * listing and routing that means "approved organizations only", and its owner and staff are
     * emailed the reason. Nothing is deleted: stock, requests and drives stay as they are, and
     * reinstating returns the organization to approved.
     */
    public function suspend(Request $request, Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);

        if ($organization->verification_status !== 'approved') {
            return back()->with('error', "Only an approved organization can be suspended. {$organization->org_name} is not approved.");
        }

        DB::transaction(function () use ($organization, $data) {
            $organization->forceFill([
                'verification_status' => 'suspended',
                'suspended_at' => now(),
                'suspension_reason' => $data['reason'],
                'suspended_by' => auth()->id(),
            ])->save();

            AuditLog::record('Organization Suspended', "{$organization->org_name} was suspended. Reason: {$data['reason']}");
        });

        $this->tell($organization->teamUsers(), new AccountAccessChanged('suspended', $organization->org_name, $data['reason']));

        $open = BloodRequest::where('organization_id', $organization->id)->whereIn('status', ['open', 'awaiting_stock'])->count();

        return back()->with('success', "{$organization->org_name} was suspended."
            .($open > 0 ? " {$open} open request".($open === 1 ? '' : 's').' sent to it will stay open until they expire, because its team cannot act on them now.' : ''));
    }

    /**
     * Admin: reinstate a suspended organization. It returns to approved, with everything as it was.
     */
    public function reinstate(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        if (! $organization->isSuspended()) {
            return back()->with('error', "{$organization->org_name} is not suspended.");
        }

        DB::transaction(function () use ($organization) {
            $organization->forceFill([
                'verification_status' => 'approved',
                'suspended_at' => null,
                'suspension_reason' => null,
                'suspended_by' => null,
            ])->save();

            AuditLog::record('Organization Reinstated', "{$organization->org_name} was reinstated.");
        });

        $this->tell($organization->teamUsers(), new AccountAccessChanged('reinstated', $organization->org_name));

        return back()->with('success', "{$organization->org_name} was reinstated and its portal is open again.");
    }

    /**
     * The email is a courtesy on top of a change that has already been saved: a mail server that is
     * down must not undo or hide it.
     */
    private function tell($users, AccountAccessChanged $notification): void
    {
        try {
            Notification::sendNow($users, $notification);
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);
        }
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
