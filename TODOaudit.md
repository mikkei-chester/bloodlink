# TODO: Organization Views and Routes Wiring Audit (checkbox-tracked)

Legend: ✅ confirmed done in our sessions &nbsp;|&nbsp; ⚠️ unknown/unverified — may be done elsewhere, needs you to check &nbsp;|&nbsp; ❌ confirmed not started

---

## Organization Access, Navigation, and Account Module

- [x] ✅ **FIXED**: same fix as above — links to `organization.settings.edit`
- [x] ✅ **FIXED**: added `OrgSidebarComposer` view composer, registered against `components.layouts.organization`, auto-injects pending-request and low-stock counts into the organization sidebar badges
- [x] ✅ **FIXED**: organization routes use `EnsureOrganizationApproved` middleware in addition to `auth`; shared donor/requester routes remain outside that group
- [x] ✅ **FIXED**: added settings routes + `settingsEdit`/`settingsUpdate` methods, fixed dead sidebar link, action logged to audit trail
- [x] ✅ **FIXED**: added `EnsureOrganizationApproved` middleware, applied to the entire `organization` route group; resource ownership checks remain in controller actions where needed
- [x] ✅ **FIXED**: `OrgSidebarComposer` supplies pending-request and low-stock counts; low stock now counts blood types that are out, critical or low by days of supply (`App\Support\StockStatus`, cutoffs in `config/blood.php`)
- [x] ✅ **FIXED**: organization profile fields can be edited post-registration through the settings page and update route; changes are logged to the audit trail
- [ ] ⚠️ **PARTLY DONE (checked 2026-10-23)**: members can turn notification emails off (`users.email_notifications`). There is still no per-organization setting for alerts or SMS, and the stock thresholds are global in `config/blood.php`

---

## Organization Dashboard Module

- [x] ✅ **Verified correct**: Dashboard "View Stock" button uses `#stock` on-page anchor (intentional UX—stock panel is inline below); blood-requests page has separate "Check Stock" button linking to `organization.stock.index`
- [x] ✅ **Verified implemented**: `New Drive` form captures title/city/description/date/time/lat/long via Leaflet map UI (hidden fields `latitude`/`longitude` at lines 204-205); `storeDrive()` validates and saves coordinates
- [x] ✅ **Verified consistent**: "Stock is fully auto-tracked" messaging matches implementation—aggregate `blood_stock` updates via intake/dispatch, no per-unit ledger (by design per top note)
- [x] ✅ **FIXED 2026-10-23**: the organization controller is split by area (dashboard, requests, stock, drives, donor search, activity log, settings); routes unchanged
- [x] ✅ **FIXED**: `donationsThisWeek` now uses `->sum('units_donated')` instead of `->count()`

---

## Blood Requests Module

- [x] ✅ **FIXED**: removed hardcoded `$requestExpiryDays`, now computes days-left from the real `expires_at` column on each request; banner text updated to not reference a fixed expiry window
- [x] ✅ **DONE (checked 2026-10-23)**: the request page lists the bags issued by unit number ("Bags Issued"), from `blood_units.dispatched_request_id`
- [x] ✅ **FIXED**: `awaiting_stock` requests now show a "Retry Dispatch" button reusing the existing `dispatchRequest()` logic, plus a live comparison of current stock vs. units needed so staff know whether a retry will likely succeed before clicking
- [x] ✅ **FIXED**: Added file existence check in `viewRequestDocument()` with user-friendly error message if file is missing from storage
- [x] ✅ **FIXED**: same fix as above — retry button added, reusing `dispatchRequest()`
- [x] ✅ **FIXED**: Added `expireRequest()` controller method with status validation (only open/awaiting_stock), sends notification to requester, logs to audit trail; UI shows "Mark Expired" button for expired requests in blood-requests list
- [x] ✅ **FIXED**: Laravel database notifications wired up — `BloodRequestStatusUpdated` (priority confirmed / dispatched / awaiting stock) and `DonorVerificationUpdated` (approved / rejected) now fire real notifications, surfaced via the dashboard bell icon
- [x] ✅ **FIXED**: Added comprehensive single-request show page at `organization.requests.show` with full requester details, status/urgency display, stock comparison panel, related donations table, and all action buttons; list view now includes "View full details" clickable links
- [x] ❌ **Confirmed matches our actual code**: `dispatchRequest()` just decrements the aggregate `blood_stock` row — no per-unit tracking, no movement log
- [x] ✅ **DONE (checked 2026-10-23)**: each issued bag records its request (`blood_units.dispatched_request_id`), and each movement links its request (`stock_movements.blood_request_id`); no separate table is needed
- [x] ✅ **DONE (checked 2026-10-23)**: `dispatched_at` and `dispatched_by` are recorded. Partial fulfilment and recipient confirmation are deliberately not built (a request is dispatched in full)

