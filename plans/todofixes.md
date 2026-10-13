# TODO: Fixes needed (codebase scan)

Scan date: 2026-10-13. Scope: routes, controllers, middleware, notifications, models, migrations, seeders, tests, Blade views and assets.

How to read this:

- Findings come from reading the code. Nothing was run (no tests, no `route:list`, no browser), so each "500" below is what the code will do, not an observed crash.
- Sections A and B were re-checked line by line against the code. Sections C and D come from the scan and were not all re-checked individually; confirm the line before fixing.
- Items that `TODOaudit.md` records as deliberate or out of scope are left out. They are listed at the end.
- Conventions referred to as "convention" are the ones in `CLAUDE.md` / `.zoorules`.
- `OrgDC` means `app/Http/Controllers/Organization/DashboardController.php`.

Order of work: A first (features that error on normal use), then B. Read section E before starting B, because several B items depend on a decision there.

---

## A. Broken right now (errors on normal use)

- [x] **A1. Posting a blood request ends in a 500.** `app/Http/Controllers/BloodRequestController.php:75` redirects to `route('ui.   my-requests')` (three spaces in the name). The request and its document are already saved, so each retry creates a duplicate. Fix: `ui.my-requests`.
  - Done 2026-10-13: redirect now uses `ui.my-requests`. File: `app/Http/Controllers/BloodRequestController.php`. Checked: the name resolves to `/ui/my-requests`; submit in the browser still to be confirmed.
- [x] **A2. Donor search always fails.** `OrgDC:712` calls `$this->org()`, which is not defined anywhere. Every `GET /organization/donors/search` is a 500, so the donor picker on the drive page and the stock intake form never returns results, and staff cannot link a registered donor to a donation.
  - Done 2026-10-13: removed the undefined `$this->org()` call. File: `OrgDC`. Checked: a read-only call returned HTTP 200 with results. Who the search returns is still open (B6 / E2).
- [x] **A3. Deleting a drive donation always fails.** The route is `/donation-drive/{drive}/donations/{donation}` (`routes/web.php:197`) but the method is `deleteDonation(DriveDonation $donation)` (`OrgDC:662`). Laravel passes `{drive}` first, so the method receives a string where it expects a `DriveDonation`. Fix: add `DonationDrive $drive` as the first parameter (and check the donation belongs to that drive).
  - Rechecked 2026-10-13 in a rolled-back transaction: delete removes the row, and a donation from another drive returns 404.
  - Done 2026-10-13: signature is now `deleteDonation(DonationDrive $drive, DriveDonation $donation)`, with a 404 if the donation is not from that drive. File: `OrgDC`. Checked: method parameters match the route's `drive, donation`; the delete click still to be confirmed in the browser.
- [x] **A4. `Route::resource('requests', ...)` registers four actions that do not exist.** `routes/web.php:58`. `BloodRequestController` has only `index`, `create`, `store`, `myRequests`. `show`, `edit`, `update`, `destroy` are 500s, and `resources/views/requests/index.blade.php:41` links to `requests.show`. Fix: add `->only([...])` and either build `show` or remove the link.
  - Done 2026-10-13: resource limited to `index`, `create`, `store`; the "View details" link removed. Files: `routes/web.php`, `resources/views/requests/index.blade.php`. Checked with `route:list`.
- [x] **A5. `/organizations/create` has no view.** `app/Http/Controllers/OrganizationController.php:17` returns `organizations.create`; only `organizations/show.blade.php` exists. `store` (`:23-44`) is still reachable by POST and does not check whether the user already has an organization. Fix: remove `create`/`store` from the route (registration goes through `auth/registerOrganization`) or build the view and add the guard.
  - Done 2026-10-13: `organizations` resource limited to `show`, so `/organizations/create` and `POST /organizations` no longer exist. File: `routes/web.php`. Checked with `route:list`. The controller methods are left in place (see Found while working).
- [x] **A6. `/ui/requestForm` always errors.** `routes/web.php:81` is a `Route::view` onto `ui.donationDriveDetails`, which needs `$drive`. Nothing links to it. Fix: delete the route.
  - Done 2026-10-13: route deleted. File: `routes/web.php`. Checked with `route:list`.
- [x] **A7. Registering an organization as "Clinic" is a 500.** The form offers it (`resources/views/auth/registerOrganization.blade.php:180`) and validation accepts it (`app/Http/Controllers/OrganizationRegisteredUserController.php:33`), but the `organizations.org_type` enum is only `hospital, blood_bank, ngo, other`. The document is stored (`:59`) before the insert fails, so it is left orphaned. Fix: remove `clinic` from both, or add it to the enum with a new migration.
  - Done 2026-10-13 (owner chose to remove it): "Clinic" is gone from the form and the validation rule. Files: `resources/views/auth/registerOrganization.blade.php`, `app/Http/Controllers/OrganizationRegisteredUserController.php`. Checked: the option is not rendered and `clinic` fails validation.
- [x] **A8. Registering with an ID document but no blood type is a 500.** `app/Http/Controllers/Auth/RegisteredUserController.php:36` makes `blood_type` nullable, `:40` creates a donor profile whenever a file is attached, and `donor_profiles.blood_type` is NOT NULL. Fix: `required_with:id_document`.
  - Done 2026-10-13: `blood_type` is now `required_with:id_document`. File: `app/Http/Controllers/Auth/RegisteredUserController.php`. Checked: submitting a document with no blood type returns a validation error and creates no user.
- [x] **A9. `/confirm-password` errors.** `resources/views/auth/confirm-password.blade.php` is a copy of `reset-password.blade.php` and reads `$request->route('token')` (`:44`) and `$request->email` (`:51`); the controller passes no `$request`.
  - Done 2026-10-13: the file now holds the confirm-password form (it was sitting in `verify-email.blade.php`). File: `resources/views/auth/confirm-password.blade.php`. Checked: renders with one form posting to `/confirm-password`.
- [x] **A10. `/verify-email` shows the wrong page.** `resources/views/auth/verify-email.blade.php:40` contains a form posting to `password.confirm`, not the verification notice with a resend button. Only reachable by URL today because email verification is off (see D7).
  - Done 2026-10-13: replaced with the verification notice (resend and log out), following the Breeze stub and the existing auth styling. File: `resources/views/auth/verify-email.blade.php`. Checked: renders with forms posting to `verification.send` and `logout`.
