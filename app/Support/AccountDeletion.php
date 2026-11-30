<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\User;
use App\Notifications\RequestCancelled;
use Illuminate\Support\Facades\Notification;

/**
 * What has to happen before an account is deleted, whether its owner or an administrator deletes it.
 * (Whether it may be deleted at all is User::organizationThatKeepsThisAccount() and the last-admin rule.)
 */
class AccountDeletion
{
    /**
     * Cancel the person's open blood requests and tell each blood bank. Requests are kept when an account
     * goes, so without this they stayed open with nobody to receive them, and bags could still be released.
     */
    public static function closeOpenRequests(User $user): void
    {
        $open = BloodRequest::with('organization')
            ->where('requester_id', $user->id)
            ->whereIn('status', RequestStatuses::OPEN)
            ->get();

        foreach ($open as $request) {
            // Released or closed since it was read: leave it as it is.
            if (! CloseBloodRequest::handle($request, 'cancelled')) {
                continue;
            }

            AuditLog::record('Request Cancelled', "Request #{$request->id} was cancelled because the requester's account was deleted.");

            if ($organization = $request->organization) {
                Notification::send($organization->teamUsers(), new RequestCancelled($request, accountDeleted: true));
            }
        }
    }
}