---

## Blood Stock and Unit Ledger Module

> 🔁 **Superseded 2026-10-13.** The owner chose the unit ledger. `blood_units` and `stock_movements` exist, and drive donations (`logDonation`), request dispatch (`dispatchRequest`) and donation removal now write them, as the stock page already did. Statements below that the tables do not exist, or that stock is an aggregate counter only, are out of date. See `plans/todofixes.md` (E1) and `plans/audit/compiled-todofixes.md` (batch 16).
>
> ⚪ **DECIDED: out of scope.** We deliberately chose to keep the simple aggregate `blood_stock` counter rather than build a full `blood_units`/`stock_movements` ledger — not worth the build time for a capstone given it doesn't change user-facing behavior. Everything below is intentionally **not being fixed**, not a bug backlog. If asked in a defense: "we track aggregate stock per blood type; a full batch/expiry ledger is a noted future enhancement."

- [x] ✅ **FIXED 2026-10-23**: `Record Intake` sources are now walk-in donor, registered BloodLink member (required, must be a member) and transfer; drive donations are pointed to the drive's page
- [x] ✅ **FIXED 2026-10-23**: the intake form's walk-in donor name is validated and kept in the stock movement's reference
- [x] ✅ **DONE 2026-11-03**: transfers name the facility instead of a number: Record intake asks where the bags came from and Log dispatch where they went, with suggestions from verified BloodLink facilities (`organization.facilities.search`) or a typed name. Stored in the movement's `reference`; there is still no transfer record linking the two facilities, by choice
- [x] ✅ **DONE 2026-11-03**: the typed request number is gone from Log dispatch (`request_id` is refused). A picker (`organization.requests.search`, this organization's requests, no requester name) finds the request and opens its page, where Dispatch issues it; stock-page dispatch is only for orders outside BloodLink, discards and transfers
- [x] ✅ **DONE (checked 2026-10-23)**: there is no "Priority Dispatch" control on expiring units any more; expiring bags are listed in the Expiring Soon drawer and can be discarded
- [x] ✅ **DONE (checked 2026-10-23)**: the `updateStock` route no longer exists; stock only changes through intake, dispatch, discard and donations
- [x] ✅ **DONE 2026-10-28**: dispatch and discard require a reason (hospital order, expired/discarded, transfer) and are audited. Miscounts are corrected on `organization.stock.count`: staff tick bags that are missing, damaged or mislabelled (status `removed`, `ADJUST` movement with the reason), and a counter that drifted from the bags can be fixed there for one type
- [x] ✅ **DONE 2026-11-03**: `organization.requests.search` (this organization's requests by number, hospital or blood type, no requester name) and `organization.facilities.search` (verified facilities for transfers). No drive search, by choice: drive donations are logged from the drive's page
- [x] ✅ **DONE 2026-10-23**: `php artisan bloodlink:reconcile-stock` compares every counter with the available bags (report-only; `--fix` corrects with an `ADJUST` movement and a System audit entry)
- [x] ✅ **DONE (checked 2026-10-23)**: `bloodlink:expire-units` runs daily and takes expired bags out of stock
- [x] ✅ **DONE (checked 2026-10-23)**: `blood_units` has `drive_donation_id`, `donation_id` and `dispatched_request_id`; a walk-in name and a transfer reference are kept on the intake movement
- [x] ✅ **DONE (checked 2026-10-23)**: movements link `blood_request_id` and `drive_id` by foreign key; `reference` stays as a free-text note
- [x] ❌ **Confirmed matches our actual code**: `logDonation()` increments `blood_stock` directly — does **not** create `blood_units` rows or `stock_movements` entries, since neither table exists in what we built
- [x] ❌ **Confirmed matches our actual code**: `dispatchRequest()` only touches the aggregate — no FIFO unit consumption (same root cause as above)

---

## Donation Drives — Organization Management Module

- [x] ✅ **FIXED**: added `deleteDrive()` controller method with cascade prevention (blocks deletion if drive has donations), plus delete button on drive show page
- [x] ✅ **Verified implemented**: New drive form captures lat/long via Leaflet map (dashboard.blade.php lines 201-208); `donation_drives` table has `latitude`/`longitude` columns; city is stored but no separate street address field
- [x] ✅ **FIXED**: added `status` enum column and `updateDriveStatus()` controller method + route; now also added status update form (dropdown + button) on the drive show page banner so staff can change status inline
- [x] ✅ **FIXED**: removed unused `.quick-add`/`.chip-btn` rules and the leftover `cursor: not-allowed`/`opacity` styling on `.fdo-btn-primary` now that the form is fully functional
- [x] ✅ **FIXED**: DELETE route for drives added; drives with donations cannot be deleted (cascade prevention with user-friendly error message)
- [ ] ⚠️ **PARTLY DONE (checked 2026-10-23)**: a drive's donations can be exported as CSV (`organization.exports.drive`); importing attendance is not built
- [x] ✅ **FIXED 2026-10-23**: drive logic lives in `Organization\DriveController`
- [x] ✅ **DONE 2026-10-23**: `donation_drives.address` (optional street address, shown with the city)
- [ ] ❌ No published/draft visibility field
- [ ] ❌ No audit fields (`created_by`, `cancelled_by`, `completed_at`, etc.)

---

## Donation Logging Module

- [ ] ❌ No eligibility screening/deferral reason/consent/vitals capture — by design so far, simple attendance + units only
- [x] ✅ **DONE (checked 2026-10-23)**: drive sign-ups exist (`drive_signups`), and the drive page shows attended and no-show from the logged donations
- [x] ✅ **FIXED**: donations table now shows the donor's real name, the entered `walk_in_name` labeled as "(walk-in)", or a generic "Walk-in" only when neither exists
- [x] ✅ **DONE (checked 2026-10-23)**: a drive donation's bag expires automatically at the drive date plus the shelf life
- [x] ✅ **DONE (checked 2026-10-23)**: sign-up and cancel routes exist (`ui.drives.signup`, `ui.drives.signup.cancel`)
- [x] ✅ **FIXED**: added `deleteDonation()` controller method with stock reversal logic (decrements stock if donation was attended), plus delete button in donations table on drive show page
- [ ] ❌ No eligibility/deferral workflow
- [x] ✅ `walk_in_name` column + model fillable + Blade form field — **confirmed built in our session**
- [x] ✅ **DONE (checked 2026-10-23)**: logging an attended drive donation creates a `blood_units` row and a stock movement
- [x] ✅ **DONE (checked 2026-10-23)**: same as above: expiry is the drive date plus `blood.shelf_life_days`
- [ ] ❌ No screening/eligibility table
- [x] ✅ **FIXED**: added a `Rule::unique('drive_donations', 'donor_id')->where('drive_id', $drive->id)` validation rule to `logDonation()`, with a clear custom error message. Walk-in entries (no donor_id) are unaffected.

---

## Donation Drive Reports Module

- [x] ✅ Export button intentionally left disabled/"Coming soon" — **this was a deliberate choice we made** (real export logic was never built; we discussed adding `barryvdh/laravel-dompdf` later if wanted)
- [x] ✅ **FIXED**: added a conditional "Clear filters" link that appears whenever any filter is active, linking back to the base reports URL
- [x] ❌ **Confirmed, same root cause as the drives bug above**: report table reads `$drive->status`, which doesn't exist as a real column
- [x] ✅ **DONE (checked 2026-10-23)**: CSV exports exist for requests, stock movements and a drive donations list (the organization ExportController)
- [x] ✅ **DONE (checked 2026-10-23)**: per-drive donations export: `organization.exports.drive`
- [ ] ❌ No analytics endpoints for date-range/type/attendance trends
- [x] ✅ **FIXED** — same migration as above, `donation_drives.status` now exists and is stored (not derived), so the Reports table's `$meta = $statusMeta[$drive->status]` now reflects a real value.

---

## Public Donation Drive Discovery and Donor Sign-up Module

> This is the donor-facing side: `Member\DonationDriveController` (`/drives`, `ui.donationDriveDetails`) and `Member\DriveSignupController`. Both have been read and changed since this note was first written (sign-ups 2026-10-14, drive details 2026-10-23, folder move 2026-10-24), so the items below are checked against the code.

- [x] ✅ **BUILT 2026-10-14**: the drive details CTA is a working "Sign up" / "Cancel sign-up" button
- [x] ✅ **FIXED**: share button now uses the Web Share API with clipboard-copy fallback
- [ ] ⚠️ **PARTLY DONE 2026-10-23**: the eligibility and what-to-bring lists are still fixed in the view, but each drive can add notes for donors
- [x] ✅ **DONE 2026-10-23**: the drive page shows the organizer's chosen types, otherwise the types low, critical or out at the organization (it used to list the types in stock), otherwise all types welcome
- [x] ✅ **BUILT 2026-10-14**: sign-up and cancel routes (`ui.drives.signup`, `ui.drives.signup.cancel`), open to any member
- [x] ✅ **BUILT 2026-10-14**: the organization's drive page lists sign-ups; "Log donation" on a row fills the existing log form, and attendance is read from the logged donation
- [x] ✅ **BUILT 2026-10-14**: `bloodlink:update-drives` moves drives to ongoing and completed by date and sends the day-before reminder
- [x] ✅ **DONE (checked 2026-10-23)**: the drive page shares with the Web Share API and falls back to copying the link
- [ ] ⚠️ **PARTLY DONE 2026-10-23**: organizers add their own notes (`donation_drives.donor_notes`), shown under the standard eligibility list; the standard list itself is still fixed in the view
- [x] ✅ **DONE (checked 2026-10-23)**: `drive_signups` (drive, user, status, timestamps)
- [x] ✅ **DONE 2026-10-23**: `drive_blood_types`, set on the new-drive form and in the drive page's Details donors see
- [x] ✅ **DONE (checked 2026-10-23)**: `donation_drives.max_signups` (optional limit)
- [x] ✅ **DONE 2026-10-23**: `donation_drives.contact_name` and `contact_phone`, falling back to the organization's number

---

## Donor Search Module

- [x] ✅ **FIXED**: `searchDonors()` now filters by `role='donor'` so search only returns actual donors, not all users
- [x] ✅ **FIXED**: search results enriched with `blood_type` and `verification_status` from `donorProfile` relationship; display format includes blood type and checkmark for verified donors
- [x] ⚪ **Not a bug — a deliberate decision we made together**: we explicitly chose **not** to restrict search to already-verified donors, because logging a donation is the mechanism that *creates* verification — restricting the search first would make that impossible for first-time donors. If this item gets "fixed" later, that reasoning needs to be preserved, not reversed.
- [x] ✅ **DONE 2026-11-03, differently**: dispatch references are looked up by request (`organization.requests.search`), not by requester, and the search never returns the requester's name

---

## Cross-cutting Audit, Notifications, and Consistency

- [x] ✅ **FIXED**: `AuditLog::record()` calls added to `confirmPriority`, `dispatchRequest` (both success and blocked paths), `storeDrive`, `logDonation`, `recordIntake`, and `updateStock` — org actions now log to the same `audit_logs` table as admin actions.
- [ ] ❌ Org staff never see requester/donor-facing confirmation states after their own actions
- [x] ✅ **FIXED**: Laravel database notifications wired up — `BloodRequestStatusUpdated` (priority confirmed / dispatched / awaiting stock) and `DonorVerificationUpdated` (approved / rejected) now fire real notifications, surfaced via the dashboard bell icon
- [x] ✅ **FIXED**: added `organization.audit.index` route + `organization/activity.blade.php` view, filtered to the logged-in org's own actions via `admin_id`; linked from the org sidebar
- [x] ✅ **DONE (checked 2026-10-23)**: `bloodlink:expire-units` and `bloodlink:expire-requests` run daily (plus `update-drives` and `check-stock`)
- [x] ✅ **DONE (checked 2026-10-23)**: the unit ledger was chosen on 2026-10-13; intake, dispatch, discards, donations and expiry all write units, counter and movement together
- [x] ✅ **DONE (checked 2026-10-23)**: `tests/Feature/BloodLinkWorkflowTest.php` covers the organization workflow end to end (135 tests in the suite), and `DemoSeeder` gives sample data
