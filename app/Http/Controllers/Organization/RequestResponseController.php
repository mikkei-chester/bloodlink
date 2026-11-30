<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\DonorProfile;
use App\Models\Response;
use App\Models\StockMovement;
use App\Notifications\DonorResponseUpdated;
use App\Support\Stock\StockTransaction;
use Illuminate\Http\Request;

class RequestResponseController extends Controller
{
    /**
     * Confirm or decline a donor who offered to help with a request.
     */
    public function update(Request $request, BloodRequest $bloodRequest, Response $response)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);
        abort_unless($response->blood_request_id === $bloodRequest->id, 404);
        abort_unless($response->donor_id, 404); // the donor's account was deleted

        $data = $request->validate([
            'status' => 'required|in:confirmed,declined',
        ]);

        if ($this->donationExists($bloodRequest, $response)) {
            return back()->with('error', 'A donation has already been recorded for this donor.');
        }

        $response->update($data);

        $response->donor?->notify(new DonorResponseUpdated($bloodRequest, $data['status']));

        $donorName = $response->donor->name ?? 'A donor';
        AuditLog::record('Donor Response '.ucfirst($data['status']), "{$donorName}'s offer for request #{$bloodRequest->id} was {$data['status']}.");

        return back()->with('success', "{$donorName} was {$data['status']}.");
    }

    /**
     * Record the donation a confirmed donor made for a request. The units go into stock;
     * the request is still dispatched in the usual way.
     */
    public function storeDonation(Request $request, BloodRequest $bloodRequest, Response $response)
    {
        $org = auth()->user()->organization;
        abort_unless($bloodRequest->organization_id === $org->id, 403);
        abort_unless($response->blood_request_id === $bloodRequest->id, 404);
        abort_unless($response->donor_id, 404); // the donor's account was deleted

        if ($response->status !== 'confirmed') {
            return back()->with('error', 'Confirm this donor before recording their donation.');
        }

        if ($this->donationExists($bloodRequest, $response)) {
            return back()->with('error', 'A donation has already been recorded for this donor.');
        }

        $data = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
        ]);
        // One person gives one bag of whole blood per donation.
        $data['units'] = (int) config('blood.bags_per_donation');

        $recorded = StockTransaction::run($org->id, function () use ($org, $bloodRequest, $response, $data) {
            // Checked again under a lock on the response: two sends at once both pass the check
            // above, and only the first may add a bag.
            Response::whereKey($response->id)->lockForUpdate()->first();
            if ($this->donationExists($bloodRequest, $response)) {
                return false;
            }

            $donation = Donation::create([
                'donor_id' => $response->donor_id,
                'blood_request_id' => $bloodRequest->id,
                'organization_id' => $org->id,
                'blood_type' => $data['blood_type'],
                'units' => $data['units'],
                'donation_date' => now()->localDate()->toDateString(),
                'location' => $org->facility_address ?: $org->org_name,
            ]);

            for ($i = 0; $i < $data['units']; $i++) {
                BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'source' => 'walk_in',
                    'donor_id' => $response->donor_id,
                    'donation_id' => $donation->id,
                    'expires_at' => now()->localDate()->addDays(config('blood.shelf_life_days'))->toDateString(),
                    'status' => 'available',
                ]);
            }

            BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            )->increment('units_available', $data['units']);

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $data['blood_type'],
                'type' => 'INTAKE',
                'change' => $data['units'],
                'user_id' => auth()->id(),
                'blood_request_id' => $bloodRequest->id,
                'reference' => "request donation · req:#{$bloodRequest->id}",
            ]);

            // Donating is what verifies a donor. Their recorded blood type is left as it is.
            $today = now()->localDate()->toDateString();
            DonorProfile::where('user_id', $response->donor_id)->update([
                'verification_status' => 'approved',
                'verified_at' => now(),
                'verified_by' => auth()->id(),
                // is_available stays as the donor set it on their card.
            ]);
            // Like drives and Record intake: the date of the last donation never moves backwards.
            DonorProfile::where('user_id', $response->donor_id)
                ->where(fn ($q) => $q->whereNull('last_donation_date')->orWhere('last_donation_date', '<', $today))
                ->update(['last_donation_date' => $today]);

            $donorName = $response->donor->name ?? 'a donor';
            AuditLog::record('Request Donation Recorded', "Recorded {$data['units']} bag of {$data['blood_type']} from {$donorName} for request #{$bloodRequest->id}.");

            return true;
        });

        if (! $recorded) {
            return back()->with('error', 'A donation has already been recorded for this donor.');
        }

        $response->donor?->notify(new DonorResponseUpdated($bloodRequest, 'donated'));

        return back()->with('success', "Donation recorded: 1 bag of {$data['blood_type']} added to stock.");
    }

    private function donationExists(BloodRequest $bloodRequest, Response $response): bool
    {
        return Donation::where('blood_request_id', $bloodRequest->id)
            ->where('donor_id', $response->donor_id)
            ->exists();
    }
}
