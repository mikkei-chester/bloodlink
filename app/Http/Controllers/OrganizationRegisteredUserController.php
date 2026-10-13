<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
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
        return view('auth.registerOrganization');
    }

    public function store(Request $request)
    {

    // dd(
    //     ini_get('upload_tmp_dir'),
    //     sys_get_temp_dir(),
    //     $request->hasFile('verification_document'),
    //     $request->file('verification_document')?->getError()
    // );
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:hospital,clinic,blood_bank,ngo,other',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'representative' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',

            'has_blood_storage' => 'required|in:yes,no',
            'facility_name' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_address' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_type' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_contact' => 'required_if:has_blood_storage,yes|nullable|string|max:255',
            'facility_person' => 'required_if:has_blood_storage,yes|nullable|string|max:255',

            'verification_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',

            'account_name' => 'required|string|max:255',
            'account_email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'terms' => 'accepted',
        ]);

        $documentPath = $request->file('verification_document')->store('org-documents', 'local');

        [$user, $organization] = DB::transaction(function () use ($validated, $documentPath) {
            $user = User::create([
                'name' => $validated['account_name'],
                'email' => $validated['account_email'],
                'password' => Hash::make($validated['password']),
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

        return redirect()->route('organizations.show', $organization)
            ->with('success', 'Your organization has been submitted for verification.');
    }
}