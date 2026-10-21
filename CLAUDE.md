# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

BloodLink is a capstone blood-donation platform (UN SDG 3) connecting donors, requesters, and verified organizations (hospitals, blood banks). Laravel 13 / PHP 8.3, Blade + Bootstrap 5 (Sass) + Alpine, Vite, MySQL in development (XAMPP). Auth scaffolding comes from Laravel Breeze.

## Commands

```
composer setup                 # install, copy .env, key:generate, migrate, npm install + build
composer dev                   # run the dev stack (php artisan dev)
php artisan serve              # app only, http://127.0.0.1:8000
npm run dev                    # Vite watcher
npm run build                  # production assets
composer test                  # config:clear + php artisan test
php artisan test --filter=ProfileTest                       # one test class
php artisan test tests/Feature/Auth/AuthenticationTest.php  # one file
vendor/bin/pint                # code style
php artisan route:list         # check route names before using one
```

- The project runs on MySQL (database `bloodlink`); `.env.example` is set up for it.
- Tests run against a separate MySQL database, `bloodlink_test` (`phpunit.xml`), which they rebuild from the migrations on every run. `tests/TestCase.php` refuses to start unless the configured database name ends in `_test`. Besides the Breeze tests, `tests/Feature/BloodLinkWorkflowTest.php` covers access control, request posting, dispatch and the unit ledger, drive donations and donor responses; add to it when changing those flows.
- `php artisan bloodlink:make-admin <email>` promotes an existing account to administrator (the only way to create the first one).
- `php artisan db:seed --class=DemoSeeder` adds opt-in demo data (accounts ending `@bloodlink.demo`); never run it on the user's database without asking.
- `php artisan db:seed --class=DemandHistoryDemoSeeder` (after `DemoSeeder`) adds 18 months of past requests marked `[Demo history]` to the demo blood bank so the demand forecast has data. Request rows only, no stock. Same rule: ask first.
- `php artisan bloodlink:expire-units` takes units past their expiry date out of stock; it is scheduled daily in `routes/console.php`.
- `php artisan bloodlink:update-drives` sets a drive to `ongoing` on its date and `completed` from the day after (cancelled drives are left alone), and reminds members signed up for a drive happening tomorrow. Also scheduled daily.
- `php artisan bloodlink:expire-requests` closes open and awaiting-stock requests the day after their need-by date (`expires_at`) and tells the requester. Also scheduled daily.
- `php artisan bloodlink:check-stock` re-checks every stock level and opens or closes stock alerts (types can drift low as daily use rises, with no stock change). Also scheduled daily. All four jobs only run by themselves while `php artisan schedule:work` is running.
- Never run `migrate:fresh` or delete data without asking. Never edit a migration that has already run; add a new one.

## Architecture

### Three portals, one `users` table

`users.role` is only `donor | requester | admin`. An organization is **not** a role: it is a normal user that also has an `organizations` row (`org_type`: hospital, blood_bank, ngo, other). Every account is exactly one of three types (decided 2026-10-14): **admin** (`role = 'admin'`), **organization account** (has an `organizations` row), or **member** (neither). Only a member can hold a donor card or post a blood request. Admin and member have no child table. MySQL cannot enforce this across tables, so the application does: the `member` middleware (`EnsureMemberAccount`) guards the donor and requester routes, the donor login tab rejects other account types, promotion to admin is refused for accounts with a donor card or organization, and `logDonation` rejects non-members as donors. Use `User::isAdmin()`, `isOrganizationAccount()`, `isMember()` and `accountType()`; keep the rule intact when adding routes.

Login is a single form with a `portal` field (`AuthenticatedSessionController::store`) that decides where to redirect and rejects accounts that do not qualify for the chosen portal.

| Portal | Route prefix / name | Layout component | Access control |
|---|---|---|---|
| Donor / requester (members) | top-level paths such as `/drives`, `/open-requests`, `/my-requests`; names keep the `ui.` prefix (plus `/dashboard`, `requests.*`, `/become-donor`) | `<x-landingPage.sidebar>` | `auth` + `member` |
| Organization | `/organization/*`, `organization.` | `<x-landingPage.orgSidebar>` | `auth` + `org.approved` (`EnsureOrganizationApproved`, aliased in `bootstrap/app.php`) |
| Admin | `/admin/*`, `admin.` | `<x-landingPage.adminSidebar>` | `auth` + `admin` (`EnsureAdmin`); each controller action also calls `abort_unless(auth()->user()->role === 'admin', 403)` |

There are no policies. The `admin` middleware guards the whole `/admin` group, and new admin actions still add the `abort_unless` role check themselves, and organization actions that take a route-bound model must check ownership (`abort_unless($model->organization_id === $org->id, 403)`).

