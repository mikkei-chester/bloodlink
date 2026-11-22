<?php

/*
 * Request-level protections (app/Http/Middleware/SecurityHeaders.php, the `global` and `login`
 * rate limiters in AppServiceProvider, LoginRequest). The changes and how to undo each one are
 * listed in plans/audit/security-audit-2026-11-20.md.
 */

return [

    /*
     * Content-Security-Policy on HTML pages.
     *   enforce: the browser refuses any script that is not a file from this site or an inline
     *            <script nonce="{{ Vite::cspNonce() }}">, so an injected <script> or onclick= does not run.
     *   report:  the same policy as Content-Security-Policy-Report-Only; violations show in the
     *            browser console and nothing is blocked. Use it to find a page that breaks.
     *   off:     no policy.
     */
    'csp' => env('CSP_MODE', 'enforce'),

    // Strict-Transport-Security on HTTPS responses: browsers that saw it refuse plain HTTP for this long.
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),

    'rate_limits' => [
        // Every request through the web routes, per signed-in account (or per IP for visitors).
        'per_minute' => (int) env('RATE_LIMIT_PER_MINUTE', 300),

        // Of those, form submissions and other writes (POST, PUT, PATCH, DELETE).
        'writes_per_minute' => (int) env('RATE_LIMIT_WRITES_PER_MINUTE', 60),

        // Sign-in attempts from one IP, whichever emails they try (password spraying).
        'login_per_minute' => (int) env('RATE_LIMIT_LOGIN_PER_MINUTE', 20),

        // Failed sign-ins for one email from any number of IPs, before it must wait the window out.
        'login_failures_per_email' => (int) env('RATE_LIMIT_LOGIN_FAILURES_PER_EMAIL', 10),
        'login_failures_window_minutes' => (int) env('RATE_LIMIT_LOGIN_FAILURES_WINDOW', 15),
    ],

    // Sign-in history (table login_events) is kept this many days, then cleared as new attempts arrive.
    'login_history_days' => (int) env('LOGIN_HISTORY_DAYS', 180),

    // Profile pictures are re-drawn on upload, which drops anything hidden in the file and its
    // camera data (including GPS location). Larger pictures are refused to keep memory use bounded.
    'avatar' => [
        'max_upload_px' => 4096,
        'stored_px' => 512,
    ],

];
