<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DonorProfile;
use App\Models\User;
use App\Notifications\ReviewWaiting;
use App\Rules\PhilippinePlace;
use App\Support\PhilippinePlaces;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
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
     * Step 1 of the form asks this before moving on, so a taken email is caught straight away
     * and not three steps later. The full check still runs in store().
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email')));

        return response()->json([
            'available' => $email !== '' && ! User::where('email', $email)->exists(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Tidy what was typed: emails are compared in lower case, and a phone number is
        // stored without its spaces, dashes and brackets.
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/[\s\-().]/', '', (string) $request->input('phone')) ?: null,
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            // A Philippine mobile or landline number: 09171234567, +639171234567, 0821234567.
            'phone' => ['nullable', 'string', 'regex:/^(\+63|0)\d{9,10}$/'],
            'city' => ['required', 'string', 'max:255', new PhilippinePlace],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],

            // Optional donor fields — only required together if a document is attached
            'blood_type' => ['nullable', 'required_with:id_document', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'id_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            // Deliberately does not say why, so the message itself never confirms that an account exists.
            'email.unique' => "This email address can't be used for a new account. If it is yours, log in or reset your password.",
            'phone.regex' => 'Enter a Philippine phone number, like 0917 123 4567 or +63 917 123 4567.',
            'city.required' => 'Tell us your city so blood banks and drives near you can be shown.',
            'terms.accepted' => 'You need to agree to the Terms of Service and Privacy Policy to create an account.',
        ]);

        $wantsDonor = $request->hasFile('id_document');

        $user = DB::transaction(function () use ($request, $wantsDonor) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'city' => PhilippinePlaces::find($request->city),
                'password' => Hash::make($request->password),
                'role' => 'requester',
                'terms_accepted_at' => now(),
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

        AuditLog::record('Account Registered', "{$user->name} created an account".($wantsDonor ? ' and submitted a donor card.' : '.'));

        // A donor card sent with the sign-up form waits for review like one sent later from the donor card page.
        if ($wantsDonor) {
            ReviewWaiting::toAdmins('donors', "{$user->name} submitted a donor card ({$request->blood_type}) when signing up.", 'They can already be alerted and give blood while it waits; the card is approved at their first recorded donation if you have not reviewed it by then.');
        }

        return redirect(route('dashboard', absolute: false))
            ->with('success', $wantsDonor
                ? 'Account created! Your donor card is pending verification.'
                : 'Account created successfully!');
    }
}
