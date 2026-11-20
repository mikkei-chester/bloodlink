<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonationDrive;
use App\Models\DriveSignup;
use Illuminate\Support\Facades\DB;

class DriveSignupController extends Controller
{
    /**
     * Sign the member up for a drive. Any member may sign up; a donor card is not needed,
     * because a first-time donor gets one when their donation is logged.
     */
    public function store(DonationDrive $drive)
    {
        $user = auth()->user();

        if (! $drive->signupsOpen()) {
            return back()->with('error', 'Sign-up for this drive is closed.');
        }

        $result = DB::transaction(function () use ($drive, $user) {
            // Lock the drive so two people cannot take the last place at once.
            $locked = DonationDrive::whereKey($drive->id)->lockForUpdate()->first();

            $existing = DriveSignup::where('drive_id', $drive->id)->where('user_id', $user->id)->first();
            if ($existing && $existing->status === 'signed_up') {
                return 'already';
            }

            if ($locked->max_signups !== null && $locked->activeSignups()->count() >= $locked->max_signups) {
                return 'full';
            }

            DriveSignup::updateOrCreate(
                ['drive_id' => $drive->id, 'user_id' => $user->id],
                ['status' => 'signed_up', 'reminded_at' => null, 'day_of_reminded_at' => null]
            );

            return 'ok';
        });

        if ($result === 'already') {
            return back()->with('success', 'You are already signed up for this drive.');
        }

        if ($result === 'full') {
            return back()->with('error', 'This drive has no places left.');
        }

        AuditLog::record('Drive Sign-up', "{$user->name} signed up for drive \"{$drive->title}\".");

        return back()->with('success', "You're signed up. We'll remind you the day before and on the morning of the drive.");
    }

    /**
     * Cancel the member's own sign-up.
     */
    public function destroy(DonationDrive $drive)
    {
        $user = auth()->user();

        $signup = DriveSignup::where('drive_id', $drive->id)
            ->where('user_id', $user->id)
            ->where('status', 'signed_up')
            ->first();

        if (! $signup) {
            return back()->with('error', 'You are not signed up for this drive.');
        }

        if (! $drive->signupsOpen()) {
            return back()->with('error', 'This drive has already started, so the sign-up can no longer be cancelled.');
        }

        $signup->update(['status' => 'cancelled']);

        AuditLog::record('Drive Sign-up Cancelled', "{$user->name} cancelled their sign-up for drive \"{$drive->title}\".");

        return back()->with('success', 'Your sign-up was cancelled.');
    }
}
