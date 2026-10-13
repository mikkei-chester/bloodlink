<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonorProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            // Optional donor fields — only required together if a document is attached
            'blood_type' => ['nullable', 'required_with:id_document', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'id_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $wantsDonor = $request->hasFile('id_document');

        $user = DB::transaction(function () use ($request, $wantsDonor) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'requester',
            ]);

            if ($wantsDonor) {
                $documentPath = $request->file('id_document')->store('donor-documents', 'local');

                DonorProfile::create([
                    'user_id' => $user->id,
                    'blood_type' => $request->blood_type,
                    'id_document_path' => $documentPath,
                    'verification_status' => 'pending',
                    'is_available' => true,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        AuditLog::record('Account Registered', "{$user->name} created an account" . ($wantsDonor ? ' and submitted a donor card.' : '.'));

        return redirect(route('dashboard', absolute: false))
            ->with('success', $wantsDonor
                ? 'Account created! Your donor card is pending verification.'
                : 'Account created successfully!');
    }
}