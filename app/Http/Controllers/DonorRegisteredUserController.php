<?php

namespace App\Http\Controllers;

use App\Models\DonorProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class DonorRegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.registerDonor');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'blood_type' => 'required|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'last_donation_date' => 'nullable|date',
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',

            'terms' => 'accepted',
        ]);

        $documentPath = $request->file('id_document')->store('donor-documents', 'local');

        [$user, $donor] = DB::transaction(function () use ($validated, $documentPath) {
            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'donor',
            ]);

            $donor = DonorProfile::create([
                'user_id'             => $user->id,
                'blood_type'          => $validated['blood_type'],
                'last_donation_date'  => $validated['last_donation_date'] ?? null,
                'id_document_path'    => $documentPath,
                'verification_status' => 'pending',
                'is_available'        => true,
            ]);

            return [$user, $donor];
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', 'Your donor card has been submitted for verification.');
    }
}