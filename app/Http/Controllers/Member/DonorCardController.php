<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonorProfile;
use App\Notifications\ReviewWaiting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DonorCardController extends Controller
{
    public function create()
    {
        // A pending or approved card stands (as in store); a rejected one is replaced from here, showing why.
        $existing = auth()->user()->donorProfile;

        if ($existing && $existing->verification_status !== 'rejected') {
            return redirect()->route('donors.show', $existing);
        }

        return view('member.donor-card.create', ['rejected' => $existing]);
    }

    public function show(DonorProfile $donor)
    {
        abort_unless($donor->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('member.donor-card.show', [
            'donor' => $donor,
            'layout' => auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member',
        ]);
    }

    /**
     * The donor's own switch for "available to donate": while off, BloodLink does not tell them about
     * blood needed nearby (DonorAlerts) or that they can donate again (eligibility reminders).
     */
    public function availability(Request $request, DonorProfile $donor)
    {
        abort_unless($donor->user_id === auth()->id(), 403);

        $available = $request->validate(['is_available' => 'required|boolean'])['is_available'];
        $donor->update(['is_available' => (bool) $available]);

        AuditLog::record('Donor Availability Changed', auth()->user()->name.' marked themselves '.($available ? 'available' : 'not available').' to donate.');

        $message = $available
            ? 'You are available to donate. BloodLink will tell you when your type is needed nearby and when you can give again.'
            : 'You are marked as not available. BloodLink will not ask you to donate until you turn this back on.';

        // The page switches the card straight away and sends this in the background (data-optimistic).
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_available' => (bool) $available, 'message' => $message]);
        }

        return redirect()->route('donors.show', $donor)->with('success', $message);
    }

    public function store(Request $request)
    {
        // One donor profile per user (donor_profiles.user_id is unique). A pending or approved
        // card stands; a rejected one can be replaced by a new submission.
        $existing = auth()->user()->donorProfile;

        if ($existing && $existing->verification_status !== 'rejected') {
            return redirect()->route('donors.show', $existing)
                ->with('success', 'You have already submitted a donor card.');
        }

        $validated = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'last_donation_date' => 'nullable|date|before_or_equal:'.now()->localDate()->toDateString(),
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['id_document_path'] = $request->file('id_document')->store('donor-documents', 'local');
        unset($validated['id_document']);

        $validated['user_id'] = auth()->id();
        $validated['verification_status'] = 'pending';
        $validated['is_available'] = true;

        if ($existing) {
            $oldCard = $existing->id_document_path;
            $existing->update($validated + ['verified_at' => null, 'verified_by' => null, 'rejection_note' => null]);
            $donor = $existing;

            // The rejected card's file is the member's own ID; it is not kept once replaced.
            if ($oldCard && $oldCard !== $existing->id_document_path) {
                Storage::disk('local')->delete($oldCard);
            }
        } else {
            $donor = DonorProfile::create($validated);
        }

        AuditLog::record('Donor Card Submitted', auth()->user()->name.' submitted a donor card for verification.');
        ReviewWaiting::toAdmins('donors', auth()->user()->name.' submitted a donor card ('.$donor->blood_type.').', 'They can already be alerted and give blood while it waits; the card is approved at their first recorded donation if you have not reviewed it by then.');

        return redirect()->route('donors.show', $donor)
            ->with('success', 'Your donor card has been submitted for verification.');
    }
}
