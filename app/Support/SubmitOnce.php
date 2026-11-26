<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Stops a form that changes the stock ledger from acting twice when it is sent twice (the answer
 * never arrived and it is sent again, the browser's resend; app.js stops a double click only for
 * 30 seconds). The form carries a one-time token (`<x-submit-once />`); the first send claims it, and
 * a later send with the same token and the same values is told it was already saved instead of
 * running again. A form without a token is not guarded.
 *
 * Claim only after validation and the other checks, right before the change is made, and release
 * the token if the change fails, so the form can be sent again.
 */
final class SubmitOnce
{
    public const FIELD = 'submit_once';

    private const PENDING = '__pending__';

    private const TTL_SECONDS = 6 * 60 * 60;

    /**
     * Claims the form's token. Returns null when this send may go ahead, or the response for a
     * send that repeats one already made.
     */
    public static function claim(Request $request): ?RedirectResponse
    {
        $key = self::key($request);
        if ($key === null || Cache::add($key, self::PENDING, self::TTL_SECONDS)) {
            return null;
        }

        $first = Cache::get($key);

        return back()->with('success', $first && $first !== self::PENDING
            ? 'Already saved, so nothing was recorded twice. '.$first
            : 'This form was already sent and is being saved. Nothing was recorded twice.');
    }

    /** Remembers how the first send ended, so a repeat can show it. */
    public static function done(Request $request, string $message): void
    {
        if ($key = self::key($request)) {
            Cache::put($key, $message, self::TTL_SECONDS);
        }
    }

    /** Frees the token after a failed send, so the same form can be sent again. */
    public static function release(Request $request): void
    {
        if ($key = self::key($request)) {
            Cache::forget($key);
        }
    }

    /**
     * The token together with what was sent: a form whose answer never arrived can be changed and
     * sent again from the same page, and that is a new entry, not a repeat. (Back loads a fresh
     * page with a new token, because signed-in pages are not stored by the browser.)
     */
    private static function key(Request $request): ?string
    {
        $token = $request->input(self::FIELD);

        if (! is_string($token) || ! Str::isUuid($token)) {
            return null;
        }

        $sent = md5((string) json_encode($request->except(['_token', self::FIELD])));

        return 'submit-once:'.$request->user()?->id.':'.$token.':'.$sent;
    }
}