Public pages use `<x-landingPage.navigationAndFooter>`; auth pages use the Breeze `<x-guest-layout>`. Each sidebar layout loads Vite assets and exposes `@stack('scripts')`. `OrgSidebarComposer` (registered in `AppServiceProvider`) injects pending-request and low-stock badge counts into the org sidebar.

### Organization module

Nearly all organization behaviour lives in one large controller, `app/Http/Controllers/Organization/DashboardController.php`: dashboard, blood requests, stock, donation drives, drive reports, donor search, audit log, and settings. Splitting it is a known open item, not something to do in passing.

- **Verification**: organizations and donor profiles each have `verification_status` (`pending | approved | rejected`), approved by an admin. An unapproved organization is redirected to `organizations.show` (its application page) on login and from any `organization.*` page; non-GET requests get a 403. An admin rejects with an optional `rejection_note`, which the applicant sees there and can answer by resubmitting a new document (`organizations.resubmit`), returning the application to `pending`.
- **Blood request flow**: status is `open → awaiting_stock → fulfilled | expired`. An organization must confirm priority (`confirmPriority`) before `dispatchRequest` will run. Dispatch consumes unexpired `blood_units` oldest-expiry first, or sets `awaiting_stock` if there are not enough. Each transition notifies the requester through database notifications (`BloodRequestStatusUpdated`), shown by the dashboard bell.
- **Donors**: a donor is a member with a `donor_profiles` row, whatever their `role` value (`requester` or `donor`). `logDonation` on a drive, when `attended` is true, adds stock and upserts the donor's profile to `approved`, so first-time donors have no profile until then. For this reason donor search covers every member account (admin and organization accounts excluded) and is not limited to verified donors or to people who already have a profile. Do not "fix" that.
- **Stock is a unit ledger** (decided 2026-10-13): one unit is one bag of whole blood (decided 2026-10-16; components such as red cells, plasma and platelets are not tracked and are a stated limitation). Each bag is a `blood_units` row with its own `unit_number` (`BL-{organization}-{year}-{sequence}`, assigned by `BloodUnit::nextNumber` in the model's `creating` hook, so never set one by hand) and `volume_ml` (450 by default, range in `config/blood.php`), plus a source, expiry date and status, and every change writes a `stock_movements` row. `blood_stock` (one row per organization and blood type) is a running total kept in step with the available units. Intake, drive donations, request dispatch, stock-page dispatch and discards all write units, counter and movement together inside one transaction; any new stock code must do the same. A unit records where it came from (`drive_donation_id` or `donation_id`) and the request it was issued to (`dispatched_request_id`); a movement links to its request or drive.
- **Demand forecast** (`App\Support\DemandForecast`, panel `organization.partials.demand-forecast`, on the org and admin dashboards): bags requested per month / quarter / year by the date the request was posted, split by status; the forecast is the average of the last three complete periods, or "not enough data" with fewer. Each period view also shows the forecast's average error on past periods next to "same as the period before" (once three can be tested), and the stock page shows next month's expected requests per type against bags on hand (`DemandForecast::outlook`) and the day each type would run out at the recent dispatch rate (`StockStatus` `runs_out`). All of these are advisory and never rank, delay or refuse a request; `test_forecasts_outlooks_and_stock_alerts_never_change_the_order_of_requests` guards that. Whenever demo requests are in view (`DemandForecast::demoRequests`), the panel says the numbers are not real demand. Request statuses keep the four chart colours used everywhere. Plans for this area are tracked in `ROADMAP.md`.
- **Stock alerts** (`App\Support\StockAlerts`, table `stock_alerts`, notification `LowStockAlert`): every change to a `blood_stock` counter queues `App\Jobs\CheckStockLevel` after commit (`BloodStock::booted()`). A type that becomes low, critical or out of stock by `StockStatus` opens one alert and tells the organization's staff; they are told again only if it gets worse, and the alert closes when the type is back to normal. Administrators are also told for the statuses in `blood.stock_alerts.notify_admins` (out of stock). Donors are never told automatically; staff choose to "Call donors". Open alerts show on the org stock page and the admin dashboard, because neither portal has a notification bell. A cache lock serializes checks per type. Redis carries only this pipeline, and is optional: `STOCK_ALERTS_QUEUE=failover` (config `queue.connections.failover`: Redis, then database) and `STOCK_ALERTS_LOCK_STORES=redis,database`; empty means the default database queue and cache. `StockAlerts::withLock` does its own fallback because Laravel's failover cache returns a Redis lock without contacting Redis. Do not move sessions, rate limits or the app cache onto the failover store: with Redis down every cache call waits for the connect timeout (measured about 0.3 s on Windows). Setup steps are in the README.
- **Blood rules live in `config/blood.php`**: donation interval, default shelf life, the expiring-soon and wastage windows, and the stock-status cutoffs. `App\Support\StockStatus` turns units on hand into out of stock / critical / low / normal / oversupply from days of supply (units ÷ units dispatched a day over the last 30 days), falling back to unit floors when there is no dispatch history. The cutoffs are unconfirmed working values; do not hardcode a threshold in a view.
- **Telling donors** (`App\Support\DonorAlerts`, notification `DonorsNeeded`): a request posted to a blood bank without enough of the type, or later held for stock, alerts matching donors once (`blood_requests.donors_alerted_at`): members with a donor card that is not rejected, `is_available`, past the donation interval, whose type can give to the patient (`BloodCompatibility::donorsFor`) and whose `users.city` matches the blood bank's city. The stock page's "Call donors" does the same for one exact type that is out, critical or low, once per type per `donor_alerts.call_cooldown_hours` (`donor_calls`, `Organization\DonorCallController`). Never name the requester in an alert.
- **Other facilities**: `App\Support\NearbyFacilities` lists verified facilities with the type in stock, nearest to the request's blood bank, for requests awaiting stock (My Requests modal and the org request page). `NearbyFacilities::nearest(..., onlyWithoutAlert: true)` also lists, under each open stock alert on the admin dashboard, the nearest facilities with that type to spare (no open alert of their own). Administrators only suggest; they never move another organization's stock.
- **Email**: every notification uses the `AlsoSentByEmail` trait and implements `ShouldQueue`: the bell entry is written synchronously (`viaConnections`), the email goes through the queue (`composer dev` runs a worker; `MAIL_MAILER=log` in development). `users.email_notifications` turns email off. New notifications must use the trait.
- **One bag per donation**: a drive donation and a request donation are always `config('blood.bags_per_donation')` (1) bag; the forms no longer ask. Bulk stock goes through Record intake.
- **Donor contact details**: organizations never see a member's email or phone. Donor search matches a name, or an exact email the member gives staff, and returns name, city and donor card only; the check-in page and donor responses show the city instead. BloodLink sends every message to donors. Keep `/privacy` in step.
- **Drive check-in**: each member has a random `users.checkin_code` (`User::checkinCode()`, made on first use) shown as a QR code (`partials.checkin-qr`, qrcode-generator from cdnjs) on their donor card and on drives they signed up for. It links to `organization.checkin` (`Organization\CheckInController`), which only organization staff can open; it logs the bag through the normal `organization.drives.log` route.
- **Exports**: CSV downloads through `App\Support\Csv` (BOM for Excel, formula-injection guard) in `Organization\ExportController` (requests, stock movements, a drive's donations) and `Admin\ExportController` (organizations, requests without requester names). Each export writes an audit entry.
- **Donor responses**: donors with a profile offer to help on `/requests` (`BloodRequestController::respond`), which lists the need but never the requester. The organization confirms or declines each response and records the donation in `Organization/RequestResponseController`; a recorded donation goes into the unit ledger and the request is still dispatched the normal way.
- **Drive sign-ups**: any member can sign up for a drive on its details page (`DriveSignupController`, table `drive_signups`), with or without a donor card, until the drive starts; `donation_drives.max_signups` is an optional limit. The table stores only `signed_up` or `cancelled`. Attended and no-show are derived from `drive_donations` in `driveShow`, never stored. Cancelling a drive notifies its sign-ups, and a drive with sign-ups cannot be deleted.
- **Organization pages** share one look: include `organization.partials.ui` (the `.ob-*` styles and the flash messages) and lead with the organization's name, not the signed-in person's. New drives are posted from their own page (`organization.drives.create`); the stock page shows only the latest movements and the full history is `organization.stock.movements`.
- **Member pages** use the same look through `ui.partials.ui`. A pop-up that must be filled in before it opens is shown by clicking a hidden `data-bs-toggle="modal"` button, because `bootstrap` is not a global here. The donation gap is three months (`blood.donation_interval_months`, used by `UserDonationHistory::nextEligible`).
- **Distance** on Request Blood is the Haversine formula computed in the browser from `navigator.geolocation` (`haversineKm` in `ui/request-donation.blade.php`); the member's coordinates never reach the server. Next to each distance it shows an estimated drive time (straight-line km × `travel_estimate.road_factor` ÷ `speed_kmh` in `config/blood.php`), also computed in the browser; a real routing service was rejected because it would send the member's location to a third party.
- **Passwords** everywhere use `Password::defaults()`, set in `AppServiceProvider` to 8+ characters with mixed case and a number; tests must use a password that passes (e.g. `Password123`). Member registration requires a city, takes an optional Philippine phone number and needs the terms box ticked. `/terms` and `/privacy` are static pages that describe what the code does: update them when what is collected or shown changes.
- **Appearance** (Account Settings): each account picks a text size, a sidebar colour (dark crimson default, crimson, charcoal), reduce motion and high contrast (`users` columns; options in `App\Support\Appearance`). The three signed-in layouts write them onto `<html>` as `data-*` attributes and `app.scss` responds, so page CSS must use the `--bl-text`, `--bl-text-2`, `--bl-muted`, `--bl-faint`, `--bl-border` and `--bl-border-strong` tokens rather than typing those greys, or high contrast will not reach it. Public pages (`landingPage/*`) do not load `app.scss` and keep literal colours.
- **Profile pictures** are optional (`users.avatar_path`), stored on the private disk and served by `avatars.show` to the owner, organization accounts and admins only. Show a person with `<x-avatar :user="$user" class="..." />`, which falls back to their initial.
- **Addresses** were shortened on 2026-10-14; the old ones are permanent redirects at the bottom of `routes/web.php`. Route names did not change, so always link with `route()`.
- **Security**: every page gets the headers in `SecurityHeaders`; actions that write or search are rate limited in `routes/web.php` (add a `throttle` to new ones); deleting a `User` removes its private files in `User::booted()`. The audit and the pre-deployment checklist are in `plans/audit/security-audit-2026-10-14.md`; `tests/Feature/SecurityTest.php` holds the attack tests. Test a disguised upload with a real temp file, because `UploadedFile::fake()` judges a file by its name.
- **Admin pages** use the same look through `admin.partials.ui`. Pagination is Bootstrap markup app-wide (`Paginator::useBootstrapFive()` in `AppServiceProvider`); the default Tailwind view renders broken here.
- **Audit log**: `AuditLog::record($action, $description)` writes to `audit_logs` with `admin_id = auth()->id()`. Despite the column name it is used for organization actions too; the org audit page filters by that column.

### Other notes

- `ml/` is an optional Python forecasting experiment (research only; the app never reads it). `php artisan bloodlink:export-demand` writes monthly totals per blood type for it, with no personal data. Its synthetic data is labelled as not real demand, and `ml/RESULTS.md` found the model no better than the 3-month average, so it is not wired into the app.
- `TODO.md` and `TODOaudit.md` track what is built, what is deliberately out of scope, and what is unverified. Read `TODOaudit.md` before changing organization features.
- `plans/EERD-current.md` is the EERD for the schema as built (entities, relationships, delete rules, the two-level User specialization). Update it when a migration changes a table. The other ERD/EERD files in `plans/` are superseded drafts; the migrations are the source of truth.
- The logo is the `<x-brand-mark size="32" />` component; it takes the surrounding text colour. Do not paste the SVG into a view. The tab icon is `public/favicon.svg`.
- Brand colours are Sass variable overrides in `resources/css/app.scss`, set before Bootstrap is imported; `$primary` (`#7A231D`) is the brand crimson. The same file defines the colour tokens every portal uses (`--bl-crimson`, `--bl-crimson-hover`, `--bl-crimson-accent`, `--bl-crimson-tint`, `--bl-page`, and the `--sb-*` sidebar set: the landing navbar crimson `#A6322F` with white text, active item a cream pill, white attention badges). Use the tokens in new CSS instead of typing hex values; keep text pairs at 4.5:1 or better. Chart.js colours cannot read CSS variables, so charts keep literal hex (the four request-status colours).

## Conventions (from `.zoorules`)

### Laravel

- Models declare fillable fields with the `#[Fillable([...])]` attribute directly above the class line. Never use `protected $fillable`.
- Route names inherit group prefixes (`ui.`, `admin.`, `organization.`). Confirm with `php artisan route:list` before referencing one.
- A page that needs data uses a controller. `Route::view` and closures are for fully static pages only. No hardcoded placeholder arrays in Blade.
- Page JavaScript goes in `@push('scripts')`, never inline in the page body.
- State-changing actions call `AuditLog::record()`.
- Uploaded documents live on the private `local` disk and are served through an authorized controller route, not `Storage::url()`.
- Dates are stored in UTC. Call `->toDisplay()` (a Carbon macro, `config('app.display_timezone')`, default `Asia/Manila`) before formatting a stored timestamp for display. For anything that means "today" (expiry checks, upcoming drives, default dates), use `now()->localDate()`, not `now()->toDateString()` or `now()->startOfDay()`.
- Carbon 3: `diffInDays()` returns a float. Cast with `(int) floor()` before displaying.
- Validation `in:` lists must match the migration enums. Read the existing migrations before adding a column or table.

### Data modelling and ERD work

- Derive entities, subtypes, and enum values from what the migrations actually contain. Never invent tables, columns, or enum values. Label anything not in the code as a proposal.
- Target 3NF. State the `cascadeOnDelete` or `nullOnDelete` choice for every foreign key.
- Do not model "organization" or "facility" as a user role, and draw the User hierarchy as overlapping (see above).
