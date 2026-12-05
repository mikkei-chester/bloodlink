<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\ReviewWaiting;
use App\Rules\PhilippinePlace;
use App\Support\PhilippinePlaces;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class OrganizationRegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.register-organization');
    }

    public function store(Request $request)
    {
        // Tidy what was typed: emails are compared in lower case, and phone numbers are
        // stored without their spaces, dashes and brackets.
        $strip = fn ($value) => preg_replace('/[\s\-().]/', '', (string) $value) ?: null;
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'city' => trim((string) $request->input('city')),
            'account_email' => strtolower(trim((string) $request->input('account_email'))),
            'phone' => $strip($request->input('phone')),
            'facility_contact' => $strip($request->input('facility_contact')),
        ]);

        // A Philippine mobile or landline number: 09171234567, +639171234567, 0821234567.
        $phPhone = 'regex:/^(\+63|0)\d{9,10}$/';

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:hospital,blood_bank,ngo,other',
            'phone' => ['required', 'string', $phPhone],
            'representative' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city' => ['required', 'string', 'max:255', new PhilippinePlace],
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',

            'has_blood_storage' => 'required|in:yes,no',
            'facility_name' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_address' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_type' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_contact' => ['required_if:has_blood_storage,yes', 'nullable', 'string', $phPhone],
            'facility_person' => 'required_if:has_blood_storage,yes|nullable|string|max:255',

            'verification_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',

            'account_name' => 'required|string|max:255',
            'account_email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'terms' => 'accepted',
        ], [
            'account_email.unique' => "This email address can't be used for a new account. If it is yours, log in or reset your password.",
            'phone.regex' => 'Enter a Philippine phone number, like 0917 123 4567 or (082) 123 4567.',
            'facility_contact.regex' => 'Enter a Philippine phone number for the facility, like 0917 123 4567 or (082) 123 4567.',
        ]);

        $validated['city'] = PhilippinePlaces::find($validated['city']);

        // The same organization is not registered twice. A rejected application does not block a new one.
        $alreadyRegistered = Organization::where('org_name', $validated['name'])
            ->where('city', $validated['city'])
            ->where('verification_status', '!=', 'rejected')
            ->exists();

        if ($alreadyRegistered) {
            return back()->withInput()->withErrors([
                'name' => "An organization called {$validated['name']} in {$validated['city']} is already registered or waiting for review. If it is yours, log in on the Organization tab.",
            ]);
        }

        $documentPath = $request->file('verification_document')->store('org-documents', 'local');

        [$user, $organization] = DB::transaction(function () use ($validated, $documentPath) {
            $user = User::create([
                'name' => $validated['account_name'],
                'email' => $validated['account_email'],
                'password' => Hash::make($validated['password']),
                'role' => 'requester',
                'terms_accepted_at' => now(),
            ]);

            $organization = Organization::create([
                'user_id' => $user->id,
                'org_name' => $validated['name'],
                'org_type' => $validated['type'],
                'phone' => $validated['phone'],
                'representative' => $validated['representative'],
                'position' => $validated['position'],
                'description' => $validated['description'] ?? null,
                'has_blood_storage' => $validated['has_blood_storage'] === 'yes',
                'facility_name' => $validated['facility_name'] ?? null,
                'facility_address' => $validated['facility_address'] ?? null,
                'facility_type' => $validated['facility_type'] ?? null,
                'facility_contact' => $validated['facility_contact'] ?? null,
                'facility_person' => $validated['facility_person'] ?? null,
                'document_path' => $documentPath,
                'verification_status' => 'pending',
                'city' => $validated['city'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);

            return [$user, $organization];
        });

        event(new Registered($user));
        Auth::login($user);

        AuditLog::record('Organization Registered', "{$organization->org_name} registered and is awaiting verification.");
        ReviewWaiting::toAdmins('organizations', "{$organization->org_name} applied to join BloodLink.", 'An organization cannot work until it is verified. Read its document and approve or reject it.');

        return redirect()->route('organizations.show', $organization)
            ->with('success', 'Your application was received.');
    }
}
