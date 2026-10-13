<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $layouts = [
            'admin' => 'landingPage.adminSidebar',
            'organization' => 'landingPage.orgSidebar',
            'member' => 'landingPage.sidebar',
        ];

        return view('profile.edit', [
            'user' => $request->user(),
            'layout' => $layouts[$request->user()->accountType()],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // Return to the page the form was on (the donor profile or the account page).
        return Redirect::to(url()->previous(route('profile.edit')))->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isAdmin() && \App\Models\User::where('role', 'admin')->count() <= 1) {
            return Redirect::route('profile.edit')->withErrors(
                ['password' => 'You are the only administrator, so this account cannot be deleted.'],
                'userDeletion'
            );
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
