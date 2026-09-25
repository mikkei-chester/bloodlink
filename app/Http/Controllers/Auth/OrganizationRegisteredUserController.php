<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class OrganizationRegisteredUserController extends Controller
{
    /**
     * Show the organization registration form.
     */
    public function create(): View
    {
        return view('auth.registerOrganization');
    }

    /**
     * Handle an incoming organization registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'type'           => ['required', 'in:hospital,clinic,blood_bank,ngo,other'],
            'license_number' => ['required', 'string', 'max:100'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:'.config('auth.providers.users.model', User::class).',email'],
            'phone'          => ['required', 'string', 'max:30'],
            'address'        => ['required', 'string', 'max:255'],
            'city'           => ['required', 'string', 'max:100'],
            'province'       => ['required', 'string', 'max:100'],
            'password'       => ['required', 'confirmed', Rules\Password::defaults()],
            'terms'          => ['accepted'],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'organization', // adjust to your role column / enum
        ]);

        /*
         * TODO: persist the organization profile fields. Pick ONE of:
         *
         * A) If you have an `organizations` table (recommended):
         *    $user->organization()->create([
         *        'type'           => $validated['type'],
         *        'license_number'   => $validated['license_number'],
         *        'phone'          => $validated['phone'],
         *        'address'        => $validated['address'],
         *        'city'           => $validated['city'],
         *        'province'       => $validated['province'],
         *    ]);
         *
         * B) If these are columns on `users`, merge them into User::create() above
         *    and add them to the $fillable array on the User model.
         */

        event(new Registered($user));

        Auth::login($user);

        // Adjust to wherever organization users should land:
        return redirect()->route('organization.dashboard', absolute: false);
    }
}
