# TODO: Organization Views and Routes Wiring Audit (checkbox-tracked)

Legend: ✅ confirmed done in our sessions &nbsp;|&nbsp; ⚠️ unknown/unverified — may be done elsewhere, needs you to check &nbsp;|&nbsp; ❌ confirmed not started

---

## Organization Access, Navigation, and Account Module

- [x] ✅ **FIXED**: same fix as above — links to `organization.settings.edit`
- [x] ✅ **FIXED**: added `OrgSidebarComposer` view composer, registered against `components.landingPage.orgSidebar`, auto-injects pending-request and low-stock counts into the organization sidebar badges
- [x] ✅ **FIXED**: organization routes use `EnsureOrganizationApproved` middleware in addition to `auth`; shared donor/requester routes remain outside that group
- [x] ✅ **FIXED**: added settings routes + `settingsEdit`/`settingsUpdate` methods, fixed dead sidebar link, action logged to audit trail
- [x] ✅ **FIXED**: added `EnsureOrganizationApproved` middleware, applied to the entire `organization` route group; resource ownership checks remain in controller actions where needed
- [x] ✅ **FIXED**: `OrgSidebarComposer` supplies pending-request and low-stock counts; low stock now counts blood types that are out, critical or low by days of supply (`App\Support\StockStatus`, cutoffs in `config/blood.php`)
- [x] ✅ **FIXED**: organization profile fields can be edited post-registration through the settings page and update route; changes are logged to the audit trail
- [ ] ❌ Notification preference fields/table (alerts, email, SMS, stock thresholds) — don't exist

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
- [ ] ❌ Dispatch doesn't show which physical units were dispatched (no unit-level tracking exists)
- [x] ✅ **FIXED**: `awaiting_stock` requests now show a "Retry Dispatch" button reusing the existing `dispatchRequest()` logic, plus a live comparison of current stock vs. units needed so staff know whether a retry will likely succeed before clicking
- [x] ✅ **FIXED**: Added file existence check in `viewRequestDocument()` with user-friendly error message if file is missing from storage
- [x] ✅ **FIXED**: same fix as above — retry button added, reusing `dispatchRequest()`
- [x] ✅ **FIXED**: Added `expireRequest()` controller method with status validation (only open/awaiting_stock), sends notification to requester, logs to audit trail; UI shows "Mark Expired" button for expired requests in blood-requests list
- [x] ✅ **FIXED**: Laravel database notifications wired up — `BloodRequestStatusUpdated` (priority confirmed / dispatched / awaiting stock) and `DonorVerificationUpdated` (approved / rejected) now fire real notifications, surfaced via the dashboard bell icon
- [x] ✅ **FIXED**: Added comprehensive single-request show page at `organization.requests.show` with full requester details, status/urgency display, stock comparison panel, related donations table, and all action buttons; list view now includes "View full details" clickable links
- [x] ❌ **Confirmed matches our actual code**: `dispatchRequest()` just decrements the aggregate `blood_stock` row — no per-unit tracking, no movement log
- [ ] ❌ No dispatch/fulfillment linkage table connecting a request to the exact stock it consumed
- [ ] ❌ Dispatch metadata (dispatched_at, dispatched_by, partial fulfillment, recipient confirmation) — none of this exists

---

## Blood Stock and Unit Ledger Module

> 🔁 **Superseded 2026-10-13.** The owner chose the unit ledger. `blood_units` and `stock_movements` exist, and drive donations (`logDonation`), request dispatch (`dispatchRequest`) and donation removal now write them, as the stock page already did. Statements below that the tables do not exist, or that stock is an aggregate counter only, are out of date. See `plans/todofixes.md` (E1) and `plans/audit/compiled-todofixes.md` (batch 16).
>
> ⚪ **DECIDED: out of scope.** We deliberately chose to keep the simple aggregate `blood_stock` counter rather than build a full `blood_units`/`stock_movements` ledger — not worth the build time for a capstone given it doesn't change user-facing behavior. Everything below is intentionally **not being fixed**, not a bug backlog. If asked in a defense: "we track aggregate stock per blood type; a full batch/expiry ledger is a noted future enhancement."

