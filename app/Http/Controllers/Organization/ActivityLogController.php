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

        $logs = AuditLog::where('admin_id', auth()->id())
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('action', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('organization.audit-log', compact('org', 'logs', 'search'));
    }
}
