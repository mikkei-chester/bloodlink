<?php

namespace App\Http\Controllers;

use App\Models\DonorProfile;
use Illuminate\Http\Request;

class DonorRegisteredUserController extends Controller
{
    public function create()
    {
        return view('donors.create');
    }

    public function show(DonorProfile $donor)
    {
        abort_unless($donor->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        return view('donors.show', compact('donor'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'last_donation_date' => 'nullable|date',
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validated['id_document_path'] = $request->file('id_document')->store('donor-documents', 'local');
        unset($validated['id_document']);

        $validated['user_id'] = auth()->id();
        $validated['verification_status'] = 'pending';
        $validated['is_available'] = true;

        $donor = DonorProfile::create($validated);

        return redirect()->route('donors.show', $donor)
            ->with('success', 'Your donor card has been submitted for verification.');
    }
}