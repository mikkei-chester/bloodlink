<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * The organization's own activity log.
 */
class ActivityLogController extends OrganizationController
{
    public function auditLog(Request $request)
    {
        $org = auth()->user()->organization;
        $search = trim((string) $request->input('q', ''));

        // Everything done for this organization, by the owner and every staff member (removed ones too).
        $logs = AuditLog::with('admin')
            ->whereIn('admin_id', $org->teamUserIds())
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('action', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('organization.activity', compact('org', 'logs', 'search'));
    }
}
