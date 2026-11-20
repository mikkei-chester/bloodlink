# BloodLink security and bug audit

Date: 2026-10-14. Branch: `feature/avatars-urls-summary`. Scope: the whole application as built on that date (Laravel 13, three portals, 111 routes).

## Verdict

No critical or high-severity flaw was found in the code. The application was not open to SQL injection, script injection, request forgery or reading another account's records. Six medium and low gaps were found and fixed in this pass. What remains is listed under "Not fixed", and the largest real risk is not in the code at all: it is how the application is configured when it is put on a public server.

**The one thing to do before deploying:** set `APP_DEBUG=false`. With it on, any error page shows the source code, the database password and the application key to whoever triggers the error. See "Before deploying".

## How it was tested

- Listed all 87 controller actions and matched each to its permission check; read in full the ones that take a record from the address.
- Searched the code for the usual danger spots: unescaped output, hand-written SQL, forms that accept any field, state changes on GET.
- Attacked the running application: requests without a token, direct addresses of private files, `/.env`.
- Wrote 11 tests that attack it the way an outsider would (`tests/Feature/SecurityTest.php`) and ran them with the existing 78. All 89 pass.
- Ran `composer audit` and `npm audit` for known flaws in third-party packages.

## Findings

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | High if deployed as is | Debug mode is on (`APP_DEBUG=true`) | Not a code fix. See "Before deploying". |
| 2 | Medium | No security headers on any page | Fixed |
| 3 | Medium | Actions that write or search had no rate limit | Fixed |
| 4 | Medium | Deleting an account left its ID documents and picture on disk | Fixed |
| 5 | Medium | The admin area relied on every action remembering its own check | Fixed |
| 6 | Medium | Third-party packages with published flaws (one rated high) | Fixed by updating |
| 7 | Low | Two identical submissions at the same instant produced an error page | Fixed |
| 8 | Low | Stock intake could credit an admin or organization account as the donor; expiry date had no upper limit | Fixed |
| 9 | Low | A donor card accepted a "last donation" date in the future; a replaced card's file was kept | Fixed |
| 10 | Low | The server announced its PHP version | Fixed |
| 11 | Low | Forms could confirm which emails have accounts | Reduced earlier today; see "Not fixed" |

### 1. Debug mode is on

**Why it exists:** `.env` is set for development, which is correct on a laptop.

**Risk:** on a public server, any error page prints the stack trace, the request, and environment values including `DB_PASSWORD` and `APP_KEY`. With the application key an attacker can forge session cookies.

**Fix:** configuration, not code. See "Before deploying". `.env.example` now carries a reminder.

### 2. No security headers

**Why:** Laravel does not add them by default.

**Risk:** another site could load BloodLink inside an invisible frame and trick a signed-in admin into clicking Approve or Delete (clickjacking). Browsers were also free to guess the type of an uploaded file instead of trusting the declared type.

**Fix:** `app/Http/Middleware/SecurityHeaders.php`, applied to every page in `bootstrap/app.php`. Adds `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` and a `Permissions-Policy` that lets only this site ask for location. Confirmed on the running server.

### 3. No rate limit on writes and searches

**Why:** only login was limited.

**Risk:** one signed-in account could post blood requests in a loop and bury a blood bank's queue, upload files continuously, or page through the donor search to collect every member's name and email.

**Fix:** limits per minute in `routes/web.php`: 10 for posting a request, a donor card, a profile picture, an organization registration or a resubmission; 30 for "I can help" and drive sign-up; 60 for the donor search. Registration and the email check were already limited to 10.

### 4. Account deletion left private files behind

**Why:** deleting a user removed the database rows (by cascade) but nothing removed the files they pointed to.

**Risk:** a person who deleted their account still had their ID card, donor card and photo on the server, contrary to what the Privacy Policy says. An organization's licence stayed too.

**Fix:** `User::booted()` in `app/Models/User.php` deletes the profile picture, the donor card file and the organization's verification document when the account is deleted. Proof documents attached to blood requests are kept on purpose, because the requests are kept. A donor card that is replaced after a rejection now also removes the old file.

