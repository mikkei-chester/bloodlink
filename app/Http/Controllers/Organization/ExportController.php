<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\StockMovement;
use App\Support\Csv;

/**
 * CSV downloads of an organization's own records, for its reports.
 */
class ExportController extends Controller
{
    public function requests()
    {
        $org = auth()->user()->organization;
        AuditLog::record('Data Exported', 'Exported blood requests as CSV.');

        $rows = BloodRequest::with('requester:id,name')
            ->where('organization_id', $org->id)
            ->latest()
            ->lazy()
            ->map(fn (BloodRequest $r) => [
                $r->id,
                $r->created_at->toDisplay()->format('Y-m-d H:i'),
                $r->requester->name ?? 'Deleted account',
                $r->blood_type_needed,
                $r->units_needed,
                $r->effective_urgency ? ucfirst($r->effective_urgency) : 'Not set',
                str_replace('_', ' ', $r->status),
                $r->expires_at?->format('Y-m-d'),
                $r->hospital_location,
                $r->city,
                $r->dispatched_at?->toDisplay()->format('Y-m-d H:i'),
            ]);

        return Csv::download(
            $this->filename($org, 'blood-requests'),
            ['Request', 'Posted', 'Requester', 'Blood type', 'Bags', 'Priority', 'Status', 'Needed by', 'Hospital', 'City', 'Dispatched'],
            $rows
        );
    }

    public function movements()
    {
        $org = auth()->user()->organization;
        AuditLog::record('Data Exported', 'Exported stock movements as CSV.');

        $rows = StockMovement::with('actor:id,name')
            ->where('organization_id', $org->id)
            ->latest()
            ->lazy()
            ->map(fn (StockMovement $m) => [
                $m->created_at->toDisplay()->format('Y-m-d H:i'),
                $m->type,
                $m->blood_type,
                $m->change,
                $m->reference,
                $m->blood_request_id,
                $m->drive_id,
                $m->actor->name ?? 'System',
            ]);

        return Csv::download(
            $this->filename($org, 'stock-movements'),
            ['Date', 'Movement', 'Blood type', 'Bags (+ in, - out)', 'Reference', 'Request', 'Drive', 'Recorded by'],
            $rows
        );
    }

    public function drive(DonationDrive $drive)
    {
        $org = auth()->user()->organization;
        abort_unless($drive->organization_id === $org->id, 403);
        AuditLog::record('Data Exported', "Exported the donations of drive #{$drive->id} as CSV.");

        $bags = BloodUnit::whereIn('drive_donation_id', $drive->driveDonations()->pluck('id'))
            ->orderBy('unit_number')->get()->groupBy('drive_donation_id');

        $rows = $drive->driveDonations()->with('donor:id,name')->orderBy('created_at')->get()
            ->map(fn ($d) => [
                $d->donor->name ?? ($d->walk_in_name ? $d->walk_in_name.' (walk-in)' : 'Walk-in'),
                $d->blood_type,
                $d->units_donated,
                $d->attended ? 'Attended' : 'Did not donate',
                ($bags[$d->id] ?? collect())->pluck('unit_number')->join(' '),
                $d->created_at->toDisplay()->format('Y-m-d H:i'),
            ]);

        return Csv::download(
            $this->filename($org, 'drive-'.$drive->id.'-donations'),
            ['Donor', 'Blood type', 'Bags', 'Attendance', 'Bag numbers', 'Logged'],
            $rows
        );
    }

    private function filename($org, string $what): string
    {
        return 'bloodlink-'.str($org->org_name)->slug().'-'.$what.'-'.now()->toDisplay()->format('Y-m-d').'.csv';
    }
}
