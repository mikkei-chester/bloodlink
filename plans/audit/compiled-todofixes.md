# Compiled fix log

A record of the fixes made from `plans/todofixes.md`, in the order they were done. Each entry says what was wrong, what changed, which files, and how it was checked. The open items and the decisions still needed stay in `plans/todofixes.md`.

- Branch: `fix/todo-batches`
- No migration has been added or run so far.
- "Checked" means a command was run and its result seen. Database checks ran inside a transaction that was rolled back, or stopped at validation, so nothing was written. Anything marked "browser" still needs a person to click through it.
- `php artisan test` cannot run on this machine: PHP has no `pdo_sqlite` driver, so 23 of 25 tests fail with "could not find driver" before and after every change.
- `OrgDC` means `app/Http/Controllers/Organization/DashboardController.php`.

---

## Batch 1: broken routes and actions

Commit `ce7b7a9`, 2026-10-13. Items A1-A6.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| A1 | Posting a blood request saved it, then crashed: the redirect used the route name `'ui.   my-requests'` (spaces). Each retry made a duplicate. | Redirect uses `ui.my-requests`. | `app/Http/Controllers/BloodRequestController.php` |
| A2 | Donor search called `$this->org()`, which does not exist, so every search was a 500. | Removed the call. | `OrgDC` |
| A3 | `deleteDonation` took one parameter but its route has two (`{drive}`, `{donation}`), so every delete was a type error. | Signature is `deleteDonation(DonationDrive $drive, DriveDonation $donation)`; returns 404 if the donation is not from that drive. | `OrgDC` |
| A4 | `Route::resource('requests')` registered `show`, `edit`, `update`, `destroy`, which have no methods; the list page linked to `show`. | Resource limited to `index`, `create`, `store`; "View details" link removed. | `routes/web.php`, `resources/views/requests/index.blade.php` |
| A5 | `/organizations/create` returned a view that does not exist; `POST /organizations` had no duplicate guard. | Resource limited to `show`. | `routes/web.php` |
| A6 | `/ui/requestForm` rendered a view without the `$drive` it needs. Nothing linked to it. | Route deleted. | `routes/web.php` |

Checked:

- `php artisan route:list`: 85 routes before, 78 after (the seven removed).
- `route('ui.my-requests')` resolves to `/ui/my-requests`.
- Donor search called read-only as an approved organization: HTTP 200, 6 results for `q=gmail`.
- `deleteDonation` parameters match the route's `drive, donation`; later exercised in batch 3 (row removed; donation from another drive returns 404).
- Browser: post a request and land on My Requests; search a donor on a drive page; `/requests/1`, `/organizations/create`, `/ui/requestForm` give 404.

Left as is: the `create` and `store` methods on `OrganizationController` are now unrouted dead code.

---

## Batch 2: auth pages and donor-card registration

Commit `4344f61`, 2026-10-13. Items A8, A9, A10, C29.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| A8 | Registering with an ID document but no blood type crashed: the donor profile needs a blood type. | `blood_type` is `required_with:id_document`. | `app/Http/Controllers/Auth/RegisteredUserController.php` |
| A9 | `confirm-password.blade.php` was a copy of the reset-password form and read a `$request` it never receives. | The file now holds the confirm-password form (which had been sitting in `verify-email.blade.php`). | `resources/views/auth/confirm-password.blade.php` |
| A10 | `verify-email.blade.php` showed the confirm-password form. | Replaced with the verification notice: resend button and log out, modelled on the Breeze stub, using the existing auth styles. | `resources/views/auth/verify-email.blade.php` |
| C29 | The guest layout linked `css/style.css`, which does not exist, and loaded a second Bootstrap from a CDN on top of the Vite build. | Both links removed. | `resources/views/layouts/guest.blade.php` |

Checked:

- A document with no blood type returns "The blood type field is required when id document is present."; user count unchanged (10/10).
- Both views render: confirm-password has one form posting to `/confirm-password`; verify-email has forms posting to `/email/verification-notification` and `/logout`.
- `php artisan view:cache` passes.
- Browser: `/login` and `/register` should look the same as before the layout change.

---

## Batch 3: drive donations

Commit `65a3ad9`, 2026-10-13. Items B10, B11, C17.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| B10 | `logDonation` wrote the donation, the stock increase and the donor profile as separate statements; units had no upper limit; cancelled drives accepted donations. | Runs in one transaction; `units_donated` capped at 100; a cancelled drive returns an error. | `OrgDC` |
| B11 | `deleteDonation` said "stock adjusted" even when it skipped the adjustment, and had no transaction. | Runs in a transaction with a row lock; the message and the audit entry say whether stock was reduced. | `OrgDC` |
| C17 | The drive detail page showed no success, error or validation messages. | Added the three message blocks and their styles. | `resources/views/organization/donation-drive-show.blade.php` |

Checked (rolled-back transaction; donations/stock/audit counts 4/11/20 before and after):

- 101 units: "The units donated field must not be greater than 100."
- Log 2 units: "Donation logged."; O+ stock 3 to 5. Delete: "Donation record removed and stock adjusted."; stock back to 3; row gone.
- Delete with 1 unit left: "Donation record removed. Stock was not reduced, because fewer O+ units remain than this donation added."
- Cancelled drive: "Donations cannot be logged for a cancelled drive."
- Browser: the green and red bars appear on the drive page.

Left as is: deleting a donation does not revert the donor profile it approved (decision E7).

---

## Batch 4: blood request submission

Commit `4f4c53e`, 2026-10-13. Items B14, C10, part of C18.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| B14 | Requests could target a pending or rejected organization, carry a past expiry date, and ask for any number of units. | Organization must be approved; `expires_at` must be today or later; `units_needed` capped at 100. | `app/Http/Controllers/BloodRequestController.php` |
| C10 | The facility badge compared its status with `'Open Now'`, but the controller always sends `'Verified'`, so every facility was styled as closed. | The three comparisons use `'Verified'`. | `resources/views/ui/request-donation.blade.php` |
| C18 (part) | The request form showed no validation errors; My Requests showed no success message. | Error list added to the request page; success bar added to My Requests. | `resources/views/ui/request-donation.blade.php`, `resources/views/ui/my-requests.blade.php` |

Checked (validation only, nothing written; request count 6/6):

- A missing organization id, 101 units and yesterday's date are each rejected.
- An approved organization, 100 units and today's date pass.
- Not exercised: the dev database has no pending or rejected organization, so the approved-only rule was tested against a missing id only.
- Browser: a past "needed by" date shows the red box; a valid request shows the green bar on My Requests; facility badges are green.

Still open in C18: `organization/dashboard`, `organization/donation-drive`, `organization/blood-stock`, `admin/users/show`.

---

## Batch 5: private documents and exposed pages

Commit `d70f0ed`, 2026-10-13. Items B1, B2, B3, B4.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| B1 | The admin "view document" and "view card" links used `Storage::url()` on files kept on the private disk, so admins could not open what they were approving. | Two admin-only routes serve the files: `admin.organizations.document` and `admin.donors.document`. Both links use them; the organization link is hidden when there is no document. | `routes/web.php`, `app/Http/Controllers/OrganizationController.php`, `app/Http/Controllers/Admin/DonorController.php`, `resources/views/admin/organizations/index.blade.php`, `resources/views/admin/donors/index.blade.php` |
| B2 | `/donors/{donor}` was a public closure: anyone could read any donor's name, blood type, status and rejection note. | Moved behind `auth`, into `DonorRegisteredUserController::show`, limited to the owner or an admin. | `routes/web.php`, `app/Http/Controllers/DonorRegisteredUserController.php` |
| B3 | Any logged-in user could open any organization's status page. | Limited to the organization's own user or an admin. | `app/Http/Controllers/OrganizationController.php` |
| B4 | Organization and drive names were inserted unescaped into map popups, so an organization account could run script in a donor's browser. | Popup text goes through an `esc()` helper; the drive title is emitted with `@json`, not `addslashes()`. | `resources/views/ui/request-donation.blade.php`, `resources/views/ui/dashboard.blade.php`, `resources/views/ui/donationDriveDetails.blade.php` |

Checked (real requests through the app, read-only):

- `route:list`: 80 routes (78 plus the two document routes; `donors.show` moved, not added).
- `/donors/2`: guest 302 to `/login`; unrelated user 403; owner 200; admin 200.
- `/organizations/1`: unrelated user 403; owner 200; admin 200.
- `/admin/donors/2/document` and `/admin/organizations/1/document`: unrelated user 403; admin 200 with `application/pdf`.
- No `Storage::url` or `addslashes` remains in `app`, `resources` or `routes`.
- A drive title of ``Drive `${alert(1)}` <img src=x onerror=alert(2)> O'Neil`` (in memory only) is emitted as `"Drive `${alert(1)}` \u003Cimg ... \u003E O\u0027Neil"` and passed to `esc()`.
- Browser: the admin document links open the PDF; the three maps still show their popups.

---

## Batch 6: request handling

Commit `4789dc2`, 2026-10-13. Items B5, C11, C12, C15, C22, plus one item from "Found while working".

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| B5 | `dispatchRequest` read stock, checked it and deducted it with no transaction or lock, so two dispatches could both pass. A request already marked `expired` could still be dispatched. | The whole action runs in a transaction that locks the request row, then the stock row. A request with status `expired` is refused. | `OrgDC` |
| C11 | Confirming priority notified the requester twice, and worked on closed requests. | Duplicate removed; only `open` requests can be confirmed. | `OrgDC` |
| C12 | The `expired` notification had no message and showed "Your blood request was updated." | Added "Your request has expired and was closed." | `app/Notifications/BloodRequestStatusUpdated.php` |
| C15 | The "pending requests" stat and sidebar badge counted expired, unconfirmed requests. | Both counts require `status = open`. | `OrgDC`, `app/View/Components/Composers/OrgSidebarComposer.php` |
| C22 | Dispatch was disabled on the detail page when stock was short, but clickable on the list page. That click is what moves a request to `awaiting_stock`. | The Dispatch button is always clickable on the detail page. Retry Dispatch is unchanged. | `resources/views/organization/blood-request-show.blade.php` |
| Found | A blocked dispatch showed staff the literal message `"..."`. | The message states the blood type, units on hand and units needed. | `OrgDC` |

Checked (rolled-back transaction; request statuses, stock 11, notifications 0 and audit 20 identical before and after):

- Confirm priority on an expired request: "Priority can only be confirmed on open requests."
- Confirm priority on an open request: "Priority confirmed."; notifications added: 1.
- Sidebar pending count: 3 while a request is expired and unconfirmed, 4 once it is open.
- Dispatch with 0 in stock: "Not enough A+ stock to dispatch (have 0, need 1). The request is now awaiting stock."; status `awaiting_stock`.
- Dispatch with 2 in stock: dispatched; status `fulfilled`; 1 left.
- Dispatch again: "This request has already been dispatched."; still 1 left.
- Dispatch an expired request: "This request has expired and can no longer be dispatched."; status and stock unchanged.
- Not tested: two dispatches at the same moment. The locking is in place but was not exercised with concurrent requests.

Left as is: the `expires_at` date is not checked, so an overdue request that nobody has marked expired can still be dispatched. `OrganizationController::adminIndex` still counts closed requests as awaiting priority.

---

## Batch 7: messages and admin pages

Commit `fd1f2b3`, 2026-10-13. Items C8, C16, C18 (remainder), C19, C26.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C8 | The donor status filter offered `unverified`, a value nothing stores. The reject form sent no reason, so `rejection_note` was always empty. | Option removed; an optional reason field added to the reject form (the controller already saved it). | `resources/views/admin/donors/index.blade.php` |
| C16 | The admin sidebar expected pending counts that nothing supplied, so its badges never showed. | New `AdminSidebarComposer`, registered the same way as `OrgSidebarComposer`. | `app/View/Components/Composers/AdminSidebarComposer.php` (new), `app/Providers/AppServiceProvider.php` |
| C18 | Four pages hid error or validation messages. | Message blocks added. | `resources/views/organization/dashboard.blade.php`, `organization/donation-drive.blade.php`, `organization/blood-stock.blade.php`, `admin/users/show.blade.php` |
| C19 | The audit log's search box and action filter were ignored by the controller. | The controller filters by `q` (action or description) and by exact action; the dropdown lists the action names actually in the table. | `app/Http/Controllers/Admin/AuditLogController.php`, `resources/views/admin/audit/index.blade.php` |
| C26 | A donor whose card was rejected got no donor link in the sidebar. | Added a "Donor Card - Not approved" link to their status page. | `resources/views/components/landingPage/sidebar.blade.php` |