- [x] **A11. The profile page (`/ui/profile`) cannot be edited.** Three separate faults in `resources/views/ui/profile.blade.php`:
  - Done 2026-10-13: the Edit button works (the script no longer looks up a missing id), the form sends PATCH, phone and city are saved, and saving returns to `/ui/profile` with a "Profile updated" message. Blood type is not editable there; it comes from the donor card. Files: `resources/views/ui/profile.blade.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `app/Http/Controllers/ProfileController.php`. Checked in a rolled-back transaction: phone and city saved, redirect to `/ui/profile`. The Edit button itself needs a click in the browser.
  - `:293` looks up `fddpEditBtn`, which does not exist (only `fddpEditBtn2`, `:156`). The script throws before binding the real button, so Edit does nothing.
  - `:231` sends `@method('PUT')`; the route is PATCH (`routes/web.php:50`), so saving is a 405.
  - The form's phone, city and blood type are not in `app/Http/Requests/ProfileUpdateRequest.php` (name and email only), and the controller redirects to the Breeze `profile.edit` page.
- [ ] **A12. Tests and fresh setup cannot migrate on SQLite.** `database/migrations/2026_09_18_065719_modify_blood_requests_table.php:27,45` uses raw MySQL `ALTER TABLE ... MODIFY ... ENUM`. Tests run on in-memory SQLite (`phpunit.xml`), so all 23 database tests fail at migration. `composer setup` also fails on a fresh clone because `.env.example` defaults to SQLite. The file is also missing `use Illuminate\Support\Facades\DB;`. This migration has already run, so the fix is a driver check or a new migration, not an edit that changes its effect on MySQL. See also B15.

---

## B. Security and data integrity

- [x] **B1. Admins cannot open the documents they are approving.** `resources/views/admin/organizations/index.blade.php:107` and `resources/views/admin/donors/index.blade.php:126` use `Storage::url()` on files stored on the private `local` disk. No admin route serves them. Fix: add an admin-only controller route like the existing `organization.requests.document` (convention).
  - Done 2026-10-13: added admin-only routes `admin.organizations.document` and `admin.donors.document` that serve the file from the private disk; both links now use them. Files: `routes/web.php`, `app/Http/Controllers/OrganizationController.php`, `app/Http/Controllers/Admin/DonorController.php`, the two admin index views. Checked: admin gets HTTP 200 `application/pdf` for both; a non-admin gets 403.
- [x] **B2. Donor profiles are public.** `routes/web.php:150-152` is an unauthenticated closure. Anyone can step through `/donors/1`, `/donors/2`, ... and read name, blood type, verification status and rejection note. Fix: move behind `auth`, into a controller, and restrict to the owner or an admin.
  - Done 2026-10-13: `/donors/{donor}` is now behind `auth`, served by `DonorRegisteredUserController::show`, and limited to the owner or an admin. Files: `routes/web.php`, `app/Http/Controllers/DonorRegisteredUserController.php`. Checked: guest is redirected to `/login`, another user gets 403, owner and admin get 200.
- [x] **B3. Any logged-in user can view any organization's status page.** `OrganizationController::show` (`:49-52`) has no ownership check; it shows representative, position and phone.
  - Done 2026-10-13: `OrganizationController::show` allows only the organization's own user or an admin. File: `app/Http/Controllers/OrganizationController.php`. Checked: another user gets 403, owner and admin get 200.
- [x] **B4. Stored XSS through organization and drive names.** Values are interpolated raw into Leaflet popup HTML: `resources/views/ui/request-donation.blade.php:408-410` (`${f.name}`, `${f.address}`, `${f.city}`), `resources/views/ui/dashboard.blade.php:395` (`${drive.name}`), and `resources/views/ui/donationDriveDetails.blade.php:242,247` (`addslashes()` inside a template literal). An organization account can run script in donors' browsers. Fix: escape before inserting, or build the popup with `textContent`.
  - Done 2026-10-13: popup text is escaped with a small `esc()` helper in the three views; the drive title is emitted with `@json`, not `addslashes()`. Files: `ui/request-donation.blade.php`, `ui/dashboard.blade.php`, `ui/donationDriveDetails.blade.php`. Checked: a drive title containing a backtick, `${...}` and an `<img onerror>` tag (held in memory, not saved) is emitted as an escaped JSON string and passed through `esc()`; needs a look at the maps in the browser.
- [x] **B5. `dispatchRequest` is not safe under concurrent use and ignores expiry.** `OrgDC:245-286` reads stock, checks it, and decrements with no transaction or lock, so two dispatches can both pass the check. Only `fulfilled` is rejected (`:254`); an `expired` request with confirmed priority can still be dispatched or flipped back to `awaiting_stock`. `expires_at` is never checked.
  - Done 2026-10-13: `dispatchRequest` runs in a transaction that locks the request row and then the stock row, and refuses a request whose status is `expired`. File: `OrgDC`. Checked in a rolled-back transaction: short stock sets `awaiting_stock`; dispatch deducts once; a second dispatch and an expired request are both refused with stock unchanged. Not added: a check on the `expires_at` date itself, so an overdue request that has not been marked expired can still be dispatched. That is a policy choice for the owner.
- [x] **B6. The donor role is never set correctly.** Depends on E2.
  - Done 2026-10-13 after decision E2: donor search no longer filters on `role`. It searches every personal account (organization accounts are excluded) and lists users who already have a donor profile first; first-time donors without a profile stay findable, because logging their donation is what creates it. Organization accounts are now created with `role = requester`. Files: `OrgDC`, `app/Http/Controllers/OrganizationRegisteredUserController.php`, `app/Models/User.php` (comment). Checked: a search for `gmail` returns 7 people, profiled donors first, and no organization account.
  - Self-registration always sets `role => 'requester'`, even with a donor card (`RegisteredUserController.php:47`).
  - `/become-donor` and `logDonation` create or approve a donor profile without touching the role.
  - Organization accounts are created with no role (`OrganizationRegisteredUserController.php:62-66`) and get the default `donor`.
  - Donor search filters `role = 'donor'` (`OrgDC:719`). Once A2 is fixed it will return organization accounts and miss real donors.
- [x] **B7. Missing unique constraints.** Check for existing duplicates before adding them.
  - Verified 2026-10-13 after the owner ran the migration: unique indexes exist on `donor_profiles.user_id`, `organizations.user_id`, `drive_donations (drive_id, donor_id)` and `responses (blood_request_id, donor_id)`; the database refuses a second donor profile for one user.
  - Written 2026-10-13, NOT yet applied: migration `2026_10_13_000001_add_unique_constraints_for_profiles_and_drive_donations.php` adds the three unique constraints. The dev database was checked first and has no duplicates (0 users with two donor profiles, 0 with two organizations, 0 repeated drive/donor pairs). Also done: `/become-donor` now redirects a user who already has a profile to their card, checked (profiles 5/5 before and after). Leave unchecked until the owner runs the migration.
  - `donor_profiles.user_id`: `DonorRegisteredUserController::store` (`:15-34`) inserts every time, so repeating `/become-donor` creates a second profile and `hasOne` picks one arbitrarily.
  - `organizations.user_id`: every organization action relies on `auth()->user()->organization` being one row.
  - `drive_donations (drive_id, donor_id)`: only the validation rule at `OrgDC:623` protects it; a double submit double-counts stock.
- [x] **B8. Deleting a user erases other people's history.** Depends on E3. `audit_logs.admin_id`, `blood_requests.requester_id`, `blood_requests.organization_id` and `donations.donor_id` all cascade. Deleting an organization's user deletes every requester's request to that organization along with its stock, drives and donations; deleting any user erases their audit trail. Other tables (`drive_donations.donor_id`, `blood_units.donor_id`) use `nullOnDelete`, so the choices are inconsistent.
  - Verified 2026-10-13 after the owner ran the migration: the four foreign keys are `SET NULL`. Deleting a test user (rolled back) kept their blood request and audit entry with the user reference null.
  - Written 2026-10-13 after decision E3, NOT yet applied: migration `2026_10_13_000005_keep_history_when_users_are_deleted.php` makes `audit_logs.admin_id`, `blood_requests.requester_id`, `blood_requests.organization_id` and `donations.donor_id` nullable with `nullOnDelete`, so deleting a user or an organization keeps those rows. The request pages and the four requester notifications now cope with a missing requester (checked by rendering with the requester set to null in memory: "Deleted account"). Leave unchecked until the owner runs the migration. Still cascading by design: a deleted user's own donor profile and organization, and that organization's stock, units, movements and drives.
- [ ] **B9. There is no way to create the first admin.** The seeder creates one `donor` user, there is no console command, and the only code that sets `admin` (`Admin/UserController::changeRole`) requires an existing admin. Fix: seed an admin or add a command, and document it in the README.
- [x] **B10. `logDonation` can leave stock and records out of step.** `OrgDC:612-659` writes the donation, the stock increment and the donor profile as three separate statements with no transaction. `units_donated` has no maximum (`:619`), and donations can be logged against a `cancelled` drive.
  - Done 2026-10-13: `logDonation` now runs in one transaction, caps `units_donated` at 100, and refuses a cancelled drive. File: `OrgDC`. Checked in a rolled-back transaction: 101 units is rejected, a cancelled drive returns an error, a normal log moves stock 3 -> 5.
- [x] **B11. `deleteDonation` reports a stock adjustment it may not have made.** `OrgDC:669-687`: if stock is lower than the donation (already dispatched), nothing is decremented but the message still says "stock adjusted". No transaction, and the donor profile it approved is not reverted. Unreachable until A3 is fixed.
  - Done 2026-10-13: `deleteDonation` runs in a transaction with a row lock and reports what actually happened (adjusted, not reduced, or no-show). The donor profile is still not reverted (see E7). File: `OrgDC`. Checked in a rolled-back transaction: stock 5 -> 3 with "stock adjusted"; with 1 unit left the message says stock was not reduced.
- [x] **B12. Stock intake can attribute units to any user.** `OrgDC:370-375`: any `reference_id` that happens to match a `users.id` becomes the donor, whatever the `source` is, so a transfer reference number can tag up to 100 units to an unrelated user. The audit text (`:395`) also says "manual entry" where the stored source is `walk_in`.
  - Done 2026-10-13: a transfer's reference number is never turned into a donor; the audit text names the stored source. File: `OrgDC`. Checked in a rolled-back transaction: a transfer intake whose reference equals a real user id stores `donor_id = null`.
- [x] **B13. Units past their expiry date can never be discarded.** `recordDispatch` always filters `expires_at >= today` (`OrgDC:455`), even for the reason "Expired/Discarded", so it marks still-valid units as expired and leaves the expired ones `available`. The stock page only lists units expiring in the next 7 days, so expired units never appear there either. Depends on E1.
  - Done 2026-10-13: a discard now takes expired units too, soonest-expired first, while orders and transfers still take only unexpired ones. The stock page's Expiring list includes units already past their date ("Expired N days ago"), and an expired unit can be discarded but not priority-dispatched. Files: `OrgDC`, `resources/views/organization/blood-stock.blade.php`. Checked in a rolled-back transaction: a hospital order refuses the expired unit; a discard marks that unit `expired`; the page lists it as "Expired 2 days ago".
- [x] **B14. Blood requests accept bad targets and dates.** `BloodRequestController.php:54` accepts any organization id, including pending or rejected ones that can never act on the request. `:62` accepts an `expires_at` in the past. `:56` has no maximum on units.
  - Done 2026-10-13: requests must target an approved organization, `expires_at` must be today or later, and `units_needed` is capped at 100. File: `app/Http/Controllers/BloodRequestController.php`. Checked without writing: a missing organization id, 101 units and yesterday's date are each rejected; an approved organization, 100 units and today pass. No pending organization exists in the dev database, so the approved-only rule was not exercised against a real pending one.
- [ ] **B15. The `modify_blood_requests` migration loses data on a populated table.** `2026_09_18_065719...:14-24` drops `organization_id` and re-adds it NOT NULL, so every existing request loses its organization, and on MySQL the foreign key then fails with the drop already committed. Its `down()` narrows the status enum without remapping `awaiting_stock` rows. It has already run in development; this matters for any other machine or a redeploy. Fix with a new migration, not an edit.

---

## C. Wrong or fake data shown, and convention violations

### Triage notes for C1-C16 (2026-10-13, read against the code; nothing fixed yet)

All sixteen are real. Corrections and what each needs:

- **C1:** confirmed. The only real source is `drive_donations` for the logged-in donor; type, volume, batch, coordinator and certificate have no source. Waits on E4.
- **C2:** confirmed. Blood type (from `donorProfile`) and the "Verified Donor" badge are mechanical; the donation list and the eligibility date wait on E4.
- **C3:** confirmed. Real drives can come from `donation_drives`; "slots" has no source (capacity is out of scope) and nothing reads `?drive=`. Not blocked by E4.
- **C4:** line numbers moved. "Supply pulse" is now `home.blade.php:264-278`, counters `:127-154`, plus a hardcoded "Urgent! O- Critical" note at `:64-70`. `about.blade.php:93-105` is as cited. Volunteers and Years of Impact have no data source. Needs a decision (live, remove, or label as illustrative).
- **C5:** the query is wrong, but no view reads `fulfilled` or `pending`, so nothing visible is broken. Fix is deleting `DashboardController.php:24-25`.
- **C6:** confirmed. After the fix the card and map popup show the organization name where the drive title shows now.
- **C7:** confirmed. `notes` is the right column. The donations table can never render today because nothing writes `donations`; that part waits on E4.
- **C8:** confirmed. `Admin/DonorController::reject` already accepts and saves `note`; only the form field is missing. The "Unverified" badge at `:146-147` is equally unreachable.
- **C9:** partly wrong. The register form has no city or province input; only `phone` is dropped there. `ui/profile` drops `phone`, `city` and `blood_type` (blood type lives on `donor_profiles`). No live form collects `province`. The organization `email` needs a decision (remove the input or add a column).
- **C10:** confirmed. The controller sets `'Verified'` at `BloodRequestController.php:41`; the three view lines compare with `'Open Now'`.
- **C11:** confirmed (`OrgDC:232-234` and `:236-238`). The list page also offers the form on expired, unconfirmed requests.
- **C12:** confirmed. `expired` is the only event with no message; it also gets the default icon.
- **C13:** confirmed for all eight. In the two registration controllers the call must come after `Auth::login`, because `audit_logs.admin_id` is NOT NULL.
- **C14:** latent. Both notification classes always set `title` and `subtitle`, so current code cannot trigger the 500.
- **C15:** confirmed. Only `expired` unconfirmed requests are miscounted. `OrganizationController::adminIndex:72` has the same fault.
- **C16:** confirmed. Six admin views use the sidebar; the fix follows `OrgSidebarComposer` (one new composer, one line in `AppServiceProvider`).

### Hardcoded data (convention: no placeholder arrays, pages with data use a controller)

- [x] **C1.** `resources/views/ui/donation-history.blade.php:6-28` (via `Route::view`, `routes/web.php:74`): three invented donations under one fixed name, shown to every user. "Download certificate" is `href="#"`.
  - Done 2026-10-13 (decision E4): the page is served by `DonorPageController::history` with the user's real donations (attended drive donations and request donations). Removed, because nothing records them: donation type, volume, batch number, next eligible date, certificate, coordinator, email, the status filter and the progress timeline. Files: `app/Support/UserDonationHistory.php` (new), `app/Http/Controllers/DonorPageController.php` (new), `routes/web.php`, `resources/views/ui/donation-history.blade.php`. Checked: a donor sees their 1 real drive donation; a user with none sees "No donations recorded yet"; the invented name is gone.
  - Not started. Decision E4 is made (build both features) and the response and request-donation flow is built (batch 18); this page still shows the invented entries and is the next piece of E4.
- [x] **C2.** `resources/views/ui/profile.blade.php:7-11` and following (via `Route::view`, `routes/web.php:77`): invented donation list, a "Verified Donor" badge shown to everyone, a fixed "next donation" date, and `$user->blood_type` (not a column on `users`) so everyone shows as A+.
  - Done 2026-10-13: the profile page is served by `DonorPageController::profile`. Blood type and the badge come from the donor card; the donation list is the user's real donations; the hardcoded next-donation date is replaced by the last donation date on record. File: `resources/views/ui/profile.blade.php`. Checked: a user with no donor card shows blood type "-" and no Verified badge.
  - Not started beyond the blood type and badge noted earlier; the donation list waits on the same work as C1.
- [x] **C3.** `resources/views/landingPage/find-drive.blade.php:3-10` (closure route, `routes/web.php:28`): six fake drives although real drives exist. The `?drive=ID` it adds to login/register links is read by nothing.
  - Done 2026-10-13: the public finder is served by `DonationDriveController::publicIndex` with real upcoming drives that have coordinates. The fake drives, the "slots" badges, the hardcoded city chips and the unread `?drive=` suffix are gone; the "Needed" line was removed because drives have no target blood types. Files: `routes/web.php`, `app/Http/Controllers/DonationDriveController.php`, `resources/views/landingPage/find-drive.blade.php`. Checked as a guest: HTTP 200, 1 drive in the page (the database has 1 upcoming drive with coordinates out of 3), no fake names, city chip "Carmen City". Drives without coordinates do not appear on this page.
- [ ] **C4.** `resources/views/landingPage/home.blade.php:207-216` "Supply pulse", plus counters at `:70-97` and `about.blade.php:93-105`: invented numbers presented as live figures.

### Wrong columns and values

- [x] **C5.** `app/Http/Controllers/DashboardController.php:24-25` counts `responses.status` of `fulfilled` and `pending`; the enum is `interested, confirmed, declined`. Both stats are always 0.
  - Done 2026-10-13: removed the two unused stats that queried `responses.status` values that do not exist. File: `app/Http/Controllers/DashboardController.php`. Checked: the dashboard returns HTTP 200; no view read those keys.
- [x] **C6.** `app/Http/Controllers/DashboardController.php:59` reads `$drive->organization->name`; the column is `org_name`, so the organization name never shows.
  - Done 2026-10-13, as the owner asked: the drive title stays the main line and the organization name is a smaller line under it (card and map popup). Files: `app/Http/Controllers/DashboardController.php`, `resources/views/ui/dashboard.blade.php`. Checked: card renders "Dinuguan" then "Dug-an"; map data carries `name`, `org` and `url`.
- [x] **C7.** `resources/views/organization/blood-request-show.blade.php:158-161` reads `$bloodRequest->reason`; the column is `notes`, so the section never renders. `:255-256` reads `$donation->blood_type` and `$donation->units`, which `donations` does not have.
  - Verified 2026-10-13 after the owner ran migration `000006`: recording a request donation (rolled back) shows it on the detail page as "Donations Made for This Request (1)" with "2 units".
  - More done 2026-10-13: the donations table on the request detail page now reads `blood_type`, `units` and `donation_date`, which exist once migration `2026_10_13_000006` is run, and it is now filled by the new "Record donation" action. Leave unchecked until that migration is run and a donation has been recorded.
  - Partly done 2026-10-13: the section now reads `notes`, so the requester's reason shows (checked on the rendered page). Still open: the related-donations table reads columns `donations` does not have; waits on E4.
- [x] **C8.** `resources/views/admin/donors/index.blade.php:102` offers a status filter `unverified`, which nothing ever stores. The reject form (`:138-141`) sends no note, so `rejection_note` is always empty.
  - Done 2026-10-13: removed the `unverified` filter option and added an optional reason field to the reject form. File: `resources/views/admin/donors/index.blade.php`. Checked in a rolled-back transaction: rejecting with a note stores it in `rejection_note`; the field appears once per pending donor. The unreachable "Unverified" badge further down is left in place.
- [x] **C9.** Fields collected but never saved: `users.phone`, `city`, `province` (register form and `ui/profile`), and the organization `email` (`OrganizationRegisteredUserController.php:35`, no column). Pages that display requester phone or user city are always blank.
  - Done 2026-10-13: the organization email field and its rule are removed (owner's choice); phone and city on the donor profile are saved (A11); `phone` on the register form is saved (batch 3).
  - More done 2026-10-13: the donor profile form now saves `phone` and `city` (with A11). Still open: the organization `email` field (remove the input or add a column).
- [x] **C10.** `resources/views/ui/request-donation.blade.php:208,411,533`: facility status is always `'Verified'` but compared with `'Open Now'`, so every facility is styled as closed.
  - Done 2026-10-13: the three comparisons now use `'Verified'`, the value the controller sends. File: `resources/views/ui/request-donation.blade.php`. Checked: no `'Open Now'` comparison remains outside comments; needs a look in the browser.

### Notifications and audit

- [x] **C11.** `confirmPriority` notifies the requester twice (`OrgDC:232-234` and the mis-indented copy at `:236-238`). It also has no status check, so priority can be re-confirmed on closed requests.
  - Done 2026-10-13: removed the duplicate notification; priority can be confirmed on `open` requests only. File: `OrgDC`. Checked in a rolled-back transaction: one notification added per confirmation; an expired request is refused.
- [x] **C12.** `app/Notifications/BloodRequestStatusUpdated.php:23-27` has no message for `expired`; the requester sees a generic "was updated".
  - Done 2026-10-13: added the `expired` message ("Your request has expired and was closed."). File: `app/Notifications/BloodRequestStatusUpdated.php`. Checked by building the notification. The icon still falls through to the default.
- [x] **C13.** State-changing actions with no `AuditLog::record()` (convention): `recordDispatch`, `recordUnitAction`, `updateDriveStatus` in `OrgDC`; `BloodRequestController::store`; `OrganizationController::store`; `DonorRegisteredUserController::store`; both registration controllers (they log in only after writing, so `admin_id` needs handling).
  - Closed 2026-10-13: every routed state-changing action now writes an audit entry (see the earlier note). The one method left without it, `OrganizationController::store`, has no route since A5. The new response and request-donation actions (batch 18) also write audit entries.
  - Mostly done 2026-10-13: audit entries added for `recordDispatch`, `recordUnitAction`, `updateDriveStatus`, `BloodRequestController::store`, `DonorRegisteredUserController::store` and both registration controllers (written after login, so `admin_id` is the new user). Checked in a rolled-back transaction for drive status, request posted, donor card submitted and account registered. Not exercised: the two stock-page actions and organization registration. Not done: `OrganizationController::store`, which is no longer routed (A5). These entries now appear on the admin audit page alongside admin actions.
- [x] **C14.** `resources/views/ui/dashboard.blade.php:180-181` reads `$activity->data['title']` and `['subtitle']` with no fallback; a notification without those keys is a 500 on the dashboard.
  - Done 2026-10-13: both lines fall back when a notification has no `title` or `subtitle`. File: `resources/views/ui/dashboard.blade.php`. Checked in a rolled-back transaction: the dashboard returns HTTP 200 with a notification that has neither key.
- [x] **C15.** Pending badges count closed requests: `OrgDC:38-39` and `app/View/Components/Composers/OrgSidebarComposer.php:24-26` count `priority_confirmed = false` whatever the status.
  - Done 2026-10-13: both counts now require `status = open`. Files: `OrgDC`, `app/View/Components/Composers/OrgSidebarComposer.php`. Checked in a rolled-back transaction: the sidebar count is 3 while a request is expired and unconfirmed, 4 once it is open. `OrganizationController::adminIndex:72` has the same fault and is not changed.
- [x] **C16.** `resources/views/components/landingPage/adminSidebar.blade.php:110-118` expects `$pendingOrgCount` / `$pendingDonorCount`; nothing supplies them, so the badges never show. Fix: a composer like `OrgSidebarComposer`.
  - Done 2026-10-13: new `AdminSidebarComposer` supplies both counts, registered in `AppServiceProvider`. Files: `app/View/Components/Composers/AdminSidebarComposer.php` (new), `app/Providers/AppServiceProvider.php`. Checked in a rolled-back transaction: with 1 organization and 2 donors pending the sidebar shows badges 1 and 2; with none pending it shows none.

### Feedback the user never sees

- [x] **C17.** `resources/views/organization/donation-drive-show.blade.php` outputs no `session('success')`, `session('error')` or `$errors`. "Cannot delete drive with N donations", "donor already logged", and every validation failure are silent.
  - Done 2026-10-13: the page now shows success, error and validation messages. File: `resources/views/organization/donation-drive-show.blade.php`. Checked: `view:cache` passes; needs a look in the browser.
- [x] **C18.** No `$errors` output on `organization/dashboard.blade.php`, `organization/donation-drive.blade.php`, `organization/blood-stock.blade.php`, `ui/request-donation.blade.php`. No `session('success')` on `ui/my-requests.blade.php` or `admin/users/show.blade.php`.
  - Done 2026-10-13: the remaining four pages now show their messages: `organization/dashboard` (error and validation), `organization/donation-drive` (error and validation), `organization/blood-stock` (validation), `admin/users/show` (success and validation). Checked: all four return HTTP 200 and `view:cache` passes; the messages themselves need a look in the browser.
  - Partly done 2026-10-13: validation errors now show on `ui/request-donation.blade.php` and the success message on `ui/my-requests.blade.php`. Still open: `organization/dashboard`, `organization/donation-drive`, `organization/blood-stock`, `admin/users/show`.
- [x] **C19.** `resources/views/admin/audit/index.blade.php:111-130` sends `q` and `action`; `Admin/AuditLogController::index` ignores both, so the search and filter do nothing.
  - Done 2026-10-13: the controller now filters by `q` (action or description) and by exact `action`; the dropdown lists the action names actually in the table. Files: `app/Http/Controllers/Admin/AuditLogController.php`, `resources/views/admin/audit/index.blade.php`. Checked: 20 rows unfiltered, 1 row for "Donation Removed" (database has 1), none for a nonsense search.

### Display bugs

- [x] **C20.** `diffInDays()` without `(int) floor()` (convention): `organization/blood-request-show.blade.php:20` (shows e.g. "4.62 days left"), `app/Http/Controllers/DashboardController.php:35` (shown at `ui/dashboard.blade.php:221`), `organization/blood-requests.blade.php:237` (also shows "-3d left" when overdue), `organization/blood-stock.blade.php:623` (cast but not floored).
  - Done 2026-10-13: all four uses are whole-day differences wrapped in `(int) floor()`; the list shows "Nd overdue" where it showed a negative number. Files: `app/Http/Controllers/DashboardController.php`, `organization/blood-request-show.blade.php`, `organization/blood-requests.blade.php`, `organization/blood-stock.blade.php`. Checked in a rolled-back transaction: "4 days left", "3 days overdue" / "3d overdue", and "10" days since last donation.
- [x] **C21.** Drive times print as raw `08:00:00–17:00:00` (no cast on `DonationDrive.start_time/end_time`): `organization/donation-drive-show.blade.php:95`, `ui/dashboard`, `ui/findDonationDrive`, `ui/donationDriveDetails`.
  - Done 2026-10-13: new `DonationDrive::timeRange()` returns "8:00 AM – 5:00 PM", "From 1:30 PM" or "Time not specified"; used by both drive controllers, the donor dashboard and the organization drive page. The invented "8:00 AM – 5:00 PM" default is gone. Files: `app/Models/DonationDrive.php`, `app/Http/Controllers/DonationDriveController.php`, `app/Http/Controllers/DashboardController.php`, `resources/views/organization/donation-drive-show.blade.php`. Checked: no raw `HH:MM:SS` left on the four pages.
- [x] **C22.** `resources/views/organization/blood-request-show.blade.php:213,222` disables Dispatch when stock is short, while the list page allows it. That click is what moves a request to `awaiting_stock`, so the two pages behave differently.
  - Done 2026-10-13: Dispatch on the detail page is no longer disabled when stock is short, matching the list page; clicking it moves the request to `awaiting_stock`. Retry Dispatch stays disabled while stock is short. File: `resources/views/organization/blood-request-show.blade.php`. Checked: `view:cache` passes; needs a click in the browser.
- [x] **C23.** `resources/views/ui/my-requests.blade.php` has no count, tab or progress mapping for `expired`; expired requests appear only under "All".
  - Done 2026-10-13: added the Expired count, tab, summary row and progress entry. File: `resources/views/ui/my-requests.blade.php`. Checked in a rolled-back transaction: the Expired tab and summary row both show 1.
- [x] **C24.** `resources/views/organization/blood-requests.blade.php:169` outputs a `style="..."` string through `{{ }}`, so it is escaped and the style is lost.
  - Done 2026-10-13: the active card's style is emitted with `@if`, so it is a real attribute. File: `resources/views/organization/blood-requests.blade.php`. Checked: the rendered page has the style attribute and no escaped `style=&quot;`.
- [x] **C25.** `resources/views/ui/findDonationDrive.blade.php`: the date filter (`:129-134`) is never read by `applyFilters()`; search matches only the drive name although the placeholder promises location and hospital; `applySort()` references a select that is commented out.
  - Done 2026-10-13: the date filter works (today, next 7 days, next 30 days), search also matches organization and city, and the dead "Sort by" label and `applySort()` are removed. Files: `resources/views/ui/findDonationDrive.blade.php`, `app/Http/Controllers/DonationDriveController.php`. Checked: cards carry `data-date` and a combined `data-name`; the filtering itself runs in the browser and needs a click-through.
- [x] **C26.** `resources/views/components/landingPage/sidebar.blade.php:126-138`: a user whose donor profile was rejected gets no donor link at all.
  - Done 2026-10-13: a rejected donor now gets a "Donor Card - Not approved" link to their own status page. File: `resources/views/components/landingPage/sidebar.blade.php`. Checked in a rolled-back transaction: the link renders for a rejected donor.
- [x] **C27.** `resources/views/organization/donation-report.blade.php:202`: empty state says no drives have been posted even when the filters are the cause.
  - Done 2026-10-13: the empty state says "No donation drives match these filters." when a filter is filled. File: `resources/views/organization/donation-report.blade.php`. Checked with a search that matches nothing.

### Styling and assets

- [ ] **C28.** Tailwind is never compiled (`vite.config.js` builds only `app.scss` and `app.js`), but the Breeze files use Tailwind classes: `layouts/app.blade.php`, `profile/edit.blade.php` and its partials, `components/modal`, `danger-button`, `secondary-button` and others. `/profile` renders unstyled and the delete-account modal shows inline. Decide with A11 whether to keep that page at all.
- [x] **C29.** `resources/views/layouts/guest.blade.php:14` links `css/style.css`, which does not exist (404 on every auth page), and `:12` loads Bootstrap from a CDN on top of the Vite build.
  - Done 2026-10-13: removed the missing `css/style.css` link and the CDN Bootstrap stylesheet; the Vite build already supplies Bootstrap. File: `resources/views/layouts/guest.blade.php`. Checked: `view:cache` passes; auth pages need a visual look in the browser.
- [x] **C30.** Landing pages load `bootstrap.bundle.min.js` twice (layout plus `home.blade.php:519`, `about.blade.php:185`, `faq.blade.php:125`); likely makes the FAQ accordion toggle twice per click (not tested).
  - Done 2026-10-13: removed the second Bootstrap bundle from `home`, `about` and `faq`; the FAQ deep-link code now waits for `DOMContentLoaded` because the layout's bundle loads after it. Files: `resources/views/landingPage/home.blade.php`, `about.blade.php`, `faq.blade.php`. Checked: each of `/`, `/about`, `/faq`, `/find-drive` loads the bundle exactly once. The accordion and `/faq#...` deep links need a click in the browser.
