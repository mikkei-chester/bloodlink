<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Support\AuditCategories;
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
        $category = AuditCategories::valid($request->input('category'));

        // Everything done for this organization, by the owner and every staff member (removed ones too).
        $matching = AuditLog::query()
            ->whereIn('admin_id', $org->teamUserIds())
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('action', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")));

        $logs = AuditCategories::scope((clone $matching)->with('admin'), $category)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $categoryCounts = AuditCategories::counts($matching);

        return view('organization.activity', compact('org', 'logs', 'search', 'category', 'categoryCounts'));
    }
}