Checked (page requests through the app; writes inside rolled-back transactions):

- Sidebar badges: none with nothing pending; `[1, 2]` with 1 organization and 2 donors set to pending.
- Audit log: 20 rows unfiltered; 1 row for action "Donation Removed" (database has 1); none for a nonsense search. Dropdown lists the 8 action names present.
- Reject with a note: status `rejected`, `rejection_note` "ID photo is unreadable". Reason field renders once per pending donor.
- A rejected donor's sidebar shows the "Not approved" link to `/donors/{id}`.
- `/organization/dashboard`, `/organization/donation-drive`, `/organization/blood-stock`, `/admin/users/2` all return HTTP 200.
- Browser: trigger a validation error on each of the four pages and confirm the red box appears.

Left as is: the unreachable "Unverified" badge on the donors page; the audit page's empty state says "No actions logged yet" even when a filter is the cause.

---

## Batch 8: display fixes on request pages and the donor dashboard

Commit `87329f1`, 2026-10-13. Items C5, C6, C14, C20, C23, C24, part of C7, part of C32.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C5 | The donor dashboard computed two stats from `responses.status` values that do not exist; nothing displayed them. | Both removed. | `app/Http/Controllers/DashboardController.php` |
| C6 | The nearby-drives card read `organization->name`, a column that does not exist, so the organization never showed. | The drive title is the main line; the organization name is a smaller line below it, on the card and in the map popup. | `app/Http/Controllers/DashboardController.php`, `resources/views/ui/dashboard.blade.php` |
| C7 (part) | The request detail page read `reason`; the column is `notes`. | Reads `notes`. | `resources/views/organization/blood-request-show.blade.php` |
| C14 | A notification without `title` or `subtitle` would crash the dashboard. | Fallbacks added. | `resources/views/ui/dashboard.blade.php` |
| C20 | `diffInDays()` was shown uncast: "4.62 days left", a long decimal for days since last donation, and "-3d left" for overdue requests. | Whole-day differences wrapped in `(int) floor()`; the list says "3d overdue". | `app/Http/Controllers/DashboardController.php`, `organization/blood-request-show.blade.php`, `organization/blood-requests.blade.php`, `organization/blood-stock.blade.php` |
| C23 | My Requests had no count, tab, summary row or progress entry for expired requests. | All four added. | `resources/views/ui/my-requests.blade.php` |
| C24 | The active status card's inline style was HTML-escaped and lost. | Emitted with `@if`. | `resources/views/organization/blood-requests.blade.php` |
| C32 (part) | On the donor dashboard, notification items, "View all activity" and the map's "View Details" were dead links. | The first two go to the activity log; "View Details" opens the drive's page. | `app/Http/Controllers/DashboardController.php`, `resources/views/ui/dashboard.blade.php` |

Checked (pages rendered through the app with test values inside a rolled-back transaction):

- Detail page, needed in 4 days: "Oct 17, 2026 (4 days left)"; the notes text shows.
- Same request 3 days overdue: detail page "(3 days overdue)"; list page "3d overdue".
- List page: the active card has a real `style` attribute; no escaped `style=&quot;` remains.
- My Requests with one expired request: Expired tab 1, summary row 1.
- Donor dashboard with a title-less notification: HTTP 200; days since last donation "10"; card reads "Dinuguan / Dug-an / ~ · Oct 14, 2026 / 08:00:00 – 17:00:00"; map data has `name`, `org`, and `url=/ui/donation-drives/3`; "View all activity" links to `/ui/activity-log`.

Left as is: drive times still print as raw `08:00:00` (C21, next batch). The related-donations table on the request detail page waits on E4.

---

## Batch 9: drive listings

Commit `ed6aa3e`, 2026-10-13. Items C3, C21, C25, C27.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C3 | The public "Find a drive" page always showed six invented drives with invented slot counts, although real drives exist. | A controller action supplies real upcoming drives that have map coordinates. Removed: the fake list, the "slots" badges, the "Needed" line (drives have no target blood types), the hardcoded city chips (now the cities that have drives), and the unread `?drive=` link suffix. | `routes/web.php`, `app/Http/Controllers/DonationDriveController.php`, `resources/views/landingPage/find-drive.blade.php` |
| C21 | Drive times printed as raw `08:00:00–17:00:00`; the donor dashboard invented "8:00 AM – 5:00 PM" when a drive had no time. | New `DonationDrive::timeRange()` gives "8:00 AM – 5:00 PM", "From 1:30 PM" or "Time not specified". Used everywhere drive times are shown. | `app/Models/DonationDrive.php`, `app/Http/Controllers/DonationDriveController.php`, `app/Http/Controllers/DashboardController.php`, `resources/views/organization/donation-drive-show.blade.php` |
| C25 | On the logged-in drive finder the date filter did nothing, search matched only the drive name, and a "Sort by" label had no control. | Date filter works (today, next 7 days, next 30 days); search also matches organization and city; the dead sort label and function are removed. | `resources/views/ui/findDonationDrive.blade.php`, `app/Http/Controllers/DonationDriveController.php` |
| C27 | The drive report said "No donation drives have been posted yet" even when a filter was the cause. | Says "No donation drives match these filters." when any filter is filled. | `resources/views/organization/donation-report.blade.php` |

Checked (pages rendered through the app; drive dates moved inside a rolled-back transaction):

- `timeRange()`: `08:00:00`/`17:00:00` gives "8:00 AM – 5:00 PM"; `13:30:00`/none gives "From 1:30 PM"; none gives "Time not specified".
- `/find-drive` as a guest: HTTP 200; 1 real drive in the page (the database has 1 upcoming drive with coordinates out of 3); no fake names; no "slots"; city chip "Carmen City".
- `/ui/findDonationDrive`: cards carry `data-date` and a `data-name` of title, organization and city; time shows "10:00 AM – 4:00 PM"; no "Sort by".
- No raw `HH:MM:SS` on the drive details page, the organization drive page or the donor dashboard.
- Drive report with a search that matches nothing: "No donation drives match these filters."
- Browser: the date and search filters run in JavaScript and were not clicked through.

Left as is: drives without coordinates do not appear on the public page.

---

## Batch 10: schema (migrations written, not yet applied)

Commit `d29861f`, 2026-10-13. Items B7, D6, D8, part of D9. **These three migrations have not been run.** The items stay unchecked in `todofixes.md` until they are.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| B7 | Nothing stopped a user having two donor profiles or two organizations, or a donor being logged twice on one drive. | New migration adds unique constraints on `donor_profiles.user_id`, `organizations.user_id` and `drive_donations (drive_id, donor_id)`. `/become-donor` sends a user who already has a profile to their card. | `database/migrations/2026_10_13_000001_add_unique_constraints_for_profiles_and_drive_donations.php` (new), `app/Http/Controllers/DonorRegisteredUserController.php` |
| D6 | Columns filtered on every page load had no index. | New migration adds `blood_requests (organization_id, status, priority_confirmed)`, `organizations (verification_status)`, `donation_drives (organization_id, date)` and `(status, date)`. | `database/migrations/2026_10_13_000002_add_filter_indexes.php` (new) |
| D8 | `donor_profiles.verification_status` was a free string while the organization column is an enum. | New migration changes it to an enum of `pending`, `approved`, `rejected`. | `database/migrations/2026_10_13_000003_change_donor_verification_status_to_enum.php` (new) |
| D9 (part) | `db:seed` failed on a second run (duplicate email). | The seeder creates the test user only if it is missing. | `database/seeders/DatabaseSeeder.php` |

Checked:

- `php -l` passes on all three migrations; `php artisan migrate:status` lists all three as Pending.
- Dev database, read-only: 0 users with more than one donor profile, 0 with more than one organization, 0 repeated drive/donor pairs; donor `verification_status` values present are `approved` and `rejected`. So none of the three migrations should hit a conflict here.
- An existing donor posting `/become-donor` again is redirected to `/donors/1` with "You have already submitted a donor card."; profile count 5 before and after.
- Not checked: the migrations themselves (not run), and the seeder (not run).

To apply: `php artisan migrate`. To preview the SQL first without changing anything: `php artisan migrate --pretend`.

Left as is: a rejected donor has no way to re-apply (the guard sends them to their card). The existing `2026_09_18_065719` migration is untouched (A12, B15).

---

## Batch 11: audit entries, login portal check, admin chart

Commit `7a71c77`, 2026-10-13. Items D10, D11, most of C13.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C13 (most) | Seven state-changing actions wrote nothing to the audit log. | `AuditLog::record()` added to: stock dispatch, per-unit stock action, drive status change, posting a blood request, submitting a donor card, user registration and organization registration. In the two registration controllers it is written after login, because `audit_logs.admin_id` cannot be null. | `OrgDC`, `app/Http/Controllers/BloodRequestController.php`, `DonorRegisteredUserController.php`, `Auth/RegisteredUserController.php`, `OrganizationRegisteredUserController.php` |
| D10 | The admin dashboard chart used MySQL-only `DATE_FORMAT`, and `now()->subMonths($i)` could repeat or skip a month on the 29th to 31st. | Months are counted in PHP and anchored to the first of the month. | `app/Http/Controllers/Admin/DashboardController.php` |
| D11 | Signing in on the wrong portal logged the user out but kept the session and CSRF token; `portal` had no validation. | The session is invalidated and the token regenerated; `portal` must be `donor`, `organization`, `admin` or absent. | `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Requests/Auth/LoginRequest.php` |

Checked (rolled-back transaction; 20 audit rows and 10 users before and after):

- Drive status change writes "[Drive Status Updated] Drive "Dug-anona" set to ongoing."
- Posting a request writes "[Request Posted] Request #7 for 2 unit(s) of O+ was posted."
- Submitting a donor card writes "[Donor Card Submitted] ... submitted a donor card for verification."
- Registering writes "[Account Registered] Zz Reg created an account.", with `admin_id` equal to the new user.
- `portal` values `donor`, `organization`, `admin` and none are accepted; `bogus` is rejected.
- A non-admin on the admin tab: "This account does not have administrator access."; not logged in; session id and CSRF token both changed.
- Chart: old and new queries both give `2026-09: 2, 2026-10: 5`. `/admin` returns HTTP 200.
- Not exercised: the audit entries on the two stock-page actions and on organization registration.

Left as is: `OrganizationController::store` has no audit call; it is no longer routed. Ordinary users' actions (posting a request, registering) now show on the admin audit page.

---

## Batch 12: layout and assets

Commit `46e10b0`, 2026-10-13. Items C30, C31, D4, D12, part of D13.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C30 | Home, About and FAQ each loaded the Bootstrap bundle a second time on top of the layout's copy. | The page copies are removed. The FAQ deep-link code waits for `DOMContentLoaded`, since the layout's bundle loads after it. | `resources/views/landingPage/home.blade.php`, `about.blade.php`, `faq.blade.php` |
| C31 | The organization Settings "Save Changes" button used `btn-brand`, a class the organization layout never loads, so it rendered unstyled. | Uses `btn-primary`. | `resources/views/organization/settings.blade.php` |
| D4 | Two organization pages had their scripts inline in the page body. On the stock page the script ran before the "Expiring" drawer existed, so the button did nothing. | Both scripts moved into `@push('scripts')`. | `resources/views/organization/dashboard.blade.php`, `organization/blood-stock.blade.php` |
| D12 | The public drive finder loaded Leaflet from a different CDN with no integrity hash; Chart.js was loaded on every donor and organization page though only the admin dashboard uses it. | Leaflet tags match the rest of the app; Chart.js removed from the donor and organization sidebars. | `resources/views/landingPage/find-drive.blade.php`, `components/landingPage/sidebar.blade.php`, `components/landingPage/orgSidebar.blade.php` |
| D13 (part) | Organization sidebar links carried stale `#anchors` and never highlighted; two stale comments. | Anchors removed, active state added, comments removed. | `components/landingPage/orgSidebar.blade.php`, `components/landingPage/sidebar.blade.php`, `ui/findDonationDrive.blade.php` |

Checked (pages rendered through the app):

- `/`, `/about`, `/faq`, `/find-drive`: HTTP 200, Bootstrap bundle loaded exactly once each.
- `/organization/blood-stock`: the script that looks up the drawer now comes after the drawer markup; Chart.js not loaded; the active sidebar link is "Blood Stock".
- `/organization/dashboard`: HTTP 200; the Leaflet script comes after the map element.
- `/organization/settings`: button class `btn btn-primary fw-bold mt-2`.
- `/admin`: HTTP 200, Chart.js still loaded.
- Browser: the FAQ accordion and `/faq#...` links; the New Drive map on the organization dashboard; the "Expiring" button on the stock page.

