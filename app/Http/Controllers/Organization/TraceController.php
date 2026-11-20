<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Models\BloodUnit;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Bag lookup and recall. Forwards: find a bag by its unit number and see where it came from and where it
 * went. Backwards (look-back): every bag one donor gave this organization and where each went, which is
 * what a blood bank needs when a donor later turns out to be unsafe. Only this organization's own bags;
 * nothing new is stored, it reads the links the ledger already keeps.
 */
class TraceController extends OrganizationController
{
    public function index(Request $request)
    {
        $org = auth()->user()->organization;

        $q = trim((string) $request->input('bag', ''));
        $matches = collect();
        if ($q !== '') {
            $matches = BloodUnit::where('organization_id', $org->id)
                ->where('unit_number', 'like', '%'.$q.'%')
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        // One match opens straight away; several are listed to choose from.
        $bag = $matches->count() === 1 ? $matches->first() : null;
        if ($request->filled('unit')) {
            $bag = BloodUnit::where('organization_id', $org->id)->whereKey((int) $request->input('unit'))->first();
        }

        $donor = null;
        $donorBags = collect();
        if ($request->filled('donor')) {
            $donor = User::find((int) $request->input('donor'));
            abort_unless($donor?->isMember(), 404);

            $donorBags = BloodUnit::with(['driveDonation.drive', 'donation', 'dispatchedRequest'])
                ->where('organization_id', $org->id)
                ->where('donor_id', $donor->id)
                ->orderByDesc('created_at')
                ->get();

            // A look-back is a sensitive search about one person, so it is on the record.
            AuditLog::record('Donor Look-back', "Listed the {$donorBags->count()} bag(s) {$donor->name} gave and where they went.");
        }

        return view('organization.stock.trace', [
            'org' => $org,
            'q' => $q,
            'matches' => $matches,
            'bag' => $bag?->load(['donor', 'driveDonation.drive', 'donation.bloodRequest', 'dispatchedRequest']),
            'history' => $bag ? self::history($bag) : [],
            'donor' => $donor,
            'donorBags' => $donorBags,
        ]);
    }

    /**
     * A bag's life as steps: where it came from, its expiry, and how it left stock (or that it is still in).
     *
     * @return list<array{icon: string, title: string, detail: ?string, date: ?string, link: ?string}>
     */
    public static function history(BloodUnit $bag): array
    {
        $date = fn ($value) => $value?->toDisplay()->format('M j, Y · g:i A');

        $origin = match (true) {
            (bool) $bag->driveDonation => ['Collected at a drive', $bag->driveDonation->drive?->title.' ('.$bag->driveDonation->drive?->date?->format('M j, Y').')', $bag->driveDonation->drive ? route('organization.drives.show', $bag->driveDonation->drive) : null],
            // A donation without a request is a member's bag from Record intake: the default below.
            (bool) $bag->donation?->blood_request_id => ['Given for a blood request', 'Donation for request #'.$bag->donation->blood_request_id, $bag->donation->bloodRequest ? route('organization.requests.show', $bag->donation->bloodRequest) : null],
            $bag->source === 'transfer' => ['Received by transfer', null, null],
            $bag->source === 'drive' => ['Given by a registered member', $bag->donation ? 'Collected on '.$bag->donation->donation_date->format('M j, Y') : null, null],
            default => ['Given by a walk-in donor', null, null],
        };

        $steps = [[
            'icon' => 'box-arrow-in-down',
            'title' => $origin[0],
            'detail' => trim(($bag->donor ? 'Donor: '.$bag->donor->name.'. ' : '').($origin[1] ?? '')) ?: null,
            'date' => $date($bag->created_at),
            'link' => $origin[2],
        ]];

        $steps[] = ['icon' => 'calendar-x', 'title' => 'Expires', 'detail' => null, 'date' => $bag->expires_at->format('M j, Y'), 'link' => null];

        $steps[] = match ($bag->status) {
            'available' => ['icon' => 'droplet-half', 'title' => 'Still in stock', 'detail' => null, 'date' => null, 'link' => null],
            'used' => $bag->dispatchedRequest
                ? ['icon' => 'send-check', 'title' => 'Issued to request #'.$bag->dispatchedRequest->id, 'detail' => $bag->dispatchedRequest->hospital_location, 'date' => $date($bag->dispatchedRequest->dispatched_at ?? $bag->updated_at), 'link' => route('organization.requests.show', $bag->dispatchedRequest)]
                : ['icon' => 'send', 'title' => 'Issued outside a BloodLink request', 'detail' => 'A hospital order, transfer or priority dispatch logged on the stock page.', 'date' => $date($bag->updated_at), 'link' => route('organization.stock.movements')],
            'expired' => ['icon' => 'trash3', 'title' => 'Discarded', 'detail' => 'Expired or unusable.', 'date' => $date($bag->updated_at), 'link' => null],
            'removed' => ['icon' => 'dash-circle', 'title' => 'Taken out in a count correction', 'detail' => 'Missing, damaged or mislabelled; the reason is in the stock movements.', 'date' => $date($bag->updated_at), 'link' => route('organization.stock.movements', ['type' => 'ADJUST'])],
            default => ['icon' => 'question-circle', 'title' => ucfirst($bag->status), 'detail' => null, 'date' => $date($bag->updated_at), 'link' => null],
        };

        return $steps;
    }
}