- [x] **C31.** `resources/views/organization/settings.blade.php:87` uses `btn-brand`, defined only in `public/css/landingPage.css`, which the org layout does not load. The Save button renders unstyled.
  - Done 2026-10-13: the Save button uses `btn-primary`, which the organization layout does style. File: `resources/views/organization/settings.blade.php`. Checked on the rendered page. Its red is the Bootstrap brand colour, slightly lighter than the dark red buttons on other organization pages.

### Dead links and buttons

- [ ] **C32.** `href="#"` or no handler: `ui/dashboard.blade.php:179,187,397` (notification items, "View all activity" should go to `ui.activity-log`, map "View Details"); "Settings" in `sidebar.blade.php:171` and `adminSidebar.blade.php:147`; Google/Facebook buttons on `auth/login.blade.php`; Subscribe and social icons in `navigationAndFooter.blade.php`; "learn" links on `home.blade.php:139,158,177`; Terms/Privacy on the three register pages.
  - More done 2026-10-13: the Google and Facebook buttons and the "or continue with" divider are removed from the login page (owner's choice). Left as they are at the owner's request: the footer Subscribe box, footer social icons, Terms/Privacy links, the two sidebar Settings links and the home page "learn" links.
  - Partly done 2026-10-13: on the donor dashboard, notification items and "View all activity" go to the activity log, and the map's "View Details" opens that drive's page. Still open (need a destination from the owner): Settings links, social login buttons, Subscribe, social icons, "learn" links, Terms/Privacy.

---

## D. Cleanup and docs

- [x] **D1. Orphaned views** (rendered by no route or controller): `layouts/sidebar.blade.php` (also references routes that do not exist), `requests/create.blade.php`, `admin/donors/create.blade.php` (identical to `donors/create.blade.php`), `admin/donors/show.blade.php`, `auth/registerDonor.blade.php`. Unused components: `dropdown`, `dropdown-link`, `nav-link`, `responsive-nav-link`, `landingPage/brand-logo`.
  - Done 2026-10-13: deleted the ten unreferenced views and components listed. Re-checked first that nothing in `app`, `routes`, `resources` or `tests` refers to any of them. Checked afterwards: `view:cache` passes and 37 pages across all four portals return HTTP 200.
- [x] **D2. Dead code.** Commented-out `dd()` block (`OrganizationRegisteredUserController.php:24-29`); commented-out routes in `routes/auth.php:12,62-65`; orphaned docblock and odd indent in `OrganizationController.php:54-61`; unused `Request` import in `ActivityLogController.php:5`; `Route::has('organization.login')` / `Route::has('admin.login')` in `auth/login.blade.php:197,265` are always false.
  - Done 2026-10-13: removed the commented-out `dd()` block, the commented-out routes in `routes/auth.php`, the orphaned docblock and odd indent in `OrganizationController`, the unused import in `ActivityLogController`, and the two always-false `Route::has()` checks in the login view. Checked: `php -l` passes, 80 routes unchanged, `/login` returns 200.
- [x] **D3. `organization.stock.update` is unused.** `routes/web.php:185`, `OrgDC:570-587`. No view calls it, and it changes the aggregate with no unit or movement row, after which intake/dispatch report "out of sync". Depends on E1.
  - Done 2026-10-13 after decision E1: removed the unused `organization.stock.update` route and `updateStock`, which changed the counter without unit or movement records. Files: `routes/web.php`, `OrgDC`. Checked: `route:list` shows 79 routes; nothing references it.
- [x] **D4. Inline page scripts** not in `@push('scripts')` (convention): `organization/dashboard.blade.php:339-393`, `organization/blood-stock.blade.php:414-564`. The auth and landing layouts (`guest`, `app`, `navigationAndFooter`) have no `@stack('scripts')` at all, so their pages cannot follow the convention yet.
  - Done 2026-10-13 for the two organization pages: their scripts are now inside `@push('scripts')`. Files: `resources/views/organization/dashboard.blade.php`, `organization/blood-stock.blade.php`. Checked: on the stock page the script now comes after the drawer markup, so the "Expiring" button can open it (it could not before); needs a click in the browser. Not done: the auth and landing layouts still have no `@stack('scripts')`.
- [ ] **D5. Unpaginated lists:** `BloodRequestController::index`, `OrganizationController::adminIndex`, `ActivityLogController::index`, and the drive lists in `OrgDC` (`index`, `driveIndex`).
- [x] **D6. Missing indexes** on columns filtered on every page load: `blood_requests.status`, `blood_requests.priority_confirmed`, `organizations.verification_status`, `donation_drives.status` / `date`.
  - Verified 2026-10-13 after the owner ran the migration: `blood_requests (organization_id, status, priority_confirmed)`, `organizations (verification_status)`, `donation_drives (organization_id, date)` and `(status, date)` exist.
  - Written 2026-10-13, NOT yet applied: migration `2026_10_13_000002_add_filter_indexes.php` adds `blood_requests (organization_id, status, priority_confirmed)`, `organizations (verification_status)`, `donation_drives (organization_id, date)` and `(status, date)`. Leave unchecked until the owner runs the migration.
- [x] **D7. Email verification is half on.** `/dashboard` uses the `verified` middleware (`routes/web.php:36`) but `MustVerifyEmail` is commented out in `app/Models/User.php`, so it does nothing. Turn it on (and fix A10) or drop the middleware.
  - Done 2026-10-13 (owner chose to drop it): the unused `verified` middleware is removed from the dashboard route. File: `routes/web.php`. Checked: the route no longer lists it and the dashboard returns 200.
- [x] **D8. `donor_profiles.verification_status` is a `string(20)`** while `organizations.verification_status` is an enum; the database does not enforce donor values.
  - Verified 2026-10-13 after the owner ran the migration: the column type is `enum('pending','approved','rejected')`.
  - Written 2026-10-13, NOT yet applied: migration `2026_10_13_000003_change_donor_verification_status_to_enum.php`. The dev database holds only `approved` and `rejected` today, so no row conflicts. Leave unchecked until the owner runs the migration.
- [ ] **D9. Seeder and factory.** `UserFactory` sets no `role`; `DatabaseSeeder` fails on a second run (unique email) and seeds no admin, organization, stock or drives. No factories exist for other models, and no tests cover organization or admin flows.
  - More done 2026-10-13: `UserFactory` now sets `role = requester` (decision E2). Still open: no admin or sample data is seeded (B9).
  - Partly done 2026-10-13: `DatabaseSeeder` no longer fails on a second run (it creates the test user only if missing). Not run. Still open: `UserFactory` sets no role (waits on E2); no admin or sample data is seeded (B9).
- [x] **D10. MySQL-only SQL** in `app/Http/Controllers/Admin/DashboardController.php:42` (`DATE_FORMAT`): any future admin dashboard test on SQLite fails. The same chart uses `now()->subMonths($i)` (`:41,43`), which can repeat or skip a month on the 29th-31st.
  - Done 2026-10-13: the chart groups by month in PHP, with month boundaries anchored to the first of the month, so there is no MySQL-only SQL and no repeated or skipped month at month end. File: `app/Http/Controllers/Admin/DashboardController.php`. Checked: old and new queries return the same counts (`2026-09: 2, 2026-10: 5`); `/admin` returns HTTP 200.
- [x] **D11. Login portal check.** `Auth/AuthenticatedSessionController.php:37,52` logs out on a portal mismatch without invalidating the session or regenerating the token, and `portal` has no validation rule. Low risk; the user does end up logged out.
  - Done 2026-10-13: a portal mismatch now invalidates the session and regenerates the CSRF token after logging out; `portal` must be `donor`, `organization`, `admin` or absent. Files: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Requests/Auth/LoginRequest.php`. Checked in a rolled-back transaction: a non-admin on the admin tab gets the error, is not logged in, and has a new session id and token; `portal=bogus` is rejected by validation.
- [x] **D12. External scripts loaded inconsistently.** Leaflet comes from unpkg with integrity hashes in most views but from cdnjs without one in `landingPage/find-drive.blade.php:13,162`. Chart.js is loaded by all three sidebars and used only on the admin dashboard.
  - Done 2026-10-13: the public drive finder loads Leaflet from unpkg with the same integrity hashes as every other page; Chart.js is no longer loaded by the donor and organization sidebars (only the admin dashboard uses it). Files: `resources/views/landingPage/find-drive.blade.php`, `components/landingPage/sidebar.blade.php`, `components/landingPage/orgSidebar.blade.php`. Checked: `/admin` still loads Chart.js; the organization stock page does not.
- [ ] **D13. Small view leftovers:** `<img src="">` at `ui/dashboard.blade.php:159`; FAQ copy mentions urgency "High" (`faq.blade.php:22`), which is not a real value; stale anchors and no active state on the org sidebar links (`orgSidebar.blade.php:77,83,89`); stale comments (`sidebar.blade.php:121`, `findDonationDrive.blade.php:4`, the type list in the `stock_movements` migration).
  - Partly done 2026-10-13: organization sidebar links for Requests, Stock and Drives lost their stale `#anchors` and now highlight when active; the two stale comments in `sidebar.blade.php` and `findDonationDrive.blade.php` are removed. Still open: the empty avatar `<img>` and the FAQ wording (owner's call), and the comment inside the already-run `stock_movements` migration (left alone).
- [ ] **D14. README and `.env.example` drift.** README says PHP 8.2+ (`composer.json` needs 8.3), lists six models (there are twelve), lists "donation history" and "donor response" as features (see E4), and does not mention `composer setup` or how to get an admin. `.env.example` defaults to SQLite and `APP_NAME=Laravel`.
  - More done 2026-10-13: the README feature list now matches what is built (donor responses, drive logging, per-unit stock, donation history). Still open: how to get an admin (B9), `composer setup`, and the SQLite default in `.env.example` (A12).
  - Partly done 2026-10-13: README now says PHP 8.3+ and lists all twelve models; `.env.example` has `APP_NAME=BloodLink`. Still open: the feature list (E4), how to get an admin (B9), `composer setup`, and the SQLite default in `.env.example` (tied to A12).
- [x] **D15. `TODOaudit.md:62` is out of date.** It says `blood_units` and `stock_movements` do not exist. Both tables, both models, and the intake/dispatch write paths exist. Correct it when E1 is decided.
  - Done 2026-10-13 after decision E1: `TODOaudit.md` carries a dated note that its "aggregate counter only" statements are superseded; `.zoorules` and `CLAUDE.md` now state the unit ledger and the donor definition.

---

## E. Decisions needed before fixing

These have no single right answer. Each lists the items that wait on it.

- [x] **E1. Stock model.** The `.zoorules` line still reads `[CHOOSE ONE: aggregate blood_stock counter only | blood_units + stock_movements ledger]`, and the code does both: requests and drives use only the counter; the stock page also writes units and movements. Either remove the unit/movement paths from the stock page, or make drives and dispatch write them too. Affects B13, D3, D15.
  - Decided 2026-10-13 by the owner: **unit ledger**. Drive donations and request dispatch are to create and consume `blood_units` and `stock_movements`, like the stock page.
- [x] **E2. What makes someone a donor.** `users.role = 'donor'`, or having a `donor_profiles` row? The documented overlapping hierarchy points to the profile (an organization account or an admin can also donate). If so, donor search should query profiles and the role's default should change. Affects B6.
  - Decided 2026-10-13 by the owner: **a donor is a user with a donor profile**. `users.role` is no longer used to decide who is a donor.
- [x] **E3. Delete policy.** Should deleting a user remove their audit entries, requests and donations, or keep them with the user reference nulled? Affects B8.
  - Decided 2026-10-13 by the owner: **keep history**. Deleting a user keeps their audit entries, blood requests and donations, with the user reference set to null.
- [x] **E4. `donations` and `responses` tables.** Nothing in the app writes to either, so donation history and "I can help" responses are not implemented although the README lists them. Build them, or remove them from the README and replace the fake history page (C1, C2) with drive donations.
  - Decided 2026-10-13 by the owner: **build both features** (request-linked donations and the "I can help" response flow). Needs a design approved before building.
- [x] **E5. Who may see `/requests`.** `BloodRequestController::index` shows every open request, with requester, to any logged-in user. Intended?
  - Decided 2026-10-13 by the owner and done: `/requests` shows the need only (blood type, units, urgency, hospital, city, needed-by date, handling organization). The requester's name and contact are not shown. Checked: the rendered page contains neither the requester's name nor email.
- [x] **E6. Admin self-demotion.** `Admin/UserController::changeRole` lets an admin demote themselves or the last admin. Combined with B9 this can lock everyone out.
  - Decided and done 2026-10-13: an admin cannot demote themselves, and the last admin cannot be demoted or deleted. Files: `app/Http/Controllers/Admin/UserController.php`, the two admin user views (error message). Checked in a rolled-back transaction: all three refused; demoting one of two admins is allowed.
- [x] **E7. `logDonation` overwriting the donor profile.** `OrgDC:645-655` replaces the donor's blood type and last donation date with what staff typed and the drive date, even when the profile already had different or newer values.
  - Decided and done 2026-10-13: logging a drive donation no longer overwrites the blood type on an existing donor card; it sets it only when the donor has no card. File: `OrgDC` (`logDonation`). Checked in a rolled-back transaction: a card saying O+ stays O+ after an AB- donation is logged; a donor with no card gets one with the logged type.

---

## Left out on purpose

Recorded in `TODOaudit.md` as decided or deferred, so not repeated above:

- `Organization/DashboardController` being one large controller.
- Drive donations and request dispatch not creating unit or movement rows.
- Donor search not being limited to verified donors (logging a donation is what verifies them).
- The disabled "Export / Coming soon" button on drive reports and "Sign-up Coming Soon" on drive details.
- Hardcoded eligibility and what-to-bring lists; "blood types needed" derived from organization stock.
- Free-number transfer and request reference fields on the stock forms; intake walk-in name not stored.
- No RSVP, drive capacity, export, or scheduled expiry jobs.

---

## Found while working

Noticed while fixing other items. Not fixed.

- `OrganizationController::create` and `::store` (`:15-44`) are now unrouted dead code after A5, and `create` still names a view that does not exist.
- `BloodRequestController.php:112-113` has a stale comment about placeholder `show/edit/update/destroy` methods.
- Nothing in the app links to `/requests` (`requests.index`); it is reachable only by typing the URL (see E5).
- When a dispatch is blocked for low stock, the error shown to staff is literally `"..."` (`OrgDC:273`). Fixed 2026-10-13 with B5: the message now states the units on hand and needed.
- The "Expiring" button on the stock page does nothing: its inline script runs before the drawer markup exists (`blood-stock.blade.php:525-530` vs `:611-618`). Moving the script into `@push('scripts')` (D4) would fix it.
- `php artisan test` fails 23 of 25 on this machine with "could not find driver": the PHP install has no `pdo_sqlite`. That fails before the migration problem in A12 is even reached, so A12 needs the driver enabled (or a MySQL test database) as well.
- No auth view and no guest layout loads the bootstrap-icons stylesheet, although the auth pages use `bi bi-*` icons throughout. If icons are missing on login/register, this is why (not checked in a browser).
- `admin/audit/index.blade.php`: when a search or filter matches nothing, the empty state still reads "No actions logged yet".
- `ui/findDonationDrive.blade.php` still has an unused `window.viewDrive` function with a stale TODO comment.
- The public `/find-drive` page only lists drives that have map coordinates; 2 of the 3 drives in the dev database have none and so do not appear there.
- Fixed 2026-10-13 with D4: the stock page's "Expiring" drawer script now runs after the drawer markup exists.
- `OrganizationRegisteredUserController.php` still validates `clinic` as an organization type (A7, skipped at the owner's request).
- Fixed 2026-10-13 at the owner's request (not a numbered item): the donor dashboard's Recent Activity and the Activity Log only listed notifications, so a user's own actions never appeared and the Donations tab could never fill. Both now use `UserActivityFeed` in `app/Support` (account created, donor card submitted, blood requests posted, drive donations recorded, plus notifications). The bell badge counts unread notifications and clears when the Activity Log is opened.
- All times are shown in UTC (`config/app.php` timezone is `UTC`), which is 8 hours behind Philippine time. Changing it needs a decision: existing rows were saved in UTC, so simply switching the timezone would show old records 8 hours off.
- Done 2026-10-13 (decision E1, unit ledger): drive donations create `blood_units` and an INTAKE movement; request dispatch consumes unexpired units oldest-first and writes a DISPATCH movement; removing a donation deletes its units and writes an ADJUST movement. A new migration `2026_10_13_000004_backfill_blood_units_from_stock_counter.php` (NOT yet applied) creates unit records for stock that so far exists only in the counter. Until it is run, that stock cannot be dispatched to a request.
- Backfilled units get an expiry of 42 days from the day the migration runs, because their real collection dates are unknown.
- Built 2026-10-13 (decision E4, first part): donors can offer to help on `/requests` ("I can help", withdraw), the organization confirms or declines each donor and records the donation, which goes into the unit ledger. Migration `2026_10_13_000006_add_request_donation_fields_and_unique_responses.php` is NOT yet applied; recording a donation fails until it is.
- Still to do for E4: the Donation History and Profile pages (C1, C2) still show invented data; the README feature list is unchanged.
- `ui/profile.blade.php` reminders say "You can donate again after 45 days", while the public drive finder says "Haven't donated whole blood in the last 3 months". The app has no rule for either; the wording is the owner's call.
- Unit ledger verified after the migrations ran (2026-10-13): counter equals available units for every blood type; recording a request donation moved O+ 3 to 5 with an INTAKE movement and verified the donor.
- Done 2026-10-13 at the owner's instruction: the waiting period between donations reads "2 months" on both the profile page and the public drive finder.
