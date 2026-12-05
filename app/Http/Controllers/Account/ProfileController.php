<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AccountDeletion;
use App\Support\Appearance;
use App\Support\PhilippinePlaces;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $layouts = [
            'admin' => 'layouts.admin',
            'organization' => 'layouts.organization',
            'member' => 'layouts.member',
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
        $details = $request->validated();
        if (array_key_exists('city', $details)) {
            $details['city'] = PhilippinePlaces::find($details['city']);   // the listed name, not what was typed
        }
        $request->user()->fill($details);

        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // A new address has to be confirmed like the first one; the banner offers another link.
        if ($emailChanged) {
            $request->user()->sendEmailVerificationNotification();
        }

        // Return to the page the form was on (the donor profile or the account page).
        return Redirect::to(url()->previous(route('profile.edit')))->with('status', 'profile-updated');
    }

    /**
     * Save the person's display choices (text size, sidebar colour, motion, contrast).
     * They affect only how the portal looks for this account, so they are not written to the audit log.
     */
    public function updateAppearance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'text_size' => ['required', Rule::in(array_keys(Appearance::TEXT_SIZES))],
            'sidebar_theme' => ['required', Rule::in(array_keys(Appearance::SIDEBAR_THEMES))],
            'reduce_motion' => ['boolean'],
            'high_contrast' => ['boolean'],
        ]);

        $request->user()->update([
            'text_size' => $data['text_size'],
            'sidebar_theme' => $data['sidebar_theme'],
            'reduce_motion' => $request->boolean('reduce_motion'),
            'high_contrast' => $request->boolean('high_contrast'),
        ]);

        return Redirect::route('profile.edit')->with('status', 'appearance-updated');
    }

    /**
     * Whether notifications are also sent by email (the dashboard bell always gets them), and, for members,
     * whether they hear about new drives in their city. A form without the drive switch leaves it alone.
     */
    public function updateNotifications(Request $request): RedirectResponse
    {
        $request->validate(['email_notifications' => ['boolean'], 'drive_announcements' => ['sometimes', 'boolean']]);

        $user = $request->user();
        $user->update(['email_notifications' => $request->boolean('email_notifications')]
            + ($user->isMember() && $request->has('drive_announcements') ? ['drive_announcements' => $request->boolean('drive_announcements')] : []));

        return Redirect::route('profile.edit')->with('status', 'notifications-updated');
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

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return Redirect::route('profile.edit')->withErrors(
                ['password' => 'You are the only administrator, so this account cannot be deleted.'],
                'userDeletion'
            );
        }

        if ($organization = $user->organizationThatKeepsThisAccount()) {
            return Redirect::route('profile.edit')->withErrors(
                ['password' => "This account cannot be deleted, because {$organization->org_name} has records that must be kept. Ask an administrator to suspend the organization instead."],
                'userDeletion'
            );
        }

        DB::transaction(function () use ($user) {
            // Written while still signed in, so the entries belong to this account. No name or email:
            // the account is being deleted.
            AccountDeletion::closeOpenRequests($user);
            AuditLog::record('Account Deleted', 'An account was deleted by its owner.');

            // Signed out first: signing out afterwards would save the deleted account back.
            Auth::logout();

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