Left as is: the auth and landing layouts have no `@stack('scripts')`, so their pages still carry inline scripts.

---

## Batch 13: dead code and docs

Commit `9dca08a`, 2026-10-13. Items D1, D2, part of D14.

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| D1 | Ten views and components were rendered by nothing. | Deleted: `layouts/sidebar`, `requests/create`, `admin/donors/create`, `admin/donors/show`, `auth/registerDonor`, and the components `dropdown`, `dropdown-link`, `nav-link`, `responsive-nav-link`, `landingPage/brand-logo`. | ten files under `resources/views/` |
| D2 | Dead code: a commented-out `dd()` block, commented-out routes, an orphaned docblock, an unused import, two `Route::has()` checks that were always false. | Removed. | `app/Http/Controllers/OrganizationRegisteredUserController.php`, `routes/auth.php`, `app/Http/Controllers/OrganizationController.php`, `app/Http/Controllers/ActivityLogController.php`, `resources/views/auth/login.blade.php` |
| D14 (part) | README said PHP 8.2+ and listed six of twelve models; `.env.example` named the app "Laravel". | README says PHP 8.3+ and lists all twelve models; `APP_NAME=BloodLink`. | `README.md`, `.env.example` |

Checked:

- Before deleting: no reference to any of the ten files in `app`, `routes`, `resources` or `tests`.
- `php artisan view:cache` passes; `route:list` still shows 80 routes.
- 37 pages requested through the app, all HTTP 200: 8 public, 13 donor/requester, 10 organization, 6 admin. This includes `/confirm-password` and `/profile`.

Left as is: the README feature list, admin setup instructions and the SQLite default in `.env.example` wait on decisions (E4, B9, A12).

---

## Batch 14: recent activity and activity log

Commit `8204d17`, 2026-10-13. Raised by the owner; not a numbered item in `todofixes.md`.

| What was wrong | What changed | Files |
|---|---|---|
| The donor dashboard's "Recent Activity" and the Activity Log listed only notifications, that is, things other people did to the account. A user's own actions never appeared, and with no notifications in the database both were empty for everyone. | New `UserActivityFeed::forUser()` builds one list, newest first, from: account created, donor card submitted, blood requests posted, drive donations recorded, and notifications. Both pages use it. | `app/Support/UserActivityFeed.php` (new), `app/Http/Controllers/ActivityLogController.php`, `app/Http/Controllers/DashboardController.php`, `resources/views/ui/dashboard.blade.php` |
| The Activity Log's "Donations" tab could never have an entry: it looked for a notification type that does not exist. | Drive donations recorded for the user are donation entries. | same |
| The bell badge showed the number of recent items (up to 5) and never cleared. | The badge counts unread notifications; opening the Activity Log marks them read. The bell menu lists notifications only. | same |

Checked (real pages for two existing users; notification part inside a rolled-back transaction):

- A requester: Activity Log tabs "All 9, Account 2, Requests 6, Donations 1", with rows such as "Blood request posted - 1 unit(s) of A+ · Rivera Hospital" and "Donation recorded - 3 unit(s) of O+ at Dug-an ta Busseng". Dashboard shows 5 Recent Activity rows. Before this change both were empty.
- A drive donor: tabs "All 2, Account 1, Requests 0, Donations 1".
- After two notifications: bell badge 2, two bell items. After opening the Activity Log: unread 0, badge gone, the two items still listed.
- Notifications in the database after rollback: 0, as before.

Left as is: times are shown in UTC, 8 hours behind Philippine time (see "Found while working" in `todofixes.md`).

---

## Decisions made by the owner, 2026-10-13

- **E1 Stock model:** unit ledger. Drive donations and request dispatch create and consume `blood_units` and `stock_movements`.
- **E2 Donor:** a donor is a user with a donor profile; `users.role` no longer decides it.
- **E3 Deleting a user:** keep their history, with the user reference set to null.
- **E4 Donation history:** build both features (request-linked donations and the "I can help" response flow).

---

## Batch 15: who counts as a donor

Commit `13c11ad`, 2026-10-13. Item B6 (decision E2), part of D9.

| What was wrong | What changed | Files |
|---|---|---|
| Donor search filtered on `role = 'donor'`. Registration always set `requester`, and organization accounts defaulted to `donor`, so the search returned organization accounts and missed real donors. | The search covers every personal account (organization accounts excluded) and lists users who already have a donor profile first. First-time donors with no profile stay findable, because logging their donation is what creates the profile. | `OrgDC` |
| Organization accounts were created with no role and got the database default `donor`. | Created with `role = requester`. | `app/Http/Controllers/OrganizationRegisteredUserController.php` |
| `UserFactory` set no role. | Sets `role = requester`. | `database/factories/UserFactory.php` |

Checked (read-only call as an approved organization; the database has 10 users, 2 organization accounts, 5 with a donor profile):

- `q=gmail`: 7 results, the 4 profiled donors first with their blood types (verified ones ticked), then 3 without a profile; no organization account among them.

Left as is: the `role` column still exists with values `donor`, `requester`, `admin`, and existing accounts keep whatever role they have. The admin user pages still show and edit it.

---

## Batch 16: unit ledger

Commit `059e772`, 2026-10-13. Decision E1; items B12, B13, D3, D15. **Includes one data migration that has not been run.**

Before this batch the stock page wrote unit and movement records, but drive donations and request dispatch only changed the `blood_stock` counter. In the dev database the two had drifted: A+ counter 4 with 3 units, O- 1 with 0, O+ 3 with 0.

