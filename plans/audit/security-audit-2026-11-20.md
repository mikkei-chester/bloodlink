# BloodLink security hardening, 2026-11-20

The owner asked to "test the security, and apply backend security like load balancing, rate limiting, API security and all that you could think of". This pass covered request-level protections. It was done by one reviewer reading the source and probing a local server, not by the multi-agent deep audit that is still planned (see `security-audit-2026-11-12.md`).

Branch: `security/hardening-2026-11-20`, from `main` at `af45e1e`. Every change is listed with how to undo it.

## What was tested

| Test | How | Result |
|---|---|---|
| Every route's protection | `php artisan route:list --json`, checked for write routes without a rate limit and routes without sign-in | 29 write routes had no rate limit (now all covered by the global limiter). Laravel's `/storage/{path}` GET and PUT had no middleware (now removed, item 3) |
| Security headers, CSP nonce | `curl` against `php artisan serve` | All present; every inline script carries the page's nonce |
| CSRF | POST /login without a token | 419 |
| Signed-out access | /dashboard, /admin, /avatars/1, /my-requests | 302 to /login |
| Hidden and private files | /.env, /.git/config, path traversal (`/../.env`, `/index.php/../.env`), /storage/logs/laravel.log | 404 |
| Error detail leak | Array parameters on /drives | No stack trace or SQL in the response |
| Request flood | 20 page loads with the limit set to 15 a minute | 429 from the 16th, with `Retry-After` and the security headers |
| Password spraying | 7 sign-ins with different emails from one IP, limit 5 a minute | 302 ×5, then 429 |
| Injection patterns | grep for raw SQL with variables, redirects to user input, unescaped `{!! !!}` output | None reachable: the `{!! !!}` uses print static FAQ strings and whitelisted, escaped appearance values |
| Dependencies | `composer audit`, `npm audit --omit=dev` | One low-severity Laravel advisory (item 7); npm clean |
| Test suite | `php artisan test` on its own database (`bloodlink_security_test`) | 208 tests, 1,886 assertions, all pass (6 new security tests) |

The probes wrote only rate-limit counters and guest sessions to the development database. They used no real account.

## Changes and how to undo them

All of the following are changes to files on the branch; once committed, `git revert <commit>` undoes them together. To turn one part off without reverting, use the switch given.

### 1. Content-Security-Policy (`app/Http/Middleware/SecurityHeaders.php`, `config/security.php`)

HTML pages now carry a policy: scripts run only from this site or from inline `<script>` blocks that carry the request's random nonce (`<script nonce="{{ Vite::cspNonce() }}">`). An injected `<script>` or `onclick=` therefore does not run even if escaping were ever missed. Also `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'self'`. Map tiles and Nominatim (OpenStreetMap) are the only outside addresses allowed. While `npm run dev` runs, the Vite server is allowed too.

To make that work:
- the 46 inline `<script>` tags in `resources/views` got the nonce;
- the 11 inline `onsubmit="return confirm(...)"` / `onclick=` handlers became `data-confirm="..."` attributes, answered by one listener in `resources/js/app.js`, and the drive page's tab buttons are wired in its script. The three pages that had their own confirm listeners (staff, count, dashboard-ui) now leave confirming to `app.js`;
- the error page's `javascript:history.back()` link is now a plain link to the previous page.

A file served through the app (PDF, picture) gets no policy, because Chrome's PDF viewer stops working under `object-src 'none'`.

`SecurityTest::test_no_view_relies_on_inline_handlers_the_policy_would_block` fails if a view adds an inline handler, a `javascript:` link or a `<script>` without the nonce.

**Switch:** `CSP_MODE=report` in `.env` keeps the policy but only logs violations in the browser console; `CSP_MODE=off` removes it.

### 2. Other headers (`SecurityHeaders.php`)

- `Strict-Transport-Security: max-age=31536000` on HTTPS responses (the Tailscale address), so a browser that has visited refuses plain HTTP. **Switch:** `HSTS_MAX_AGE=0`. A browser that already saw it keeps it for its max-age; to clear it there, serve `max-age=0` over HTTPS once.
- `Cache-Control: no-store, private` on signed-in HTML pages, so Back after signing out on a shared computer shows nothing.
- `Cross-Origin-Opener-Policy: same-origin`, `Cross-Origin-Resource-Policy: same-origin`, `X-Permitted-Cross-Domain-Policies: none`; `Permissions-Policy` also denies payment and USB.
- `bootstrap/app.php` puts `SecurityHeaders` ahead of `ThrottleRequests` in Laravel's middleware priority list. Without that, every 429 page went out without these headers.

### 3. Laravel's private-disk file route turned off (`config/filesystems.php`, `'serve' => false`)

With `serve` on, Laravel registers `GET` and `PUT /storage/{path}` with no middleware. It serves any file on the private disk (organization permits, donor ID cards, request documents, avatars), and accepts uploads to it, for anyone holding a signed URL. BloodLink never creates one, so the only effect was that anyone who obtained the `APP_KEY` could read every private document. Files are still served by the authorized routes (`avatars.show` and the document routes). **Undo:** set `'serve' => true`.