### 5. Admin area had no gate of its own

**Why:** by design each admin action called `abort_unless(role === 'admin')`. All 16 did.

**Risk:** none today. The next admin action written without that line would be open to every signed-in user.

**Fix:** `app/Http/Middleware/EnsureAdmin.php`, applied to the whole `/admin` group. The per-action checks stay.

### 6. Packages with published flaws

`composer audit` reported four advisories: `league/commonmark` (one high, one medium), `laravel/framework` (low) and `league/flysystem` (low).

**Risk here:** small. The commonmark flaws need the application to render Markdown typed by a user, which BloodLink does not do. The framework flaw is in the debug page (finding 1).

**Fix:** updated the three packages and their dependencies (Laravel 13.26.1 to 13.36.0, commonmark 2.10.0 to 2.10.3). `composer audit` and `npm audit` now report nothing.

### 7. Simultaneous duplicate submissions

**Why:** "I can help", logging a drive donation and registering are checked for duplicates in code and again by a unique key in the database. Two requests arriving together both pass the code check; the database refuses the second.

**Risk:** no bad data, but the second person saw a server error page.

**Fix:** `bootstrap/app.php` turns that database refusal into a message: "That was already recorded. Nothing was saved twice."

### 8 and 9. Input that should not have been accepted

- Stock intake linked a "registered donor" by account number without checking it was a member. Now only a member can be credited (`recordIntake`).
- An intake expiry date could be any future date, such as year 9999. Now at most one year ahead.
- A donor card could state a last donation in the future, which would have produced a nonsense "you can donate again" date. Now refused.

### 10. PHP version header

The `X-Powered-By` header is removed.

## Checked and found sound

| Area | Result |
|---|---|
| SQL injection | No hand-written SQL takes user input; the 9 raw fragments are fixed text. Hostile search text on 8 search fields changed nothing. |
| Script injection (XSS) | A script payload was stored as an organization name, member name, city, drive title, description, hospital and request reason, then 22 pages were loaded across all three portals. It was escaped on every one. The four places that output raw HTML use fixed text only. |
| Request forgery (CSRF) | A form post without a token is refused (419). No address changes data on a GET. |
| Reading other people's records | One organization was refused on all 10 attempts to read or change another organization's requests, documents, drives and donor responses. A member was refused on all 12 admin and organization addresses tried. |
| Forged form fields | Adding `role=admin`, `id`, `password` or `avatar_path` to the profile and registration forms changed nothing. |
| Uploads | Judged by content, not name: a PHP script named `.jpg`, an HTML page named `.png` and an SVG were refused as a picture, a donor card and a request document. Files get random names and live outside the web folder. |
| Private files | Requesting a stored document by its address returns 403; `/.env` returns 404. Nothing secret is tracked in git. |
| Passwords and sessions | Hashed with bcrypt (12 rounds). Login is limited to 5 attempts and answers a wrong email and a wrong password identically. The session is renewed on login and the cookie is HttpOnly and SameSite=Lax. |
| Stock and sign-up under load | Dispatch, intake, discard and drive sign-up lock the rows they change inside a transaction, so two staff acting together cannot release the same unit or overfill a drive. |
| Missing values | Pages that show a requester, donor, verifier or organizer were checked for a deleted account; each has a fallback. |

## Not fixed

These are real but were left, with the reason.

