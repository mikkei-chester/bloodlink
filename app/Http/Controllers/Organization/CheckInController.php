<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\User;
use App\Support\UserDonationHistory;
use Illuminate\Http\Request;

/**
 * Drive check-in. A member's QR code opens this page with their code; staff can also type the code.
 * It shows who the member is, whether they can give, and the organization's drives running today,
 * each with a button to log their one-bag donation through the normal drive log.
 */
class CheckInController extends Controller
{
    public function show(Request $request, ?string $code = null)
    {
        $org = auth()->user()->organization;
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($code ?? $request->query('code', ''))));

        $member = null;
        if ($code !== '') {
            $member = User::with('donorProfile')->where('checkin_code', $code)->first();
            // Only members can donate; an admin or organization account is never found here.
            if ($member && ! $member->isMember()) {
                $member = null;
            }
        }

        // Drives of this organization that are on today and not cancelled.
        $drives = DonationDrive::where('organization_id', $org->id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('date', now()->localDate()->toDateString())
            ->orderBy('start_time')
            ->get();

        $loggedAt = $member
            ? DriveDonation::where('donor_id', $member->id)->whereIn('drive_id', $drives->pluck('id'))->pluck('drive_id')->all()
            : [];
        $signedUpFor = $member
            ? DriveSignup::where('user_id', $member->id)->where('status', 'signed_up')->whereIn('drive_id', $drives->pluck('id'))->pluck('drive_id')->all()
            : [];

        return view('organization.drives.check-in', [
            'org' => $org,
            'code' => $code,
            'member' => $member,
            'nextEligible' => $member ? UserDonationHistory::nextEligible($member->donorProfile) : null,
            'drives' => $drives,
            'loggedAt' => $loggedAt,
            'signedUpFor' => $signedUpFor,
            'bloodTypes' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
        ]);
    }
}
