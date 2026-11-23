<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonationDrive;
use App\Models\DriveSignup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriveSignupController extends Controller
{
    /**
     * Sign the member up for a drive. Any member may sign up; a donor card is not needed,
     * because a first-time donor gets one when their donation is logged.
     *
     * The drive page shows the sign-up straight away and sends this in the background
     * (data-optimistic), asking for JSON; the server still decides (closed, full), and the page puts
     * the old state back with the message when it refuses. A plain form post works as before.
     */
    public function store(Request $request, DonationDrive $drive)
    {
        $user = auth()->user();

        if (! $drive->signupsOpen()) {
            return $this->refused($request, 'Sign-up for this drive is closed.');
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
            return $this->done($request, $drive, true, 'You are already signed up for this drive.');
        }

        if ($result === 'full') {
            return $this->refused($request, 'This drive has no places left.');
        }

        AuditLog::record('Drive Sign-up', "{$user->name} signed up for drive \"{$drive->title}\".");

        return $this->done($request, $drive, true, "You're signed up. We'll remind you the day before and on the morning of the drive.");
    }

    /**
     * Cancel the member's own sign-up.
     */
    public function destroy(Request $request, DonationDrive $drive)
    {
        $user = auth()->user();

        $signup = DriveSignup::where('drive_id', $drive->id)
            ->where('user_id', $user->id)
            ->where('status', 'signed_up')
            ->first();

        if (! $signup) {
            return $this->refused($request, 'You are not signed up for this drive.');
        }

        if (! $drive->signupsOpen()) {
            return $this->refused($request, 'This drive has already started, so the sign-up can no longer be cancelled.');
        }

        $signup->update(['status' => 'cancelled']);

        AuditLog::record('Drive Sign-up Cancelled', "{$user->name} cancelled their sign-up for drive \"{$drive->title}\".");

        return $this->done($request, $drive, false, 'Your sign-up was cancelled.');
    }

    /** The answer when the sign-up state is now what the member asked for. */
    private function done(Request $request, DonationDrive $drive, bool $signedUp, string $message)
    {
        if ($request->expectsJson()) {
            // A new sign-up reloads the page to show the check-in QR code, so the message is kept for it.
            if ($signedUp) {
                session()->flash('success', $message);
            }

            return response()->json([
                'ok' => true,
                'signed_up' => $signedUp,
                'signup_count' => $drive->activeSignups()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /** The answer when nothing was changed. */
    private function refused(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