| Item | Why it was left | What it would take |
|---|---|---|
| Email addresses are never verified, and the app sends no email | Needs a mail service. Someone can register with another person's email address. | Configure outgoing mail, then switch on Laravel's email verification. This also closes finding 11 fully and lets approvals be announced. **Done 2026-11-20:** Gmail sending set up for the public site (`.env.public`) and email confirmation switched on (see CLAUDE.md "Email confirmation"); notification emails go only to confirmed addresses. |
| A taken email can still be detected one address at a time at registration | The form must stop somewhere; the wording is neutral and the check is limited to 10 a minute. | Email confirmation, as above. |
| No Content-Security-Policy header | Every page has inline scripts and loads Bootstrap icons, Leaflet, Chart.js and fonts from public networks. A strict policy would break them. | Move page scripts to files and host the libraries locally, then add the header. |
| ~~Some libraries load from public networks without an integrity check~~ | **Fixed 2026-10-17:** every CDN script and stylesheet now carries an `integrity` hash. Google Fonts cannot (its CSS differs by browser). | Hosting the libraries locally would also allow a Content-Security-Policy. |
| An image that is a valid JPEG with extra data appended is accepted as a document | It is stored privately under a random name and never run, and browsers are now told not to guess its type. | Re-encode uploaded images on arrival. |
| ~~Changing a password does not sign out other devices~~ | **Fixed 2026-10-17:** `PasswordController` calls `Auth::logoutOtherDevices()` and `AuthenticateSession` is on the web group. | — |
| Approved organizations can look up any member's name and email | Needed to attach a walk-in donation to the right account. Now limited to 60 searches a minute. | Show a masked email, or search only people signed up for that drive. |
| ~~Agreement to the Terms is checked but not recorded~~ | **Fixed 2026-10-17:** `users.terms_accepted_at` is set at member and organization registration. Older accounts stay null. | — |
| Personal details other than passwords are stored unencrypted | Normal for an application database. | See "If the server is breached". |

## Before deploying

On a laptop the current settings are right. On a public server, set these in `.env`:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
SESSION_SECURE_COOKIE=true
```

Also:

1. Serve the site over HTTPS only. Without it, passwords travel in the clear and the location feature does not work.
2. Give the database its own user and a password. The development setup uses `root` with an empty password.
3. Change the password of every account created during development, the administrator first.
4. Run `php artisan config:cache` and `php artisan route:cache`, and keep `php artisan schedule:work` (or a cron entry) running for the daily jobs.
5. Point the web server at the `public` folder only, so `storage` and `.env` cannot be requested.
6. Back up the database and `storage/app/private` together; the files are meaningless without the rows that point to them.

## If the server is breached

What an attacker who reads the database and disk would get:

- **Passwords:** bcrypt hashes. Not readable, slow to guess; strong passwords stay safe, weak ones do not. The 8-character mixed-case rule added today helps.
- **Personal details:** names, emails, phone numbers, cities and blood types, in plain text.
- **Documents:** ID cards, donor cards, doctors' requests and organization licences, as ordinary files.
- **The application key (`APP_KEY`):** lets them forge sessions until it is changed.

What limits the damage, and what to do:

1. Rotate `APP_KEY` (this signs everyone out) and the database password.
2. Force a password reset for every account.
3. Tell the people affected. Under the Data Privacy Act a breach of sensitive personal information is reportable to the National Privacy Commission within 72 hours.
4. Review `audit_logs`: every state change is recorded there with who did it and when.

Reducing exposure in advance: encrypt the server's disk, keep backups off the server, and consider Laravel's `encrypted` cast for phone numbers. Encrypting the uploaded documents is possible but means decrypting on every view.

## Files changed in this pass

| File | Change |
|---|---|
| `app/Http/Middleware/SecurityHeaders.php` | New. The four headers. |
| `app/Http/Middleware/EnsureAdmin.php` | New. Gate on `/admin`. |
| `bootstrap/app.php` | Registers both; friendly answer for a duplicate refused by the database. |
| `routes/web.php` | `admin` middleware on the admin group; rate limits. |
| `app/Models/User.php` | Removes private files when an account is deleted. |
| `app/Http/Controllers/DonorRegisteredUserController.php` | No future last-donation date; removes a replaced card file. |
| `app/Http/Controllers/Organization/DashboardController.php` | Intake credits members only; expiry at most a year ahead. |
| `composer.lock` | Package updates. |
| `.env.example` | Deployment reminder. |
| `tests/Feature/SecurityTest.php` | New. 11 tests. |