| What | What changed | Files |
|---|---|---|
| Drive donations | An attended donation creates one `blood_units` row per unit (source `drive`, the donor if known, expiring 42 days after the drive date) and an `INTAKE` movement, as well as raising the counter. | `OrgDC` (`logDonation`) |
| Request dispatch | Dispatch takes unexpired available units, soonest expiry first, marks them `used`, lowers the counter and writes a `DISPATCH` movement. What can be issued is the number of unexpired units, never more than the counter. | `OrgDC` (`dispatchRequest`) |
| Removing a donation | Deletes the unit records the donation added (that donor's drive units first), lowers the counter and writes an `ADJUST` movement. If the units have already been used it changes nothing and says so. | `OrgDC` (`deleteDonation`) |
| B13 | A discard on the stock page now takes expired units too, soonest-expired first; orders and transfers still take only unexpired ones. The Expiring list includes units past their date, labelled "Expired N days ago". An expired unit can be discarded but not priority-dispatched. | `OrgDC` (`recordDispatch`, `recordUnitAction`, `stock`), `resources/views/organization/blood-stock.blade.php` |
| B12 | A transfer's reference number is never turned into a donor; the audit text names the stored source. | `OrgDC` (`recordIntake`) |
| D3 | Removed the unused manual override (`organization.stock.update`, `updateStock`), which changed the counter with no unit or movement record. | `routes/web.php`, `OrgDC` |
| Backfill | New data migration creates unit records for stock that exists only in the counter, and writes one `ADJUST` movement per blood type explaining it. | `database/migrations/2026_10_13_000004_backfill_blood_units_from_stock_counter.php` (new) |
| D15 | `.zoorules`, `CLAUDE.md` and `TODOaudit.md` now state the unit ledger and the donor definition. | those three files |

Checked (one rolled-back transaction; counter 11, units 6, movements 6, donations 4 before and after):

- Before the backfill, dispatching 2 O+ (counter 3, units 0) is refused: "Not enough O+ stock to dispatch (have 0, need 2)."
- After running the backfill's `up()`: counter equals available units for every blood type.
- Dispatch 2 O+: counter 3 to 1, 2 units `used`, movement "DISPATCH -2 (Request dispatch · req:#1)".
- Log 2 AB+ at a drive dated 2026-09-30: counter 2, 2 units with source `drive` expiring 2026-11-11, movement "INTAKE 2".
- Delete that donation: "Donation record removed and stock adjusted."; counter 0, units 0, movement "ADJUST -2".
- With one B+ unit 3 days past expiry: a hospital order for all B+ is refused; a discard of 1 marks that unit `expired`.
- Priority-dispatching an expired unit: "Unit #1 has expired and can only be discarded."; the stock page lists it as "Expired 2 days ago".
- Transfer intake whose reference equals a real user id: `donor_id` is null.
- After every step the counter matched the available units.

To apply: `php artisan migrate`. Until the backfill runs, stock that came from earlier drive donations cannot be dispatched to a request.

Left as is: backfilled units get 42 days from the migration date, since their real collection dates are unknown. Movement type `ADJUST` is new in the data (the column is a free string).

---

## Batch 17: keep history when a user is deleted (migration written, not yet applied)

Commit `9ed66b6`, 2026-10-13. Decision E3; item B8. **The migration has not been run**, so B8 stays unchecked in `todofixes.md`.

| What was wrong | What changed | Files |
|---|---|---|
| Deleting a user cascaded away their audit entries, their blood requests and their donations. Deleting an organization's user also deleted every request other people had sent to that organization. | New migration makes `audit_logs.admin_id`, `blood_requests.requester_id`, `blood_requests.organization_id` and `donations.donor_id` nullable and switches them from cascade to set-null. | `database/migrations/2026_10_13_000005_keep_history_when_users_are_deleted.php` (new) |
| Request pages and notifications assumed a request always has a requester. | The organization's request list and detail page show "Deleted account"; the four requester notifications are skipped when there is no requester. | `OrgDC`, `resources/views/organization/blood-request-show.blade.php`, `resources/views/organization/blood-requests.blade.php` |

Checked:

- `php -l` passes on the migration; `php artisan migrate:status` lists it as Pending.
- Detail view rendered with the requester set to null in memory: the name cell reads "Deleted account". List row: "— | Deleted account". Notifying a request with no requester is skipped without error.
- The audit pages already used `$log->admin->name ?? '—'`.
- Not checked: the migration itself (not run), and an actual user deletion.

To apply: `php artisan migrate`.

Left as is, by design: deleting a user still removes their own donor profile and organization, and with the organization its stock, units, movements and drives. A request whose organization was deleted stays in the requester's list with the organization shown as "Unknown".

---

## Batch 18: donors responding to requests, and request donations (new feature)

Commit `277c369`, 2026-10-13. Decision E4 (first part) and E5. **Includes a migration that has not been run; recording a donation does not work until it is.**

Design, as agreed with the owner: anyone with a donor profile may respond; the open-requests list shows the need but never the requester; a recorded donation goes into stock and the request is still dispatched the normal way.

| Step | What was built | Files |
|---|---|---|
| Donors browse and respond | `/requests` is rebuilt in the donor layout as "Open Blood Requests": blood type, units, urgency, hospital, city, needed-by date and the handling organization. "I can help" saves a response; "Withdraw my offer" removes it. A user with no donor card is pointed to Become a Donor. A donor sidebar link "Help a Request" leads to it. | `app/Http/Controllers/BloodRequestController.php` (`index`, `respond`, `withdraw`), `resources/views/requests/index.blade.php`, `resources/views/components/landingPage/sidebar.blade.php`, `routes/web.php` |
| Organization reviews | The request detail page lists "Donors Who Offered to Help" with blood type and a verified tick, and Confirm / Decline buttons. The donor is notified either way. | `app/Http/Controllers/Organization/RequestResponseController.php` (new), `app/Notifications/DonorResponseUpdated.php` (new), `resources/views/organization/blood-request-show.blade.php`, `OrgDC` (`showRequest` loads the responses) |
| Organization records the donation | For a confirmed donor: blood type and units (1 to 10). Saves a `donations` row linked to the request and donor, creates the unit records, raises the counter, writes an `INTAKE` movement, marks the donor verified (their recorded blood type is left alone), writes an audit entry and notifies the donor. One donation per donor per request. | `RequestResponseController::storeDonation`, `app/Models/Donation.php` |
| Schema | `donations` gains `blood_type` and `units`; `responses` gets a unique (request, donor) pair. | `database/migrations/2026_10_13_000006_add_request_donation_fields_and_unique_responses.php` (new) |
| Activity | Request donations and response notifications appear in Recent Activity and the Activity Log under Donations. | `app/Support/UserActivityFeed.php` |

New routes (83 in total): `requests.respond`, `requests.withdraw`, `organization.requests.responses.update`, `organization.requests.responses.donation`.

Checked (one rolled-back transaction; 0 responses, 0 donations, 21 audit rows, 0 notifications before and after):

- `/requests` as a donor: HTTP 200, 6 request cards, 6 "I can help" buttons; the requester's name and email do not appear in the page.
- As a user with no donor card: no "I can help" buttons, and the prompt to become a donor.
- The requester responding to their own request: "You cannot respond to your own request." A user with no donor card: redirected to `/become-donor`.
- Donor responds: thank-you message; responding again: "You have already responded to this request." The page then shows "You offered to help" with a Withdraw button.
- Organization detail page lists the donor with a Confirm button. Recording a donation before confirming is refused.
- Organization confirms: the donor gets one notification, "The blood bank confirmed you as a donor. Please arrange your visit with them." The page then offers the Record donation form.
- A response used with a different request: HTTP 404.
- Donor withdraws: the response is removed.
- **Not checked: recording a donation.** It writes `donations.blood_type` and `units`, which do not exist until migration `000006` is run.

To apply: `php artisan migrate`.

Still to do for E4: the Donation History and Profile pages (C1, C2) still show invented data, and the README feature list is unchanged.

---

## Migrations applied by the owner, 2026-10-13

All six `2026_10_13_*` migrations have run. Verified afterwards:

- B7: unique indexes on `donor_profiles.user_id`, `organizations.user_id`, `drive_donations (drive_id, donor_id)`, `responses (blood_request_id, donor_id)`. The database refuses a second donor profile for one user.
- D6: indexes `blood_requests (organization_id, status, priority_confirmed)`, `organizations (verification_status)`, `donation_drives (organization_id, date)` and `(status, date)`.
- D8: `donor_profiles.verification_status` is `enum('pending','approved','rejected')`.
- B8: `audit_logs.admin_id`, `blood_requests.requester_id`, `blood_requests.organization_id` and `donations.donor_id` are `SET NULL`. Deleting a test user (rolled back) kept their request and audit entry with the reference null.
- Ledger: after the backfill (3 ADJUST movements), the counter equals the available units for every blood type (11 units).
- Batch 18, the step that could not be tested before: recording a request donation (rolled back) gives "Donation recorded: 2 unit(s) of O+ added to stock."; O+ 3 to 5; movement "INTAKE 2 (request donation · req:#1)"; donor status `approved`. Recording it again is refused, and the donor can no longer withdraw. The request detail page shows "Donations Made for This Request (1)" (C7).

---

## Batch 19: donation history and profile pages

Commit `06f8a6c`, 2026-10-13. Items C1, C2, A11, part of C9 (decision E4, second part).

| Item | What was wrong | What changed | Files |
|---|---|---|---|
| C1 | Donation History showed the same three invented donations to every user, with invented batch numbers, coordinators and certificates. | Served by a controller with the user's real donations: attended drive donations and donations made for a request. Fields nothing records were removed (donation type, volume, batch, next eligible date, certificate, coordinator, email, status filter, progress timeline). An empty state explains when donations appear. | `app/Support/UserDonationHistory.php` (new), `app/Http/Controllers/DonorPageController.php` (new), `routes/web.php`, `resources/views/ui/donation-history.blade.php` |
| C2 | The profile page showed an invented donation list, "Verified Donor" for everyone, blood type "A+" for everyone, and a fixed next-donation date. | Blood type and badge come from the donor card; the list is the user's real donations (latest five, with a link to the rest); the eligibility box shows the last donation date on record. | `resources/views/ui/profile.blade.php`, `DonorPageController` |
| A11 | The profile Edit button did nothing (its script looked up a missing element), the form sent PUT to a PATCH route, and phone and city were discarded. | The button works, the form sends PATCH, phone and city are saved, and saving returns to the donor profile with "Profile updated." Blood type is not editable there. | `resources/views/ui/profile.blade.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `app/Http/Controllers/ProfileController.php` |

Checked (real pages; writes inside a rolled-back transaction):

- Donation History for a donor with one drive donation: HTTP 200, 1 card ("Dug-anona A+ Dug-an · Panabo City · Donation ID: DRV-0003"); the invented name is gone.
- A user with no donations: "No donations recorded yet".
- With a request donation added: 2 cards, newest "Donation for a blood request O+".
- Profile for a user with no donor card: blood type "-", no Verified badge; no hardcoded "Oct 24, 2026".
- Edit form: method PATCH, no blood type field, no lookup of the missing button id.
- Saving phone "0917 000 1111" and city "Panabo City": redirect to `/ui/profile`, both stored.
- Browser: click Edit on the profile page and confirm the dialog opens.

Left as is: the reminder "You can donate again after 45 days" on the profile page, which disagrees with "3 months" on the public drive finder. `/ui/donation-history` and `/ui/profile` no longer use `Route::view`.

---

## Batch 20: owner decisions on small items (rules and forms)

Commit `2198c8f`, 2026-10-13. Items A7, C9, D7, E6, E7, part of C32. (An earlier small commit, `50b4fe9`, updated the README feature list and closed C13.)

| Item | Decision | What changed | Files |
|---|---|---|---|
| A7 | Remove "Clinic" | Removed from the organization form and its validation rule, so it can no longer reach the database and crash. | `resources/views/auth/registerOrganization.blade.php`, `app/Http/Controllers/OrganizationRegisteredUserController.php` |
| C9 | Remove the organization email field | Field and rule removed; it was validated and then discarded. | same two files |
| D7 | Drop the email-verified check | The `verified` middleware is removed from the dashboard route; it did nothing because verification is off in the User model. | `routes/web.php` |
| E6 | Protect the last admin | An admin cannot demote themselves; the last admin cannot be demoted or deleted. The admin user pages show the reason. | `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users/show.blade.php`, `resources/views/admin/users/index.blade.php` |
| E7 | Keep a donor's recorded blood type | Logging a drive donation sets the blood type only when the donor has no card yet. | `OrgDC` (`logDonation`) |
| C32 (part) | Remove social login buttons | Google and Facebook buttons and the divider removed from the login page. Other dead links stay, at the owner's request. | `resources/views/auth/login.blade.php` |
| Wording | 2 months between donations | Profile page and public drive finder both say 2 months. | `resources/views/ui/profile.blade.php`, `resources/views/landingPage/find-drive.blade.php` |

Checked (writes inside a rolled-back transaction; 10 users, 1 admin, 4 drive donations before and after):

- Organization form: no Clinic option, no organization email field; `clinic` fails validation.
- Login page: no social buttons. Dashboard route has no `verified` middleware and returns 200.
- Admin demotes self: "You cannot remove your own administrator role." Another admin demoting or deleting the only admin: refused. Demoting one of two admins: allowed.
- A donor card saying O+ stays O+ after staff log an AB- donation; a donor with no card gets one with the logged type and status approved.

---

## Batch 21: first admin, and tests that run

Commit `72ca6ff`, 2026-10-13. Items A12, B9, B15, D14.

| Item | Decision | What changed | Files |
|---|---|---|---|
| B9 | Artisan command | `php artisan bloodlink:make-admin <email>` gives an existing account the administrator role. | `routes/console.php`, `README.md` |
| A12 | Test against MySQL | Tests use a separate MySQL database, `bloodlink_test`. `tests/TestCase.php` refuses to start unless the configured database name ends in `_test`, so a stale config cache cannot point the tests (which wipe their database) at real data. The old MySQL-only migration is not edited. | `phpunit.xml`, `tests/TestCase.php`, `README.md`, `CLAUDE.md` |
| D14 | | README documents the admin command and how to run tests; `.env.example` is set up for MySQL. | `README.md`, `.env.example` |
| B15 | Closed without a code change | The old migration can only lose data on a database that already held requests before it ran. On an empty database it is harmless: the test run builds all 29 migrations from scratch. | none |

Checked:

- `php artisan test`: 25 tests, 25 passed. This is the first time the suite has run in this project.
- The run created the `bloodlink_test` database automatically (21 tables, 29 migrations, 0 users). The dev database was not touched: 10 users, 7 requests, 23 audit rows, 11 units.
- `bloodlink:make-admin` with an unknown email: error, exit code 1. With the existing admin's email: "already an administrator", exit code 0.
- Not run: promoting a real non-admin account, and the guard's refusal path (running the suite against a non-test database on purpose was not worth the risk).

---

## Batch 22: account settings page

Commit `bb5c0ce`, 2026-10-13. Item C28.

| What was wrong | What changed | Files |
|---|---|---|
| `/profile` (change password, delete account) was built with Tailwind classes, which the project never compiles, so it rendered unstyled, and nothing linked to it. | Rebuilt as "Account Settings" in the donor layout with Bootstrap: account details (name, email, phone, city), change password, delete account. The donor sidebar's Settings entry opens it. | `resources/views/profile/edit.blade.php`, `resources/views/components/landingPage/sidebar.blade.php` |
| Leftover Tailwind-based files had no other use. | Deleted: `profile/partials/*`, `layouts/app.blade.php`, `layouts/navigation.blade.php`, `app/View/Components/AppLayout.php`, the components `application-logo`, `danger-button`, `input-label`, `modal`, `primary-button`, `secondary-button`, `text-input`, and `tailwind.config.js`. Each was checked for references first. | those files |

Checked:

- `/profile` returns HTTP 200 inside the donor layout, with the three forms; the sidebar links to it.
- `php artisan test`: 25 of 25 pass, including profile update, password update and account deletion.
- `php artisan view:cache` passes.
- Browser: change a password and confirm the green message; the delete form asks for confirmation.

Left as is: `@tailwindcss/vite` is still listed in `package.json`. Organization and admin accounts reach this page only by URL, and it uses the donor sidebar.

---

## Batch 23: live figures on the landing pages

Commit `7b9b6a6`, 2026-10-13. Item C4.

| What was wrong | What changed | Files |
|---|---|---|
| The home and about pages showed invented totals (25,000 units, 15,000 lives saved, 120 drives, 1,000 volunteers; 50 hospitals, 12,000 donors, 40 cities, 6 years). | A controller supplies real totals. Home: units donated, lives helped (units x 3, the donor dashboard's estimate), blood drives, registered donors. About: verified organizations, registered donors, cities served, blood drives. "Volunteers" and "Years of Impact" had no data behind them and were replaced. The "+" after each number is gone. | `app/Http/Controllers/LandingPageController.php` (new), `routes/web.php`, `resources/views/landingPage/home.blade.php`, `resources/views/landingPage/about.blade.php` |
| The "Supply pulse" chart and the "Urgent! O- Critical supply" note were fixed text. | The chart shows real units in stock per blood type across verified organizations: none is Critical, fewer than 5 is Low, otherwise Stable. The note names the type with the least stock, and is hidden when nothing is short. | same |

Checked (pages rendered as a guest, compared with the database):

- Home: "Units of Blood Donated 6, Lives Helped (est.) 18, Blood Drives 3, Registered Donors 5". Database: 6 attended drive units, 0 request donation units, 3 drives, 5 donor profiles.
- About: "Verified Organizations 2, Registered Donors 5, Cities Served 1, Blood Drives 3".
- Supply: O+ 3 Low, O- 1 Low, A+ 4 Low, A- 0 Critical, B+ 2 Low, B- 1 Low, AB+ 0 Critical, AB- 0 Critical, matching `blood_stock`. Sticky note: "A- Out of stock".
- None of the old figures remain.

Left as is: other marketing copy and testimonials on the landing pages are unchanged.

---

## Batch 24: times shown in Philippine time

Commit `215e5c2`, 2026-10-13. Raised during the activity-log work; owner chose "display in Philippine time".

| What was wrong | What changed | Files |
|---|---|---|
| The app stores and showed times in UTC, 8 hours behind the Philippines (3:41 PM showed as 7:41 AM). | Storage stays UTC. A new setting, `app.display_timezone` (default `Asia/Manila`, override with `APP_DISPLAY_TIMEZONE`), and a Carbon macro `->toDisplay()` convert a timestamp when it is printed. Applied to the nine places that print a stored timestamp. | `config/app.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/ActivityLogController.php`, `app/Http/Controllers/BloodRequestController.php`, and the views `admin/audit/index`, `admin/users/index`, `admin/users/show`, `organization/blood-request-show`, `organization/blood-requests`, `organization/donation-drive-show` |

Checked:

- A request stored as "Oct 13, 2026 7:41 AM" UTC is shown as "Oct 13, 2026 3:41 PM"; the stored value is unchanged.
- The Activity Log's first row reads "Oct 13, 2026 · 3:41 PM".
- `php artisan test`: 25 of 25 pass. `php artisan view:cache` passes.

Left as is: "x minutes ago" style times were already correct. Drive start and end times are entered as local times and are not converted. Anything computed from `now()` (for example "today" in expiry checks, or the date stamped on a recorded donation) still uses the UTC day, so between midnight and 8 AM Philippine time it is the previous day.

---

## Where the list stands, 2026-10-13

79 of 81 items in `plans/todofixes.md` are closed. Two remain open, both optional:

- **D9:** no sample data is seeded, there are no factories beyond `UserFactory`, and no tests cover the organization or admin flows.
- **D13:** an empty avatar image on the donor dashboard, and FAQ wording that mentions a "High" urgency and donors being notified.

---

## Batch 25: workflow tests and last view leftovers

Commit `b0d1d8a`, 2026-10-13. Item D13, most of D9.

| Item | What changed | Files |
|---|---|---|
| D9 (most) | 15 feature tests for the flows fixed and built in this log, so they are checked on every run instead of by hand. | `tests/Feature/BloodLinkWorkflowTest.php` (new) |
| D13 | The donor dashboard's empty `<img src="">` is replaced by the user's initial. The FAQ answer about response time no longer mentions a "High" urgency (the values are low, medium, critical) or donors being notified automatically. | `resources/views/ui/dashboard.blade.php`, `resources/views/landingPage/faq.blade.php` |

What the new tests cover:

- Access: `/admin` is refused to non-admins; an unapproved organization is refused the organization portal; a donor card is visible only to its owner and admins; the last admin cannot be demoted.
- Requests: a request can be posted to an approved organization and lands on My Requests; an unapproved organization is rejected.
- Dispatch and the ledger: dispatch is refused until priority is confirmed, then consumes units, lowers the counter, writes a DISPATCH movement and sends exactly one priority notification; short stock puts the request on hold; one organization cannot act on another's request.
- Drives: logging and then removing a donation leaves units and counter at zero with two movements; a logged donation does not overwrite a recorded blood type.
- Donor responses: the open-requests page never shows the requester; only users with a donor card can respond, and only once; a confirmed donor's donation goes into stock and verifies them, and cannot be recorded twice or before confirmation.
- History: deleting a user keeps their blood requests with the requester set to null.

Checked:

- `php artisan test`: 40 tests, 40 passed (25 existing, 15 new), against `bloodlink_test`.
- `php artisan view:cache` passes.

Left as is: `db:seed` still creates only one test user, and there are no model factories beyond `UserFactory` (the new tests create their records directly).

---

## Where the list stands, 2026-10-13 (updated)

80 of 81 items in `plans/todofixes.md` are closed. The one left open is D9, and only its optional part: sample data for `db:seed` and extra model factories.

---

## Batch 26: leftovers from "Found while working"

Commit `ec53404`, 2026-10-13. Not numbered items; these were noted during earlier batches and left unfixed.

| What was wrong | What changed | Files |
|---|---|---|
| The forgot-password, reset-password, confirm-password and verify-email pages use 27 Bootstrap Icons between them, but the guest layout never loaded the icon font, so none showed. | The guest layout loads the same icon stylesheet as the sidebars. | `resources/views/layouts/guest.blade.php` |
| Day-based logic ran on the UTC date, so from midnight to 8 AM Philippine time "today" was yesterday: expiry checks, upcoming drives, the 42-day unit expiry, the date on a recorded donation, and the "today" validation rules. | New Carbon macro `now()->localDate()` gives the Philippine calendar date; all 14 day-based uses and the three validation rules use it. | `app/Providers/AppServiceProvider.php`, `OrgDC`, `app/Http/Controllers/Organization/RequestResponseController.php`, `app/Http/Controllers/DashboardController.php`, `app/Http/Controllers/BloodRequestController.php`, `app/Models/DonationDrive.php`, three organization views |
| A donor whose card was rejected had no way to apply again. | Submitting the donor form again replaces a rejected card (new blood type and document, status back to pending, rejection note cleared). A pending or approved card still cannot be duplicated. The rejected card page has a "Submit a new donor card" button. | `app/Http/Controllers/DonorRegisteredUserController.php`, `resources/views/donors/show.blade.php` |
| The admin organizations page counted expired and fulfilled requests as "awaiting priority". | Counts open requests only. | `app/Http/Controllers/OrganizationController.php` |
| The admin audit page said "No actions logged yet" when a filter matched nothing. | Says "No actions match these filters" when a search or action filter is set. | `resources/views/admin/audit/index.blade.php` |
| Dead code. | Removed: the unrouted `OrganizationController::create` and `store`, a stale comment in `BloodRequestController`, the unused `viewDrive` function, and the unreachable "Unverified" badge on the admin donors page. | `app/Http/Controllers/OrganizationController.php`, `app/Http/Controllers/BloodRequestController.php`, `resources/views/ui/findDonationDrive.blade.php`, `resources/views/admin/donors/index.blade.php` |

Checked:

- `php artisan test`: 42 tests, 42 passed. Two are new: a rejected donor can resubmit while a pending one cannot duplicate, and the admin page counts only open requests.
- `now()->localDate()`: at 20:30 UTC on Oct 13 it returns Oct 14, the Philippine date.
- `/forgot-password` loads the icon stylesheet. The audit page with a non-matching search shows the new text.
- 14 pages that use the date logic or were edited all return HTTP 200.
- Browser: confirm the icons appear on the forgot-password page.

Still open, each needing the owner's call: an overdue request that nobody has marked expired can still be dispatched; `db:seed` has no sample data; the dead links the owner chose to keep; drives without coordinates are missing from the public finder; nothing expires requests or units automatically; `@tailwindcss/vite` remains in `package.json`; the auth and landing layouts have no `@stack('scripts')`.

---

## Batch 27: remaining calls, made by Claude at the owner's request

Commit `05cd3ef`, 2026-10-13. Closes D9. The owner asked Claude to decide the remaining open questions.

| Question | Call | What changed | Files |
|---|---|---|---|
| Should an overdue request still be dispatchable? | Yes, no change. | A late delivery may still be wanted, and staff already have "Mark as Expired". | none |
| Demo data for presentations (D9) | Add it, opt-in. | `DemoSeeder` creates an approved blood bank, three donors, a requester, stock through the ledger, three drives (one finished with two donations, one upcoming without coordinates) and three requests in different states. It is never run by `db:seed` on its own, and does nothing if the demo organization already exists. All accounts end in `@bloodlink.demo` with the password `password`. No admin is created; use `bloodlink:make-admin`. | `database/seeders/DemoSeeder.php` (new), `README.md` |
| Drives without map coordinates on the public finder | List them without a pin. | The finder lists every upcoming drive; those without coordinates say "Not shown on the map" and are left out of distance searches. | `app/Http/Controllers/DonationDriveController.php`, `resources/views/landingPage/find-drive.blade.php` |
| Automatic expiry | Units only. | `php artisan bloodlink:expire-units` marks available units past their expiry date as expired, lowers the counter and writes a DISCARD movement. Scheduled daily at 00:10 Philippine time. Requests are still expired by hand, consistent with the first call. | `routes/console.php`, `README.md` |
| Dead links the owner chose to keep | Keep them. | Only the admin sidebar's Settings entry changed: it opens Account Settings. | `resources/views/components/landingPage/adminSidebar.blade.php` |
| Layouts without a scripts stack | Add it. | The auth and landing layouts now have `@stack('scripts')`. | `resources/views/layouts/guest.blade.php`, `resources/views/components/landingPage/navigationAndFooter.blade.php` |

Checked:

- `php artisan test`: 45 tests, 45 passed. Three are new:
  - the expiry command takes 2 expired units out of 3, lowers the counter to 1, writes one DISCARD movement, and a second run changes nothing;
  - the public finder shows a mapped and an unmapped upcoming drive and hides cancelled and past ones;
  - the demo seeder leaves the counter equal to the available units for every blood type, creates 3 drives and 3 requests, adds nothing on a second run, and its organization and donor pages load.
- `php artisan schedule:list` shows `bloodlink:expire-units` daily (16:10 UTC, which is 00:10 in the Philippines).
- Neither the demo seeder nor the expiry command was run against the dev database; both were run only in the test database. The dev database has no expired units waiting.
- The admin sidebar's Settings entry links to `/profile`.

Left as is: the scheduler has to be running for the daily expiry to happen on its own (`php artisan schedule:work`, or a scheduled task calling `php artisan schedule:run`). `@tailwindcss/vite` is still in `package.json`.

---

## Where the list stands, 2026-10-13 (final)

All 81 items in `plans/todofixes.md` are closed. The test suite has 45 tests, all passing.

---

## Batch 28: schema traceability and the current EERD

Commits `10e619e` and the one after it, 2026-10-14, on branch `feat/schema-traceability`. Done after the checklist closed, at the owner's request to improve the database before drawing the EERD. **The migration has not been run on the dev database.**

| What was weak | What changed | Files |
|---|---|---|
| A blood unit did not record where it came from or which request it went to, so removing a drive donation had to guess which units to delete. | `blood_units` gains `drive_donation_id`, `donation_id` and `dispatched_request_id`. Logging, removing and dispatching set and use them. | migration `2026_10_14_000001`, `OrgDC`, `Organization/RequestResponseController.php`, `app/Models/BloodUnit.php` |
| `stock_movements` hid its links in text ("req:#1") and `type` was a free string. | `type` is an enum (`INTAKE`, `DISPATCH`, `DISCARD`, `ADJUST`); `blood_request_id` and `drive_id` are real foreign keys. `reference` stays as the readable reason. | same migration, `app/Models/StockMovement.php` |
| `blood_requests.status` allowed null, and a dispatched request recorded neither when nor by whom. | `status` is NOT NULL; `dispatched_at` and `dispatched_by` are recorded. | same migration, `OrgDC`, `app/Models/BloodRequest.php` |
| Deleting a donor deleted their responses, unlike requests and donations. | `responses.donor_id` is nullable with set-null; the request page shows "Account deleted". | same migration, `resources/views/organization/blood-request-show.blade.php` |
| `users.role` defaulted to `donor`, which no longer means anything. | Defaults to `requester`. | same migration |
| A dozen ERD drafts, none matching the database. | `plans/EERD-current.md`: the overlapping, partial User specialization; a full ER diagram; every relationship with its cardinality and delete rule; constraints; normalization notes. | `plans/EERD-current.md` (new), `CLAUDE.md` |

Checked:

- `php artisan test`: 47 tests, 47 passed, on a test database built from every migration including the new one. New assertions: dispatched units carry the request id and the request records who dispatched it and when; drive and request donations stamp their units; removing a drive donation removes exactly its units; a deleted donor's response is kept; a raw insert into `users` gets the `requester` role.
- The EERD document was compared with the migrated test database by script: 13 entities with no column differences, and all 25 foreign keys present with the right delete rule.
- Not checked: the Mermaid diagrams were not rendered, and the migration has not been run on the dev database (which currently holds only `INTAKE` and `ADJUST` movement types and no null statuses, so it should apply cleanly).

To apply: `php artisan migrate`. Until then, logging a drive donation or dispatching a request on the dev database fails, because the code writes the new columns.

Left as is: the two donation tables (`drive_donations`, `donations`) are still separate; unifying them is recorded in the EERD as a proposal.

---

## Batch 29: one account type per account

Commit `73299ea`, 2026-10-14, on branch `feat/schema-traceability`. Owner's decision, reversing the earlier "overlapping" rule: an account is exactly one of admin, organization account or member, and only a member can be a donor or post a request.

| What | What changed | Files |
|---|---|---|
| The rule itself | `User::isAdmin()`, `isOrganizationAccount()`, `isMember()`, `accountType()`. | `app/Models/User.php` |
| Donor and requester pages | New `member` middleware on the dashboard, `/ui/*`, `/requests*` and `/become-donor`. Admins are sent to the admin dashboard; organization accounts to their dashboard, or to their status page if not yet approved. | `app/Http/Middleware/EnsureMemberAccount.php` (new), `bootstrap/app.php`, `routes/web.php` |
| Login | The donor tab rejects admin and organization accounts and names the tab to use. | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` |
| Sidebars | "Back to main app" removed from the admin and organization sidebars; their Profile links (which led to the donor profile) removed; the organization sidebar gains Account Settings. | `resources/views/components/landingPage/adminSidebar.blade.php`, `orgSidebar.blade.php` |
| Account settings | `/profile` renders in the layout of the account's own portal. The last admin cannot delete their own account. | `app/Http/Controllers/ProfileController.php`, `resources/views/profile/edit.blade.php` |
| Becoming an admin | Refused for an account that has a donor card or manages an organization, from the admin Users page and from `bloodlink:make-admin`. | `app/Http/Controllers/Admin/UserController.php`, `routes/console.php` |
| Donor handling | Donor search leaves out admins as well as organization accounts; logging a drive donation rejects a non-member as the donor. | `OrgDC` |
| Documents | EERD sections 1 and 6 redrawn as two levels: USERS (disjoint, total) into ADMIN, ORGANIZATION ACCOUNT, MEMBER; MEMBER (partial) into DONOR. `.zoorules` and `CLAUDE.md` state the new rule. | `plans/EERD-current.md`, `.zoorules`, `CLAUDE.md` |

Existing data, changed with the owner's approval (dev database only):

- Deleted the donor card of `admin@example.com` (card #1, O+, approved, no donations). The admin account is unchanged.
- Deleted blood request #1, posted on Sep 30 by the organization account `goodshepherd@gmail.com` (1 unit of A+, status fulfilled, no responses, donations, issued units or movements attached), and its uploaded document file.
- After this, no admin has a donor card or organization, and no organization account has a donor card or posted requests.

Checked:

- `php artisan test`: 53 tests, 53 passed. Six are new: admin and organization accounts are redirected from seven member pages; an organization account cannot post a request or submit a donor card; the donor login tab turns both away; only a plain member can be made an admin (page and command); a non-member cannot be logged as a donor or found by donor search; account settings open in all three layouts and the last admin cannot delete themselves.
- Not checked in a browser.

Limit: MySQL cannot enforce this rule across tables. It is enforced in the application only, and the EERD says so.

---

## Batch 30: member-side interface fixes

Commit `7d76977`, 2026-10-14, on branch `fix/member-ui-polish`. Requested by the owner from screenshots of the donor and requester pages.

| Request | What changed | Files |
|---|---|---|
| "File a Request" in the map popup had blue text on a dark red button. | Leaflet colours every link in a popup blue. A more specific rule keeps this button's text white. | `resources/views/ui/request-donation.blade.php` |
| Statistics for both sides on the dashboard. | A second row of cards for the requester side (requests posted, pending, awaiting stock, fulfilled), with a label over each row and a link to the full page. | `app/Http/Controllers/DashboardController.php`, `resources/views/ui/dashboard.blade.php` |
| The heart in the dashboard's bottom banner looked wrong. | Its circle had no styles outside a stat card, so the icon sat loose. It now has its own round, centred style. | `resources/views/ui/dashboard.blade.php` |
| The dashboard's avatar should match the profile page's. | The dashboard uses the same avatar style as the profile banner. | `resources/views/ui/dashboard.blade.php` |
| The profile page should not scroll. | On a desktop-sized window the page fills one screen and the donation list scrolls inside its own panel (it now lists every donation). Smaller windows scroll normally. | `resources/views/ui/profile.blade.php` |
| Account Settings should be compact. | Rebuilt: a slim heading, account details and change password side by side, and delete account as one row. | `resources/views/profile/edit.blade.php` |
| Revamp the donor card page and stop it saying "Laravel". | Rebuilt inside the portal layout (donor layout for the owner, admin layout for an admin) as a card with the avatar, blood type, status and dates. `APP_NAME` in `.env` is now `BloodLink`, and the guest layout's fallback title too. | `resources/views/donors/show.blade.php`, `app/Http/Controllers/DonorRegisteredUserController.php`, `resources/views/layouts/guest.blade.php`, `.env` (not in git) |
| Are requesters and donors notified? | Yes, except for one gap that is now closed: a donor is notified when their drive donation is logged. | `app/Notifications/DriveDonationRecorded.php` (new), `OrgDC`, `app/Support/UserActivityFeed.php` |

Notifications sent to members:

- Requester: priority confirmed; awaiting stock; dispatched; expired.
- Donor: card approved; card rejected; offer confirmed; offer declined; request donation recorded; drive donation recorded.

Checked:

- `php artisan test`: 53 tests, 53 passed, including a new assertion that logging a drive donation sends the donor one notification.
- Dashboard for a real member shows "Requests Posted 6, Pending 5, Awaiting Stock 0, Fulfilled 1", matching the database (5 open, 1 fulfilled).
- Donor card page renders in the donor layout for its owner and in the admin layout for an admin; no "Laravel" on it.
- Account Settings, the profile page and the request page return HTTP 200 with the new markup.
- Not checked: how any of this looks. The colours, spacing and the one-screen fit need a look in the browser.

Note: `.env` is not tracked by git, so the other developer must set `APP_NAME=BloodLink` in theirs.

---

## Batch 31: member dashboard redesign

Commit `612d972`, 2026-10-14, on branch `fix/member-ui-polish`. The owner supplied three reference dashboard designs and asked for one to be applied to the member dashboard.

Chosen: the second reference (white compact KPI tiles in a 3 x 2 grid, a main panel with a Recent Activity feed beside it, and a small stacked-bar card). It is built around a few headline numbers and an activity feed, which is what a member has. The other two are chart-led and need time-series data a single member does not have; they are kept for the organization and admin dashboards.

| What | What changed | Files |
|---|---|---|
| Header | The tall maroon banner is replaced by a slim header: avatar, greeting, "Find a drive", "Request blood", and the notification bell. | `resources/views/ui/dashboard.blade.php` |
| KPI tiles | Six tiles in two rows of three: total donations (with units given), lives potentially saved, days since last donation (with the date), donor status with a meter to the next status, open requests (pending and awaiting stock), requests fulfilled (of the total posted). Tiles that lead somewhere are links. | `resources/views/ui/dashboard.blade.php`, `app/Http/Controllers/DashboardController.php` |
| Requests by status | A single stacked bar with a labelled legend and counts, in the right column under Recent Activity. | same |
| Map | Opens on the drives themselves; it used to open on Cebu City regardless of where the drives are. "Your location" is pinned only when the browser shares a real location; it used to pin Cebu City as a fallback. The "~" distance placeholder is removed. | same |

What is deliberately not shown: percentage changes and sparklines. The reference design has them, but BloodLink has no period-over-period data for a single member, so none were invented. "Days since last donation" shows a dash when there is no donation on record; it used to show 0.

Checked:

- Status colours validated with the dataviz validator against the white card surface: `#B87A00` pending, `#2C6BA6` awaiting stock, `#2F7B4C` fulfilled, `#8A5FA8` expired. All checks pass (lightness band, chroma floor, colour-blind separation, normal-vision floor, contrast).
- Rendered for a real member and screenshotted in headless Edge at 1500 px wide: six tiles in two rows, map with the drive pinned, activity feed and requests card stacked on the right, no overlaps.
- Values match the database for that member: 1 donation, 3 units, 5 open and 1 fulfilled of 6 requests.
- `php artisan test`: 53 tests, 53 passed.
- Not checked: narrow and phone widths, and the notification dropdown when open.

---

## Batch 32: drive details page fits one screen

Commit `0545b7c`, 2026-10-14, on branch `fix/member-ui-polish`.

| What was wrong | What changed | Files |
|---|---|---|
| The drive details page needed scrolling to reach the bottom banner. | On a desktop-sized window the page fills exactly one screen: the hero image strip is shorter, "About This Drive" and "Blood Types Needed" sit side by side, the map takes whatever height is spare, and a long description scrolls inside its own panel. Smaller windows scroll normally. | `resources/views/ui/donationDriveDetails.blade.php` |

Checked: rendered for a real member and screenshotted in headless Edge at 1640 x 870; the bottom banner and the full eligibility list are visible without scrolling. `php artisan view:cache` passes.

Noted, not changed: the "Sign-up Coming Soon" button is still disabled; there is no drive sign-up. Drives 1 and 2 in the dev database are past their dates (Sep 30 and Oct 6) and still have status `upcoming`, because nothing changes a drive's status automatically.

---

## Batch 33: drive sign-up and automatic drive status

2026-10-14, on branch `feature/drive-signups`. A new feature, not a fix. Migration `2026_10_14_000002_create_drive_signups_table` was run on the dev database at the owner's request.

| What | How it works | Files |
|---|---|---|
| Sign-up | Any member can sign up for a drive from its details page and cancel until the drive starts. A donor card is not needed. One sign-up per member per drive; an optional limit per drive (`max_signups`) is set when the drive is posted. The finder marks drives the member is signed up for, and the sign-up shows in their activity. | `app/Http/Controllers/DriveSignupController.php`, `app/Models/DriveSignup.php`, `app/Models/DonationDrive.php`, `app/Http/Controllers/DonationDriveController.php`, `resources/views/ui/donationDriveDetails.blade.php`, `resources/views/ui/findDonationDrive.blade.php`, `app/Support/UserActivityFeed.php`, `routes/web.php` |
| Organization side | The drive page lists who signed up, with the blood type on their card if they have one. "Log donation" on a row fills the existing log form with that member. Each sign-up shows Expected, Attended or No-show; the last two are read from the logged donations, not stored. Setting a drive to Cancelled notifies everyone signed up; a drive with sign-ups cannot be deleted. | `app/Http/Controllers/Organization/DashboardController.php`, `resources/views/organization/donation-drive-show.blade.php`, `resources/views/organization/donation-drive.blade.php`, `app/Notifications/DriveCancelled.php` |
| Automatic status | `bloodlink:update-drives`, scheduled daily at 00:05 Philippine time: a drive becomes ongoing on its date and completed from the day after; cancelled drives are left alone. The same job reminds members signed up for a drive happening tomorrow, once each. | `routes/console.php`, `app/Notifications/DriveReminder.php` |
| Schema | New table `drive_signups` (`drive_id`, `user_id`, `status` signed_up or cancelled, `reminded_at`; unique on drive and user; both keys cascade). New nullable column `donation_drives.max_signups`. | `database/migrations/2026_10_14_000002_create_drive_signups_table.php`, `plans/EERD-current.md` |

Checked:

- `php artisan test`: 58 tests, 58 passed. Five new tests cover sign-up and cancel without a donor card, refusal when the drive is full, started or cancelled or the account is not a member, the organization's list and cancel notification, attended and no-show outcomes, and the daily command (run twice: statuses correct, one reminder).
- The command was run once on the dev database: drives 1 and 2 (Sep 30, Oct 6) went from upcoming to completed, drive 3 (Oct 14) to ongoing.
- Not checked in a browser: the sign-up button and the organization's sign-up table as rendered, and whether the drive details page still fits one screen with the new banner text.

Left as it was: donations can still be logged on a completed drive, so staff can enter late paperwork. "Back to results" on the drive page now always goes to the drive finder; it used to go to the previous page, which after signing up would have been the same page.

---

## Batch 34: organization portal revamp

2026-10-14, on branch `feature/org-portal-revamp`. No schema change.

| What was asked | What changed | Files |
|---|---|---|
| The organization's name is nowhere; the handler's name is everywhere. | The sidebar profile shows the organization name with the signed-in person beneath it, and every revamped page leads with the organization name. | `resources/views/components/landingPage/orgSidebar.blade.php`, the views below |
| Dashboard: remove New Drive and its map; apply the reference design. | Rebuilt on reference design 3 (Apex): four tiles, latest requests, stock by blood type as bars, upcoming drives with sign-up counts, requests by status as one stacked bar, latest stock movements. The drive form and map are gone. The date is now the Philippine date. | `resources/views/organization/dashboard.blade.php`, `app/Http/Controllers/Organization/DashboardController.php` |
| A better way to post a drive. | A dedicated page, `organization.drives.create`: details on the left, a large map on the right with zoom, place search (OpenStreetMap Nominatim, Philippines only), "My location", "Our address" and a draggable pin. Posting opens the new drive's page. The drive list shows status and the signed-up and logged counts. | `resources/views/organization/donation-drive-create.blade.php`, `resources/views/organization/donation-drive.blade.php`, `routes/web.php` |
| Blood Stock is cluttered and long; movements pile up. | Record Intake and Log Dispatch are pop-ups opened from the header. The page is four tiles, the stock bars and the latest 6 movements. The full history has its own page with type and blood-type filters, 20 per page. | `resources/views/organization/blood-stock.blade.php`, `resources/views/organization/stock-movements.blade.php` |
| Activity Log and Organization Settings look plain. | The log is grouped by day with an icon per kind of action, exact times and a search box. Settings shows the organization name, type and verification badge, with fields in panels. | `resources/views/organization/audit-log.blade.php`, `resources/views/organization/settings.blade.php` |
| Account Settings sits to the left. | Centred. | `resources/views/profile/edit.blade.php` |

Shared styles and flash messages for these pages are in `resources/views/organization/partials/ui.blade.php`.

Checked:

- `php artisan test`: 61 tests, 61 passed. Three new tests: every organization page renders and shows the organization name; posting a drive redirects to its page and keeps the pin and the limit; the stock page carries only 6 movements while the history page lists and filters all of them.
- Rendered for the Dug-an account and screenshotted in headless Edge at 1640 x 900: dashboard, stock, new drive, drive list, activity log, settings.
- Not checked in a browser: the intake and dispatch pop-ups opening and submitting, place search and "My location" on the map, and phone widths.

Follow-up, same day: Blood Requests and Reports were restyled to match (`resources/views/organization/blood-requests.blade.php`, `resources/views/organization/donation-report.blade.php`). The five status tiles on Blood Requests became a row of tabs with counts; the "Requested" column became "Needed by" with days left or overdue; the stock line ("1 of 2 O- in stock") now shows beside Dispatch as well as Retry. Actions and routes are unchanged. Both pages are in the page-render test and were screenshotted at 1640 x 900; 61 tests pass.

Second follow-up, same day: the drive details page was restyled (`resources/views/organization/donation-drive-show.blade.php`). The maroon banner is replaced by the slim header with the status control and delete link; the record-donation form is a pop-up opened by "Log donation" in the header or on a sign-up row (which fills in that member); the page is tiles, sign-ups beside units by blood type, then recorded donations. The "Total logged" tile became "Signed up"; the logged count is on the recorded donations panel. Screenshotted at 1640 x 900; 61 tests pass. Not clicked through in a browser: the pop-up opening, filling and submitting.

Not restyled: the single request page still has the older maroon banner.

---

## Batch 35: admin portal revamp

2026-10-14, on branch `feature/admin-portal-revamp`. No schema change.

| What was asked | What changed | Files |
|---|---|---|
| Pagination on the audit log is broken (giant arrows, doubled text). | Laravel's default pagination view is written for Tailwind, which this app does not compile. `Paginator::useBootstrapFive()` is now set once, so every paginated page in all three portals gets Bootstrap markup. | `app/Providers/AppServiceProvider.php` |
| The sidebar logo looks compressed. | The brand is a fixed-size icon with the name and a small "Admin console" line beneath; the squeezed "ADMIN" pill is gone. Menu icons have their own column. The organization sidebar got the same treatment ("Organization portal"). | `resources/views/components/landingPage/adminSidebar.blade.php`, `resources/views/components/landingPage/orgSidebar.blade.php` |
| Compress the analytics; make them readable. | Rebuilt on reference design 1 (Admindek layout, brand colours): four tiles; a two-line chart of requests posted and donations recorded per month beside a requests-by-status donut with a counted legend; donor cards and units in stock by blood type as compact bars; organizations by verification; the review queue; latest actions. Five full-size charts became two small charts and three bar lists. New: donations per month, accounts by type, units in stock, organizations holding stock. | `resources/views/admin/dashboard.blade.php`, `app/Http/Controllers/Admin/DashboardController.php` |
| Revamp Organizations, Donors, Users, Audit Log. | Slim header, status tabs with counts, one panel holding filters and a table. Organizations: pending first, with type, submitter, date and document. Donors: reject opens a pop-up for the optional reason; verified rows show who verified. Users: account type (member, organization, administrator) beside the role. Audit log: grouped by day with who and exact time. | `resources/views/admin/organizations/index.blade.php`, `resources/views/admin/donors/index.blade.php`, `resources/views/admin/users/index.blade.php`, `resources/views/admin/audit/index.blade.php`, the matching controllers |
| User detail: improve the look, not from the reference. | A summary card (name, email, account type, requests posted, donations, joined), then account details, the donor card and organization where the account has one, the role form with the reason an account cannot be made admin, and a separate delete box. | `resources/views/admin/users/show.blade.php`, `app/Http/Controllers/Admin/UserController.php` |

Shared styles: `resources/views/admin/partials/ui.blade.php` (which includes the organization partial).

Checked:

- The two-series chart colours (`#A6322F` requests, `#2C6BA6` donations) pass the dataviz validator on a white surface; the status donut reuses the validated status palette.
- `php artisan test`: 63 tests, 63 passed. Two new tests: every admin page renders with its data, and pagination produces Bootstrap markup with no inline SVG arrows.
- Rendered for the admin account and screenshotted in headless Edge at 1640 px wide: dashboard, organizations, donors, users, user detail, audit log.
- Not checked in a browser: chart tooltips, the reject pop-up submitting, approve and reject actions, phone widths.

Unchanged behaviour worth knowing: the admin audit log lists every account's recorded actions (members and organizations too), as before.

---

## Batch 36: member (donor / requester) portal revamp

2026-10-14, on branch `feature/member-portal-revamp`. No schema change.

Written for the people who use it: a donor deciding when and where to give, and a requester who needs to file a request quickly and then follow it. Each page leads with the action, uses plain status words, and puts an icon beside each kind of fact (place, date, organizer, phone) so a row can be scanned.

| Page | What changed | Files |
|---|---|---|
| Dashboard | Six tiles became four, and the page fits one screen: Donations (units and people helped), **You can donate** (the date two months after the last donation, or "Now"), Donor level with its meter, Your open requests. The requests chart moved to My Requests; the closing banner is gone. | `resources/views/ui/dashboard.blade.php`, `app/Http/Controllers/DashboardController.php` |
| Find Donation Drive | Compact rows with a date block, organizer, city, time, sign-up count and the member's own sign-up state. Filters apply as you type. Tips and eligibility share one panel. Cancelled drives are no longer listed. | `resources/views/ui/findDonationDrive.blade.php`, `app/Http/Controllers/DonationDriveController.php` |
| Help a Request | A member's own requests are left out (they cannot respond to them) and linked from the header. Sorted most urgent first, then soonest deadline. Tabs: All, Matches my blood type, Critical, I offered. Each card says how many days are left. | `resources/views/requests/index.blade.php`, `app/Http/Controllers/BloodRequestController.php` |
| Request Blood | The list scrolls beside a full-height map. A facility shows what it has in stock, its phone, and no repeated name. The form pop-up is regrouped, shows urgency in the review step, blocks a double submit, and reopens with what was typed if it comes back with errors. | `resources/views/ui/request-donation.blade.php` |
| My Requests | Each row leads with blood type, units and hospital, with days left and how many donors offered. Clicking a row opens the details. The side column has the status bar and a short "how a request moves". | `resources/views/ui/my-requests.blade.php`, `app/Http/Controllers/BloodRequestController.php` |
| Donation History | Fits one screen; a long list scrolls inside its panel. Four tiles (donations, units, people helped, next eligible date), units by year, and the donor card summary. | `resources/views/ui/donation-history.blade.php`, `app/Http/Controllers/DonorPageController.php`, `app/Support/UserDonationHistory.php` |
| Activity Log | Grouped by day with exact times; tabs hide a day that has nothing left in it. | `resources/views/ui/activity-log.blade.php` |
| Sidebar | Brand block no longer squeezed; Find Donation Drive and the donor card link light up on their pages; the profile line says "Verified donor" or "Member" instead of the leftover role. | `resources/views/components/landingPage/sidebar.blade.php` |

Shared styles: `resources/views/ui/partials/ui.blade.php` (which includes the organization partial).

Checked:

- `php artisan test`: 66 tests, 66 passed. Three new: every member page renders for a donor and for a member with no card; Help a Request hides own requests and marks compatible ones; the two-month rule.
- Screenshotted in headless Edge at 1640 x 870 for a real member: all seven pages.
- The three pop-ups (file a request, request details, donation details) were opened by a scripted click on a copy of each page served from the app, and screenshotted open. This is the first time the pop-up mechanism (a hidden Bootstrap trigger) was confirmed in a browser; the organization and admin pop-ups use the same one.
- Not checked: submitting the request form end to end in a browser, the map pop-up's "File a request" button, phone widths.

Behaviour worth knowing:

- "Matches my blood type" uses the standard red-cell compatibility table (for example O- can give to every type, AB+ only to AB+). It is a filter to help a donor choose; the blood bank still confirms every offer.
- Donor level is recalculated from the donation count on every page load: New Donor 0 to 5, Active Donor 6 to 10, Gold Donor 11 to 20, Elite Donor 21 or more. Nothing is stored and it unlocks nothing.
- The drive finder no longer shows "blood types" chips on a drive. They were the organizer's current stock, not what the drive was collecting.
- Not restyled: the member's drive details page, donor card page and the become-a-donor form keep their earlier look.

Follow-up, same day: the profile page (`resources/views/ui/profile.blade.php`) was rebuilt in the shared look and fits one screen. Header with name, blood type and donor card status; four tiles including the next eligible date; personal information, donations (scrolls inside its panel) and reminders side by side. The edit form is a standard pop-up that reopens if it comes back with errors. Screenshotted at 1640 x 870 with the pop-up open; the page is in the member page-render test.

---

## Batch 37: Request Blood map, bubble button and zoom-out

2026-10-14, on branch `fix/request-map-controls`.

| What was wrong | What changed | Files |
|---|---|---|
| "File a request" inside a pin's bubble sometimes did nothing. The button's click handler was attached when the bubble opened, but Leaflet rebuilds a bubble's contents whenever it is asked to open one that is already open (clicking the same card twice, for example), and the rebuilt button had no handler. | Each bubble is built once as real elements with the handler attached, so redrawing keeps it. Opening the form is also guarded so a second call cannot close a form that is already showing. | `resources/views/ui/request-donation.blade.php` |
| After zooming to one facility there was no quick way back to see every pin. | A "Show all facilities" button on the map zooms out to fit every pin currently listed (it respects the search). | same |

Checked in headless Edge on a copy of the page served by the app: clicking the same card twice and then the bubble's button opens the form; zooming to a facility and pressing "Show all facilities" returns to the view with both pins. `php artisan test`: 66 passed.

Not done yet, at the owner's request: distance from the member's location (Haversine) and using the browser's location on this page.

---

## Batch 38: distance to each facility (Haversine)

2026-10-14, on branch `feature/request-distance`. No schema change.

| What | How it works | Files |
|---|---|---|
| Distance on Request Blood | "Use my location" asks the browser for the member's position. The page then computes the straight-line distance to every facility with the Haversine formula (Earth radius 6371 km), shows it on each card and in each map bubble, lists the nearest first, and pins the member on the map in blue. "Show all facilities" includes that pin. | `resources/views/ui/request-donation.blade.php` |
| When location is already allowed | If the browser has already been given permission for this site, the page uses the location on load without asking again. Otherwise nothing is requested until the button is pressed. | same |
| When it cannot be read | A plain message says whether location is blocked, unavailable or unsupported. The page keeps working without distances. | same |

The calculation runs in the browser. The member's coordinates are not sent to the server or stored.

Checked in headless Edge with the location simulated at Davao City Hall (7.0644, 125.6079): the page showed 27 km to Good Shepherd Hospital and 408 km to Dug-an and listed Good Shepherd first. An independent calculation of the same formula in Python gives 26.69 km and 408.09 km. `php artisan test`: 66 passed.

Not checked: a real browser permission prompt, and a phone's GPS.

Worth knowing: the distance is a straight line, so the road distance is longer; the page says so. Browsers only share a location on HTTPS or on localhost, so a deployed copy needs HTTPS for this to work. Distances are formatted as metres under 1 km, one decimal under 10 km, and whole kilometres beyond.

---

## Batch 39: registration, password rule, Terms and Privacy

2026-10-14, on branch `feature/registration-hardening`. No schema change (`users.phone` and `users.city` already existed).

| What was wrong | What changed | Files |
|---|---|---|
| The register form asked for a phone number but it was never saved, and it never asked for a city, so both were blank on every new profile. The placeholder was a US number. | Phone and a new, required City field are saved. The phone is optional, must be a Philippine number (`09...`, `+639...`, or an area-code landline) and is stored without spaces or dashes. Placeholder is `0917 123 4567`. | `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php` |
| A duplicate email was refused with a generic message, and the form came back on step 1 with the name wiped whatever the error was. | The message now says an account already exists and to log in. The email is trimmed and lower-cased before the check. After any failed submit the name is put back and the form opens on the step that has the problem. | same |
| Any 8 characters were accepted as a password (`password` passed). | One rule for every password in the app (member and organization registration, reset, change): at least 8 characters with an upper case letter, a lower case letter and a number. The register form lists the three rules, ticks them as you type, and will not move past the step until they pass. | `app/Providers/AppServiceProvider.php`, `resources/views/auth/register.blade.php` |
| "Terms of Service" and "Privacy Policy" linked to nothing, and the checkbox was not checked by the server on member registration. | Both pages are written and public at `/terms` and `/privacy`, linked from both register forms and the site footer. The server now refuses a registration without the box ticked. | `resources/views/landingPage/terms.blade.php`, `resources/views/landingPage/privacy.blade.php`, `resources/views/landingPage/partials/legal-style.blade.php`, `routes/web.php`, `resources/views/components/landingPage/navigationAndFooter.blade.php`, `resources/views/auth/registerOrganization.blade.php` |

Checked:

- `php artisan test`: 70 tests, 70 passed. Four new: phone and city are saved and tidied; a duplicate email is refused with the new message; five weak passwords, two bad phone numbers, a missing city and unticked terms are each refused and a blank phone is accepted; the two legal pages are public and linked from the register form. Three Breeze tests were updated to use passwords that meet the new rule.
- Screenshotted `/register` and `/privacy` in headless Edge.
- Not checked in a browser: walking the four steps, the live password ticks, and the form reopening on the right step after an error.

Worth knowing:

- The two legal pages describe what the code does today and were written to match it. They have not been reviewed by a lawyer. The contact address is the same `support@BLOODLINK.example` placeholder the FAQ page uses and needs replacing.
- Agreement to the terms is checked but not stored (no date of acceptance is kept).
- Existing accounts keep their passwords; the rule applies when a password is set or changed.
- Organization registration got the password rule and the working links, nothing else.

Follow-up, same day: a taken email was only caught when the whole form was submitted at step 4. Step 1 now asks the server (`POST /register/check-email`, limited to 20 a minute) when Next is pressed, and stops there with a message and a link to log in. If the check cannot be made, the form carries on and the final submit still refuses the duplicate. Checked in headless Edge by filling step 1 with an existing email and pressing Next; 71 tests pass.

Second follow-up, same day, on account enumeration (finding out which emails have accounts):

- The "email already exists" wording on member registration, on step 1 and on organization registration is replaced by one neutral sentence that does not say why the address cannot be used.
- Forgot password answered "We can't find a user with that email address" for an unknown email. It now gives the same answer either way; only a real account is sent a link.
- Registration is limited to 10 submissions a minute and the step-1 check to 10 a minute (was 20).

What this does not do: the step-1 check and the final submit still behave differently for a taken email, so someone can still test one address at a time. Hiding that fully needs registration to accept every email and confirm by a link sent to it, which needs working outgoing mail. Login already answers wrong email and wrong password identically, and is limited to 5 attempts.

72 tests pass.

---

## Batch 40: organization application page, rejection reason and resubmission

2026-10-14, on branch `feature/org-application-status`.

**Migration written, NOT yet run on the dev database:** `2026_10_14_000003_add_rejection_note_to_organizations_table` adds a nullable `organizations.rejection_note`. Until it is run, rejecting an organization and resubmitting will fail with a database error; the application page itself still loads.

| What was wrong | What changed | Files |
|---|---|---|
| The page shown after registering was a small card with no way to sign out, a promise to "notify you" that the app cannot keep (it sends no email), and nothing about what happens next. | It is now the organization's home while it waits: three status steps, what was submitted, what happens next, and a Log out button. It says plainly that there is no email and to sign in again to check. | `resources/views/organizations/show.blade.php` |
| A pending organization opening any portal page got a bare 403 error. | It is sent to its application page. Anything other than opening a page (a form post) is still refused. | `app/Http/Middleware/EnsureOrganizationApproved.php` |
| A rejected organization was told only to "contact support": no reason, no way to try again. | The administrator rejects with a reason (pop-up, as for donor cards). The applicant sees it and can upload a new verification document, which puts the application back to pending. | `app/Http/Controllers/OrganizationController.php`, `resources/views/admin/organizations/index.blade.php`, `routes/web.php`, `app/Models/Organization.php` |
| Registration accepted any text as a phone number, compared emails case-sensitively, and let the same organization register twice. | Phone numbers must be Philippine numbers and are stored without spaces or dashes; the account email is lower-cased; an organization with the same name in the same city that is pending or approved is refused. The form states the password rule and uses a Philippine phone placeholder. | `app/Http/Controllers/OrganizationRegisteredUserController.php`, `resources/views/auth/registerOrganization.blade.php` |

Checked:

- `php artisan test`: 75 tests, 75 passed. Three new: registering lands on the application page, the portal redirects there, form posts are refused and nobody else can open the page; a duplicate organization, a foreign phone number and a weak password are refused; reject with a reason, the applicant sees it, resubmits, cannot resubmit twice, and approval opens the portal.
- The application page was rendered for the pending organization in the dev database and screenshotted.
- Not checked in a browser: the reject pop-up on the admin page and the resubmit upload (both need the migration).

Worth knowing: a replaced verification document leaves the earlier file in private storage (nothing is deleted). Details other than the document cannot be edited while waiting; Organization Settings opens once approved.

---

## Batch 41: the BloodLink logo everywhere

2026-10-14, on branch `feature/brand-logo`. No schema change.

The blood-bag mark from `sample_data/streamline--blood-bag-donation-solid.svg` is now the logo wherever one appears. It lives in one Blade component, `<x-brand-mark size="32" />` (`resources/views/components/brand-mark.blade.php`), which draws in the colour of the surrounding text: white on maroon and dark surfaces, maroon on light ones.

| Where | What it replaced | Files |
|---|---|---|
| Public navbar, mobile menu and footer | The shield-with-person drawing (3 copies) | `resources/views/components/landingPage/navigationAndFooter.blade.php` |
| Login, register, organization register (desktop panel and mobile header), become-a-donor | The same drawing (7 copies) | `resources/views/auth/login.blade.php`, `register.blade.php`, `registerOrganization.blade.php`, `resources/views/donors/create.blade.php` |
| Member, organization and admin sidebars | A droplet icon in a red tile | `resources/views/components/landingPage/sidebar.blade.php`, `orgSidebar.blade.php`, `adminSidebar.blade.php` |
| Forgot password, organization application page, home page loading screen | A droplet icon, a droplet tile, a "+" tile | `resources/views/auth/forgot-password.blade.php`, `resources/views/organizations/show.blade.php`, `resources/views/landingPage/home.blade.php` |
| Browser tab icon | An inline copy of the old drawing on public pages; nothing on the portals and sign-in pages | new `public/favicon.svg` (white mark on a maroon rounded square), linked from all five layouts |

Colours: the existing maroon (`#7A231D`) is kept. It is within a shade of the red in `sample_data/ReferenceLogo.png`, and changing it would have meant repainting every page for no visible gain. The orange line art in the reference was not brought in.

Checked: `php artisan test`, 75 passed (the pagination test asserted that a page had no inline SVG at all; it now checks for a class only the broken Tailwind pager used). Screenshotted the public navbar, the home loading screen, the login page, a member sidebar and the favicon.

Not done: `public/favicon.ico` is still Laravel's default file; browsers that ignore SVG icons will show that. The old `.brand-icon` rule left in `public/css/landingPage.css` is unused.

---

## Batch 42: profile pictures and shorter addresses

2026-10-14, on branch `feature/avatars-urls-summary`.

**Migration written, NOT yet run on the dev database:** `2026_10_14_000004_add_avatar_path_to_users_table` adds a nullable `users.avatar_path`. Until it is run, pages load as before but uploading a picture fails.

### Profile pictures

| What | How it works | Files |
|---|---|---|
| Upload, replace, remove | From the member profile and from Account Settings (all three account types). JPG, PNG or WebP, up to 2 MB, at least 100 x 100. Choosing a file uploads it. Replacing or removing deletes the old file. | `app/Http/Controllers/ProfileAvatarController.php`, `resources/views/profile/partials/avatar-form.blade.php`, `resources/views/ui/profile.blade.php`, `resources/views/profile/edit.blade.php` |
| Where it shows | Wherever the initial-in-a-circle was: the three sidebars, the member dashboard and profile, the organization dashboard and settings header, and the admin user list, user page and donor list. No picture means the initial, as before. | `resources/views/components/avatar.blade.php` and the views above |
| Who can see it | Pictures are private files served by a route: the owner, organization accounts and administrators. Another member gets a 403. | `routes/web.php` |

### Addresses

Route names are unchanged, so no view needed editing. Every old address that is a page redirects (301) to the new one.

| Page | Was | Now |
|---|---|---|
| Find a drive | `/ui/findDonationDrive` | `/drives` |
| Drive details and sign-up | `/ui/donation-drives/{id}` | `/drives/{id}` |
| Help a request | `/requests` | `/open-requests` |
| Request blood | `/ui/request-donation`, `/requests/create` | `/request-blood` |
| My requests (and posting one) | `/ui/my-requests`, `POST /requests` | `/my-requests` |
| Donation history | `/ui/donation-history` | `/donation-history` |
| Activity log | `/ui/activity-log` | `/activity` |
| Member profile | `/ui/profile` | `/my-profile` |
| Organization registration | `/auth/registerOrganization` | `/register/organization` |
| Organization: requests | `/organization/blood-requests` | `/organization/requests` |
| Organization: stock | `/organization/blood-stock` | `/organization/stock` |
| Organization: drives | `/organization/donation-drive` | `/organization/drives` |
| Organization: reports | `/organization/drive-report` | `/organization/reports` |
| Organization: activity | `/organization/audit-log` | `/organization/activity` |

Left as they were: `/dashboard`, `/profile` (Account Settings), `/become-donor`, `/donors/{id}`, `/find-drive`, and everything under `/admin`.

Checked: `php artisan test`, 78 passed. Three new tests: upload, replace and remove a picture with the old file gone each time; a PDF, a too-small and a too-large picture are refused and another member cannot fetch the picture while an admin and an organization can; twelve old addresses each answer 301 to the new one.

Not checked in a browser: the upload control itself (needs the migration), and a picture rendered in the sidebar.

---

## Batch 43: security audit and hardening

2026-10-14, on branch `feature/avatars-urls-summary`. No schema change.

The full report is `plans/audit/security-audit-2026-10-14.md`. In short: no critical or high-severity flaw in the code; six medium and low gaps fixed; debug mode and the database account must be changed before any public deployment.

Fixed: security headers on every page; an `admin` middleware on the `/admin` group; rate limits on actions that write or search; deleting an account now removes its private files (picture, donor card, organization document); a duplicate refused by the database gets a message instead of an error page; stock intake credits members only and caps the expiry date; a donor card cannot state a future donation; three packages with published advisories updated (Laravel 13.26.1 to 13.36.0).

Checked: `php artisan test`, 89 passed, 11 of them new in `tests/Feature/SecurityTest.php`. `composer audit` and `npm audit` report nothing. Headers and the 419 for a tokenless post were confirmed on the running server.

Also written in this batch: `plans/FEATURES.md`, a summary of every feature in the system.


---

## Batch 44: a donor can offer only where their blood type can help

2026-10-14, on branch `feature/avatars-urls-summary`.

| What was wrong | What changed | Files |
|---|---|---|
| Help a Request marked and could filter the requests a donor's type can help, but "I can help" worked on every request, so a B+ donor could offer on an A+ request the blood bank could not use. | The button appears only on a matching request; the others show "Not a match for your B+" and which types that patient can receive from. The server refuses a forged offer with the same rule. Matching requests are listed first. The compatibility table moved to one class used by the list, the rule and the tests. | `app/Support/BloodCompatibility.php`, `app/Http/Controllers/BloodRequestController.php`, `resources/views/requests/index.blade.php` |

The table is the standard one for red cells: O- to all eight types; O+ to O+, A+, B+, AB+; A- to A-, A+, AB-, AB+; A+ to A+, AB+; B- to B-, B+, AB-, AB+; B+ to B+, AB+; AB- to AB-, AB+; AB+ to AB+. It uses the type on the donor card, verified or not; the blood bank still screens every donor.

Checked: `php artisan test`, 90 passed. New test: a B+ donor sees no button for an A+ request, a forged post saves nothing, the same donor can offer on an AB+ request, and that request is listed first.

Not changed: an offer made before this rule stays as it is, and a blood bank logging a walk-in donation still enters whatever type was actually collected.
