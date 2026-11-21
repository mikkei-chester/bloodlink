<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AvatarImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
        $largest = config('security.avatar.max_upload_px');

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', "dimensions:min_width=100,min_height=100,max_width={$largest},max_height={$largest}"],
        ], [
            'avatar.image' => 'Choose a picture file (JPG, PNG or WebP).',
            'avatar.mimes' => 'Choose a JPG, PNG or WebP picture.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.dimensions' => "Use a picture at least 100 and at most {$largest} pixels wide and tall.",
        ]);

        // Stored as a re-drawn copy, never the uploaded file itself (App\Support\AvatarImage).
        // Drawing a 4096 x 4096 picture takes about 64 MB.
        ini_set('memory_limit', '256M');
        $picture = AvatarImage::redraw($request->file('avatar')->getRealPath(), config('security.avatar.stored_px'));

        if ($picture === null) {
            throw ValidationException::withMessages(['avatar' => 'That picture could not be read. Try another JPG, PNG or WebP file.']);
        }

        $user = $request->user();
        $old = $user->avatar_path;
        $path = 'avatars/'.Str::random(40).'.webp';

        Storage::disk('local')->put($path, $picture);
        $user->update(['avatar_path' => $path]);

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