- [x] ✅ **FIXED 2026-10-23**: `Record Intake` sources are now walk-in donor, registered BloodLink member (required, must be a member) and transfer; drive donations are pointed to the drive's page
- [x] ✅ **FIXED 2026-10-23**: the intake form's walk-in donor name is validated and kept in the stock movement's reference
- [ ] ⚠️ `Transfer Reference ID` is a free numeric field, not linked to a real partner-org transfer record
- [ ] ⚠️ `Reference Request ID` in dispatch is raw number entry, no searchable picker
- [ ] ⚠️ `Priority Dispatch` on expiring units doesn't link to a request/hospital/recipient
- [ ] ⚠️ `updateStock` route exists even though UI copy claims stock isn't manually adjustable — contradictory messaging worth resolving either direction
- [ ] ❌ No dedicated stock-adjustment-with-reason + audit log workflow
- [ ] ❌ No searchable endpoint for eligible requests/drives (only donor search exists)
- [ ] ❌ No reconciliation command between `blood_units`/`stock_movements` and the aggregate `blood_stock` count
- [ ] ❌ No scheduled job to auto-expire units past `expires_at`
- [ ] ⚠️ `blood_units` missing linkage fields (walk-in name, drive donation ID, movement ID, request ID, transfer ref) — **only relevant if this table actually exists**
- [ ] ⚠️ `stock_movements.reference` is a plain string, not polymorphic/foreign-keyed — **same caveat**
- [x] ❌ **Confirmed matches our actual code**: `logDonation()` increments `blood_stock` directly — does **not** create `blood_units` rows or `stock_movements` entries, since neither table exists in what we built
- [x] ❌ **Confirmed matches our actual code**: `dispatchRequest()` only touches the aggregate — no FIFO unit consumption (same root cause as above)

---

## Donation Drives — Organization Management Module

- [x] ✅ **FIXED**: added `deleteDrive()` controller method with cascade prevention (blocks deletion if drive has donations), plus delete button on drive show page
- [x] ✅ **Verified implemented**: New drive form captures lat/long via Leaflet map (dashboard.blade.php lines 201-208); `donation_drives` table has `latitude`/`longitude` columns; city is stored but no separate street address field
- [x] ✅ **FIXED**: added `status` enum column and `updateDriveStatus()` controller method + route; now also added status update form (dropdown + button) on the drive show page banner so staff can change status inline
- [x] ✅ **FIXED**: removed unused `.quick-add`/`.chip-btn` rules and the leftover `cursor: not-allowed`/`opacity` styling on `.fdo-btn-primary` now that the form is fully functional
- [x] ✅ **FIXED**: DELETE route for drives added; drives with donations cannot be deleted (cascade prevention with user-friendly error message)
- [ ] ❌ No import/export for attendance records
- [x] ✅ **FIXED 2026-10-23**: drive logic lives in `Organization\DriveController`
- [ ] ⚠️ No separate street address field (only city + lat/long coordinates)
- [ ] ❌ No published/draft visibility field
- [ ] ❌ No audit fields (`created_by`, `cancelled_by`, `completed_at`, etc.)

---

## Donation Logging Module

- [ ] ❌ No eligibility screening/deferral reason/consent/vitals capture — by design so far, simple attendance + units only
- [ ] ❌ No RSVP data to compare attendance against (no RSVP system exists)
- [x] ✅ **FIXED**: donations table now shows the donor's real name, the entered `walk_in_name` labeled as "(walk-in)", or a generic "Walk-in" only when neither exists
- [ ] ❌ No per-unit expiry entry when logging a drive donation
- [ ] ❌ No RSVP endpoints
- [x] ✅ **FIXED**: added `deleteDonation()` controller method with stock reversal logic (decrements stock if donation was attended), plus delete button in donations table on drive show page
- [ ] ❌ No eligibility/deferral workflow
- [x] ✅ `walk_in_name` column + model fillable + Blade form field — **confirmed built in our session**
- [ ] ⚠️ Drive donations generating `blood_units`/`stock_movements` — not applicable until that system exists (see flag above)
- [ ] ❌ No expiry-date handling for drive-logged donations
- [ ] ❌ No screening/eligibility table
- [x] ✅ **FIXED**: added a `Rule::unique('drive_donations', 'donor_id')->where('drive_id', $drive->id)` validation rule to `logDonation()`, with a clear custom error message. Walk-in entries (no donor_id) are unaffected.

---

## Donation Drive Reports Module

