<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\Organization;
use App\Support\Csv;

/**
 * Network-wide CSV downloads for administrators. Requests leave out who asked for blood.
 */
class ExportController extends Controller
{
    public function organizations()
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        AuditLog::record('Data Exported', 'Exported organizations as CSV.');

        $rows = Organization::orderBy('org_name')->lazy()->map(fn (Organization $o) => [
            $o->id,
            $o->org_name,
            str_replace('_', ' ', $o->org_type),
            $o->city,
            $o->verification_status,
            $o->verified_at?->toDisplay()->format('Y-m-d'),
            $o->created_at->toDisplay()->format('Y-m-d'),
        ]);

        return Csv::download(
            'bloodlink-organizations-'.now()->toDisplay()->format('Y-m-d').'.csv',
            ['Organization', 'Name', 'Type', 'City', 'Verification', 'Verified', 'Registered'],
            $rows
        );
    }

    public function requests()
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        AuditLog::record('Data Exported', 'Exported blood requests (all organizations) as CSV.');

        $rows = BloodRequest::with('organization:id,org_name')->latest()->lazy()->map(fn (BloodRequest $r) => [
            $r->id,
            $r->created_at->toDisplay()->format('Y-m-d'),
            $r->organization->org_name ?? 'Deleted organization',
            $r->blood_type_needed,
            $r->units_needed,
            $r->effective_urgency ? ucfirst($r->effective_urgency) : 'Not set',
            str_replace('_', ' ', $r->status),
            $r->city,
            $r->dispatched_at?->toDisplay()->format('Y-m-d'),
        ]);

        return Csv::download(
            'bloodlink-blood-requests-'.now()->toDisplay()->format('Y-m-d').'.csv',
            ['Request', 'Posted', 'Organization', 'Blood type', 'Bags', 'Priority', 'Status', 'City', 'Dispatched'],
            $rows
        );
    }
}
