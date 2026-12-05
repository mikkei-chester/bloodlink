<?php

namespace App\Support\Stock;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\RequesterReceivedElsewhere;
use App\Support\DonorAlerts;
use Illuminate\Support\Facades\Notification;

/**
 * Issues bags to a blood request. This is the only way bags are issued to a request: the stock page's
 * Log dispatch refuses a request number and sends staff to the request's page instead.
 *
 * It does the whole job in one transaction: re-reads the request and the stock row under a lock (so two
 * dispatches cannot both pass the checks), takes the unexpired bags with the soonest expiry first, marks
 * them used, lowers the counter, writes the DISPATCH movement, and tells the requester. When there are
 * not enough bags it holds the request as awaiting stock instead and alerts matching donors.
 *
 * It knows nothing about HTTP, so the organization's request page and the simulation share it. The caller
 * has already decided the organization may act on this request (ownership is checked in the controller).
 * Audit entries are written under whoever is signed in, as everywhere else; code that runs without a
 * request (the simulation) signs the acting staff member in first.
 */
class DispatchBloodRequest
{
    public function handle(Organization $org, BloodRequest $bloodRequest, ?User $actor = null): DispatchResult
    {
        $actorId = ($actor ?? auth()->user())?->id;

        return StockTransaction::run($org->id, function () use ($org, $bloodRequest, $actorId) {
            // Lock the request, then its stock row, so two dispatches cannot both pass the checks.
            $bloodRequest = BloodRequest::whereKey($bloodRequest->id)->lockForUpdate()->first();

            if (! $bloodRequest->priority_confirmed) {
                return new DispatchResult(DispatchResult::PRIORITY_NOT_CONFIRMED, $bloodRequest);
            }

            if ($bloodRequest->status === 'fulfilled') {
                return new DispatchResult(DispatchResult::ALREADY_FULFILLED, $bloodRequest);
            }

            if ($bloodRequest->status === 'expired') {
                return new DispatchResult(DispatchResult::EXPIRED, $bloodRequest);
            }

            if ($bloodRequest->status === 'cancelled') {
                return new DispatchResult(DispatchResult::CANCELLED, $bloodRequest);
            }

            $stock = BloodStock::where('organization_id', $org->id)
                ->where('blood_type', $bloodRequest->blood_type_needed)
                ->lockForUpdate()
                ->first();

            // FEFO (first expired, first out): non-expired available units, soonest expiry first, then earliest intake.
            $batch = BloodUnit::where('organization_id', $org->id)
                ->where('blood_type', $bloodRequest->blood_type_needed)
                ->where('status', 'available')
                ->whereDate('expires_at', '>=', now()->localDate()->toDateString())
                ->orderBy('expires_at')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->limit($bloodRequest->units_needed)
                ->get();

            // What can actually be issued: unexpired units, never more than the counter says.
            $available = min($batch->count(), $stock->units_available ?? 0);

            if ($available < $bloodRequest->units_needed) {
                $bloodRequest->update(['status' => 'awaiting_stock']);

                $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
                    $bloodRequest, 'awaiting_stock'
                ));

                AuditLog::record('Dispatch Blocked', "Request #{$bloodRequest->id} blocked — insufficient {$bloodRequest->blood_type_needed} stock (had {$available}, needed {$bloodRequest->units_needed}).");

                // Waiting for stock: tell matching donors nearby, unless they were told when it was posted.
                DonorAlerts::forRequest($bloodRequest, $available);

                return new DispatchResult(DispatchResult::AWAITING_STOCK, $bloodRequest, $available);
            }

            BloodUnit::whereIn('id', $batch->pluck('id'))->update(['status' => 'used', 'dispatched_request_id' => $bloodRequest->id]);
            $stock->decrement('units_available', $bloodRequest->units_needed);

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $bloodRequest->blood_type_needed,
                'type' => 'DISPATCH',
                'change' => -$bloodRequest->units_needed,
                'user_id' => $actorId,
                'blood_request_id' => $bloodRequest->id,
                'reference' => "Request dispatch · req:#{$bloodRequest->id}",
            ]);

            $bloodRequest->update(['status' => 'fulfilled', 'dispatched_at' => now(), 'dispatched_by' => $actorId]);

            // The same need may be waiting at other blood banks too. Nothing is closed for them: the
            // requester is asked, and each of those teams is told to confirm before releasing.
            $others = $bloodRequest->otherOpenForSameNeed()->with('organization')->get();

            $bloodRequest->requester?->notify(new BloodRequestStatusUpdated(
                $bloodRequest, 'dispatched', $others->isEmpty() ? null : (string) $others->count()
            ));

            foreach ($others as $other) {
                if ($other->organization) {
                    Notification::send($other->organization->teamUsers(), new RequesterReceivedElsewhere($other));
                }
            }

            AuditLog::record('Request Dispatched', "Request #{$bloodRequest->id} fulfilled — {$bloodRequest->units_needed} unit(s) of {$bloodRequest->blood_type_needed} deducted.");

            return new DispatchResult(DispatchResult::FULFILLED, $bloodRequest, $available);
        });
    }
}