- [x] ✅ Export button intentionally left disabled/"Coming soon" — **this was a deliberate choice we made** (real export logic was never built; we discussed adding `barryvdh/laravel-dompdf` later if wanted)
- [x] ✅ **FIXED**: added a conditional "Clear filters" link that appears whenever any filter is active, linking back to the base reports URL
- [x] ❌ **Confirmed, same root cause as the drives bug above**: report table reads `$drive->status`, which doesn't exist as a real column
- [ ] ❌ No export route (CSV/PDF)
- [ ] ❌ No per-drive detail export
- [ ] ❌ No analytics endpoints for date-range/type/attendance trends
- [x] ✅ **FIXED** — same migration as above, `donation_drives.status` now exists and is stored (not derived), so the Reports table's `$meta = $statusMeta[$drive->status]` now reflects a real value.

---

## Public Donation Drive Discovery and Donor Sign-up Module

> ⚠️ This is the donor-facing side (`DonationDriveController`, likely `/ui/findDonationDrive` + `ui.donationDriveDetails`) — **I never saw this controller's actual contents in our sessions**, only its route registration, so I genuinely can't confirm current state on any of these. Treat all as unverified.

- [x] ✅ **BUILT 2026-10-14**: the drive details CTA is a working "Sign up" / "Cancel sign-up" button
- [x] ✅ **FIXED**: share button now uses the Web Share API with clipboard-copy fallback
- [ ] ⚠️ Eligibility / what-to-bring lists are hardcoded in the view, not org/admin-managed
- [ ] ⚠️ "Blood types needed" derived from current org stock rather than the drive's actual target types — worth a real design decision here, not just a fix
- [x] ✅ **BUILT 2026-10-14**: sign-up and cancel routes (`ui.drives.signup`, `ui.drives.signup.cancel`), open to any member
- [x] ✅ **BUILT 2026-10-14**: the organization's drive page lists sign-ups; "Log donation" on a row fills the existing log form, and attendance is read from the logged donation
- [x] ✅ **BUILT 2026-10-14**: `bloodlink:update-drives` moves drives to ongoing and completed by date and sends the day-before reminder
- [ ] ❌ No share behavior (Web Share API or copy-link fallback)
- [ ] ❌ No org/admin controls for drive-specific eligibility instructions
- [ ] ❌ No RSVP table (`drive_id`, `user_id`, status, timestamps)
- [ ] ❌ No drive target-blood-types table/column
- [ ] ❌ No drive capacity/slots
- [ ] ❌ No drive-specific contact fields

---

## Donor Search Module

- [x] ✅ **FIXED**: `searchDonors()` now filters by `role='donor'` so search only returns actual donors, not all users
- [x] ✅ **FIXED**: search results enriched with `blood_type` and `verification_status` from `donorProfile` relationship; display format includes blood type and checkmark for verified donors
- [x] ⚪ **Not a bug — a deliberate decision we made together**: we explicitly chose **not** to restrict search to already-verified donors, because logging a donation is the mechanism that *creates* verification — restricting the search first would make that impossible for first-time donors. If this item gets "fixed" later, that reasoning needs to be preserved, not reversed.
- [ ] ❌ No separate requester-lookup endpoint for dispatch references

---

## Cross-cutting Audit, Notifications, and Consistency

- [x] ✅ **FIXED**: `AuditLog::record()` calls added to `confirmPriority`, `dispatchRequest` (both success and blocked paths), `storeDrive`, `logDonation`, `recordIntake`, and `updateStock` — org actions now log to the same `audit_logs` table as admin actions.
- [ ] ❌ Org staff never see requester/donor-facing confirmation states after their own actions
- [x] ✅ **FIXED**: Laravel database notifications wired up — `BloodRequestStatusUpdated` (priority confirmed / dispatched / awaiting stock) and `DonorVerificationUpdated` (approved / rejected) now fire real notifications, surfaced via the dashboard bell icon
- [x] ✅ **FIXED**: added `organization.audit.index` route + `organization/audit-log.blade.php` view, filtered to the logged-in org's own actions via `admin_id`; linked from the org sidebar
- [ ] ❌ No scheduled jobs for expiring requests or units
- [ ] ⚠️ Single consistent ledger for all stock-affecting actions — blocked on the `blood_units`/`stock_movements` decision
- [ ] ❌ No seeders/tests covering the full org workflow end-to-end