### 4. Rate limits (`AppServiceProvider::configureRateLimits`, `bootstrap/app.php`, `routes/auth.php`, `LoginRequest`)

| Limit | Default | Setting |
|---|---|---|
| Every web request, per account (visitors per IP) | 300 a minute | `RATE_LIMIT_PER_MINUTE` |
| Form submissions (POST/PUT/PATCH/DELETE) within that | 60 a minute | `RATE_LIMIT_WRITES_PER_MINUTE` |
| Sign-in attempts per IP, any emails | 20 a minute | `RATE_LIMIT_LOGIN_PER_MINUTE` |
| Failed sign-ins per email, from any IP | 10 per 15 minutes | `RATE_LIMIT_LOGIN_FAILURES_PER_EMAIL`, `..._WINDOW` |

The existing stricter limits (password reset 6 a minute, registration 10, Breeze's 5 failures per email and IP) still apply. The per-email limit means someone who knows a member's email can keep that account locked for 15 minutes at a time by failing on purpose; the member can still reset the password. That was judged better than unlimited guessing from many addresses.

**Undo:** raise the settings, or remove the `ThrottleRequests::class.':global'` line from `bootstrap/app.php`, the `->middleware('throttle:login')` on `POST login`, and the `emailThrottleKey` lines in `LoginRequest`.

### 5. Profile pictures re-drawn (`App\Support\AvatarImage`, `ProfileAvatarController`)

Uploads are no longer stored as sent. The picture is re-drawn with GD to a WebP of at most 512 px, so anything appended to or hidden in the file is dropped, along with camera data, including the GPS location phones record. PHP here has no `exif` extension, so `AvatarImage` reads the JPEG orientation itself and turns phone photos upright. Pictures over 4096 px on a side are refused, to keep memory bounded; existing avatars are untouched. This closes the "appended-data image uploads" item from 11-12 for avatars. Request documents, donor cards and organization permits are still stored as uploaded: they are only shown to staff and admins, and re-drawing a PDF is not possible.

**Undo:** revert `ProfileAvatarController::update` to `->store('avatars', 'local')` and delete `app/Support/AvatarImage.php`.

### 6. nginx for the VPS (`deploy/nginx/bloodlink.conf`)

Per-IP flood limits before PHP (10 requests a second, bursts of 40, then 429; 30 open connections), timeouts that drop slow clients (slowloris), `server_tokens off`, and the app's HSTS hidden so a page does not carry the header twice. **Never run:** no server exists yet. `provision.sh` runs `nginx -t`, which will catch a syntax error. **Undo:** revert the file.

### 7. Laravel 13.36.0 → 13.43.x (`composer.lock`)

Fixes CVE-2026-128083 (low; output injection in the `Concurrency` process driver, which BloodLink does not use). **Undo:** revert the `composer.lock` change and run `composer install`.

## Asked for but not done, and why

- **Load balancing.** It spreads traffic over two or more servers, and BloodLink has one laptop. It becomes useful only once there are several VPSs, and then it needs the private uploads moved to shared storage (S3-compatible), since they live on one server's disk. Sessions, cache and queue are already in the database, so nothing else would change. The real capacity limit today is item 8.
- **API security.** BloodLink has no API: no `routes/api.php`, no tokens, no CORS paths in use. The few JSON endpoints (donor, facility and request search; the registration email check) are ordinary pages behind sign-in, CSRF and rate limits, and return only what the page shows.

## Still open

8. **`composer public` runs PHP's built-in server, one request at a time.** Measured locally: about 2 requests a second while another job ran. A single visitor clicking quickly, or any flood, makes the site slow for everyone, and rate limits do not help because a refused request still waits its turn. `PHP_CLI_SERVER_WORKERS` does not work on Windows. A fix would be serving the laptop through XAMPP's Apache, which handles requests in parallel. The VPS setup (nginx + PHP-FPM) does not have this problem.
9. From 11-12: MySQL listens on all interfaces with Public-profile firewall rules (classmates use it over Radmin VPN).
10. Alpine.js is loaded by `app.js` but no view uses it. If a view starts using it, the policy will block its expressions (they need `unsafe-eval`); use Alpine's CSP build, or remove Alpine.
11. Pages that need a record (a drive's page, a request's page, check-in, trace results) and pages full of data were not opened in a browser. In Chromium (Playwright), with throwaway accounts in `bloodlink_security_test`, 41 pages without parameters were opened across the four portals: 12 public, 10 member, 14 organization, 5 admin. There were no CSP violations, script errors or failed pages. On the same pages, an injected `<script>` and an `onerror=` did not run and were reported as violations, and Cancel on the delete-account confirm stopped the form, asking once. Before the next demo, open a drive, a request and the stock page with data, with DevTools open, and look for "Content-Security-Policy" errors in the console. If one breaks, set `CSP_MODE=report` until it is fixed.
