<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonorProfile;
use Illuminate\Http\Request;

class DonorCardController extends Controller
{
    public function create()
    {
        return view('member.donor-card.create');
    }

    public function show(DonorProfile $donor)
    {
        abort_unless($donor->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('member.donor-card.show', [
            'donor' => $donor,
            'layout' => auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.member',
        ]);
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
            'last_donation_date' => 'nullable|date|before_or_equal:' . now()->localDate()->toDateString(),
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
                \Illuminate\Support\Facades\Storage::disk('local')->delete($oldCard);
            }
        } else {
            $donor = DonorProfile::create($validated);
        }

        AuditLog::record('Donor Card Submitted', auth()->user()->name . ' submitted a donor card for verification.');

        return redirect()->route('donors.show', $donor)
            ->with('success', 'Your donor card has been submitted for verification.');
    }
}