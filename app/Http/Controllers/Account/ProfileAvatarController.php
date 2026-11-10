<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileAvatarController extends Controller
{
    /**
     * Serve a profile picture. Pictures are private files: the owner can see their own,
     * and administrators and staff of an approved organization can see them where a person is listed.
     * An organization still waiting for approval (or rejected) gets nothing: anyone can register one.
     */
    public function show(User $user)
    {
        $viewer = auth()->user();

        abort_unless(
            $viewer->id === $user->id
            || $viewer->isAdmin()
            || $viewer->organization?->verification_status === 'approved',
            403
        );
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, null, [
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    /**
     * Upload or replace the signed-in user's picture.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100'],
        ], [
            'avatar.image' => 'Choose a picture file (JPG, PNG or WebP).',
            'avatar.mimes' => 'Choose a JPG, PNG or WebP picture.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.dimensions' => 'The picture is too small. Use one at least 100 pixels wide and tall.',
        ]);

        $user = $request->user();
        $old = $user->avatar_path;

        $user->update(['avatar_path' => $request->file('avatar')->store('avatars', 'local')]);

        // A replaced picture is the user's own; it is removed, not kept.
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        AuditLog::record('Profile Picture Updated', "{$user->name} changed their profile picture.");

        return back()->with('status', 'avatar-updated');
    }

    /**
     * Remove the signed-in user's picture.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);

            AuditLog::record('Profile Picture Removed', "{$user->name} removed their profile picture.");
        }

        return back()->with('status', 'avatar-removed');
    }
}
