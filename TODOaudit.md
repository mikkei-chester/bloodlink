# TODO: Organization Views and Routes Wiring Audit (checkbox-tracked)

Legend: ✅ confirmed done in our sessions &nbsp;|&nbsp; ⚠️ unknown/unverified — may be done elsewhere, needs you to check &nbsp;|&nbsp; ❌ confirmed not started

---

## Organization Access, Navigation, and Account Module

- [ ] ❌ Sidebar `Settings` menu item is `href="#"` — no destination or form
- [ ] ❌ Sidebar pending-request badge expects `$pendingRequestCount`, not computed/shared anywhere
- [ ] ❌ Pages protected by `auth` only at route level; org-approval check lives inside each controller method (`abort_unless` pattern) rather than dedicated middleware
- [ ] ❌ Add `organization.settings.edit` / `organization.settings.update` route + controller
- [ ] ❌ Add dedicated middleware for approved-org users instead of the repeated `org()` guard call
- [ ] ❌ Add a view composer/service binding for sidebar counts (pending requests, low stock)
- [x] ⚠️ `organizations` table already has editable profile fields (`org_name`, `phone`, `representative`, `position`, `description`, `facility_*`, lat/long — all added during the registration wizard build) — **but no settings page exists yet to edit them post-registration**
- [ ] ❌ Notification preference fields/table (alerts, email, SMS, stock thresholds) — don't exist

---

## Organization Dashboard Module

- [ ] ❌ `View Stock` is just an anchor jump to `#stock`, not a real workflow
- [ ] ❌ `New Drive` form only captures title/city/description/date/time — doesn't capture venue/address/lat/long, even though `storeDrive()` validation accepts them
- [ ] ⚠️ "Stock is fully auto-tracked" messaging vs. not all stock-affecting flows writing to a ledger — **depends on whether `blood_units`/`stock_movements` exist in your current schema; see note at top**
- [ ] ❌ Dashboard controller is monolithic (`Organization\DashboardController` does everything) — not split into request/stock/drive sub-controllers
- [ ] ❌ Drive creation doesn't store full venue/address/coordinates
- [x] ❌ **Confirmed real bug**: `donationsThisWeek` stat counts `DriveDonation` *records*, not `units_donated` sum — should be `->sum('units_donated')` not `->count()`

---

## Blood Requests Module

- [x] ❌ **Confirmed real bug**: request expiry hardcoded as `$requestExpiryDays = 30` in the Blade file instead of using the actual `blood_requests.expires_at` column
- [ ] ❌ Dispatch doesn't show which physical units were dispatched (no unit-level tracking exists)
- [ ] ❌ `awaiting_stock` requests show "Queued" with no retry/notify workflow
- [ ] ❌ Proof-document link has no fallback UX if the file is missing from storage
- [ ] ❌ No retry/fulfill action for `awaiting_stock` requests
- [ ] ❌ No auto/manual expire action using `expires_at`
- [ ] ❌ No notification to requester when priority confirmed / dispatched / queued
- [ ] ❌ No detailed org-side single-request show page (only list + inline confirm/dispatch)
- [x] ❌ **Confirmed matches our actual code**: `dispatchRequest()` just decrements the aggregate `blood_stock` row — no per-unit tracking, no movement log
- [ ] ❌ No dispatch/fulfillment linkage table connecting a request to the exact stock it consumed
- [ ] ❌ Dispatch metadata (dispatched_at, dispatched_by, partial fulfillment, recipient confirmation) — none of this exists

---

## Blood Stock and Unit Ledger Module

> ⚪ **DECIDED: out of scope.** We deliberately chose to keep the simple aggregate `blood_stock` counter rather than build a full `blood_units`/`stock_movements` ledger — not worth the build time for a capstone given it doesn't change user-facing behavior. Everything below is intentionally **not being fixed**, not a bug backlog. If asked in a defense: "we track aggregate stock per blood type; a full batch/expiry ledger is a noted future enhancement."

- [ ] ⚠️ `Record Intake` source field (`donation drive / registered donor`) uses donor/user search but doesn't actually link to a drive
- [ ] ⚠️ `Walk-in Donor Name` on the *intake* form (different from the drive-donation walk-in name we built) — not validated/stored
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

- [ ] ❌ No edit/cancel/complete/publish/delete actions for drives — create + view only
- [ ] ❌ New drive form missing lat/long/venue (duplicate of dashboard item above)
- [x] ✅ **FIXED**: added `status` enum column (`upcoming`/`ongoing`/`completed`/`cancelled`, default `upcoming`) to `donation_drives` via migration; added to `DonationDrive` fillable; added `updateDriveStatus()` controller method + `organization.drives.status` route so status can actually be changed later. Still need: a Blade control (dropdown/buttons) on the Show page for staff to actually set it — UI piece not done yet.
- [ ] ⚠️ Leftover disabled/mock CSS (`.quick-add .chip-btn`, etc.) in `donation-drive-show.blade.php` — we removed the markup that used these classes but never explicitly cleaned the now-unused CSS rules
- [ ] ❌ No edit/update/cancel/complete/delete routes
- [ ] ❌ No status-transition route (blocked by missing `status` column above)
- [ ] ❌ No import/export for attendance records
- [ ] ❌ Drive logic still lives in `Organization\DashboardController`, not a dedicated controller
- [ ] ❌ No venue/address fields on `donation_drives`
- [ ] ❌ No published/draft visibility field
- [ ] ❌ No audit fields (`created_by`, `cancelled_by`, `completed_at`, etc.)

---

## Donation Logging Module

- [ ] ❌ No eligibility screening/deferral reason/consent/vitals capture — by design so far, simple attendance + units only
- [ ] ❌ No RSVP data to compare attendance against (no RSVP system exists)
- [x] ❌ **Confirmed real gap**: the donations table shows `Walk-in` for any donation with no linked donor, but never displays `$donation->walk_in_name` even when it was actually entered — the column exists (`drive_donations.walk_in_name`, confirmed built) but the Blade view never reads it
- [ ] ❌ No per-unit expiry entry when logging a drive donation
- [ ] ❌ No RSVP endpoints
- [ ] ❌ No edit/correct/remove action for a logged donation
- [ ] ❌ No eligibility/deferral workflow
- [x] ✅ `walk_in_name` column + model fillable + Blade form field — **confirmed built in our session**
- [ ] ⚠️ Drive donations generating `blood_units`/`stock_movements` — not applicable until that system exists (see flag above)
- [ ] ❌ No expiry-date handling for drive-logged donations
- [ ] ❌ No screening/eligibility table
- [ ] ❌ No uniqueness check preventing the same donor being logged twice for one drive

---

## Donation Drive Reports Module

- [x] ✅ Export button intentionally left disabled/"Coming soon" — **this was a deliberate choice we made** (real export logic was never built; we discussed adding `barryvdh/laravel-dompdf` later if wanted)
- [ ] ❌ No reset button for report filters (only Search/Status/Date + "Go")
- [x] ❌ **Confirmed, same root cause as the drives bug above**: report table reads `$drive->status`, which doesn't exist as a real column
- [ ] ❌ No export route (CSV/PDF)
- [ ] ❌ No per-drive detail export
- [ ] ❌ No analytics endpoints for date-range/type/attendance trends
- [x] ✅ **FIXED** — same migration as above, `donation_drives.status` now exists and is stored (not derived), so the Reports table's `$meta = $statusMeta[$drive->status]` now reflects a real value.

---

## Public Donation Drive Discovery and Donor Sign-up Module

> ⚠️ This is the donor-facing side (`DonationDriveController`, likely `/ui/findDonationDrive` + `ui.donationDriveDetails`) — **I never saw this controller's actual contents in our sessions**, only its route registration, so I genuinely can't confirm current state on any of these. Treat all as unverified.

- [ ] ⚠️ Public drive detail CTA disabled: "Sign-up Coming Soon"
- [ ] ⚠️ Share icon has no JS/route behavior
- [ ] ⚠️ Eligibility / what-to-bring lists are hardcoded in the view, not org/admin-managed
- [ ] ⚠️ "Blood types needed" derived from current org stock rather than the drive's actual target types — worth a real design decision here, not just a fix
- [ ] ❌ No donor RSVP/sign-up routes
- [ ] ❌ No cancel-RSVP or mark-attended-from-RSVP routes
- [ ] ❌ No share behavior (Web Share API or copy-link fallback)
- [ ] ❌ No org/admin controls for drive-specific eligibility instructions
- [ ] ❌ No RSVP table (`drive_id`, `user_id`, status, timestamps)
- [ ] ❌ No drive target-blood-types table/column
- [ ] ❌ No drive capacity/slots
- [ ] ❌ No drive-specific contact fields

---

## Donor Search Module

- [x] ❌ **Confirmed real gap**: labels say "donor/requester" but `searchDonors()` searches **all users** regardless of role
- [x] ❌ **Confirmed real gap**: search results return only `id/name/email` — no indicator of verification status or blood type
- [x] ⚪ **Not a bug — a deliberate decision we made together**: we explicitly chose **not** to restrict search to already-verified donors, because logging a donation is the mechanism that *creates* verification — restricting the search first would make that impossible for first-time donors. If this item gets "fixed" later, that reasoning needs to be preserved, not reversed.
- [ ] ❌ No separate requester-lookup endpoint for dispatch references
- [ ] ⚠️ Enriching search results with blood type / verification badge (as a *display* enhancement, not a query restriction) — reasonable, not yet built

---

## Cross-cutting Audit, Notifications, and Consistency

- [x] ⚠️ **Partially true**: `audit_logs` table + model **does exist and is wired** (confirmed built, logs admin approve/reject/role-change/delete actions) — **but it only covers admin-side actions**, not organization-side actions (confirm priority, dispatch, post drive, log donation). Worth deciding whether org actions should log to the same table.
- [ ] ❌ Org staff never see requester/donor-facing confirmation states after their own actions
- [ ] ❌ No notification dispatching system at all (flagged earlier too — recommended Laravel's built-in DB notifications, never built)
- [ ] ❌ No org-facing audit-log view (ties to the admin-only scope above)
- [ ] ❌ No scheduled jobs for expiring requests or units
- [ ] ⚠️ Single consistent ledger for all stock-affecting actions — blocked on the `blood_units`/`stock_movements` decision
- [ ] ❌ No seeders/tests covering the full org workflow end-to-end

---

## 🎯 Suggested first fixes (highest value, least ambiguous)

These are the items with **confirmed, unambiguous bugs** and no open design question blocking them — good starting points:

1. **Add `status` to `donation_drives`** — or decide to derive it from dates instead of storing it. This single gap is why *both* the Show page and Reports page badges are unreliable.
2. **Fix `donationsThisWeek`** to sum `units_donated` instead of counting rows.
3. **Fix the hardcoded 30-day expiry** in Blood Requests to use the real `expires_at` column.
4. **Display `walk_in_name`** in the donations table when there's no linked donor (the data's already there, just not rendered).
5. **Decide on the `blood_units`/`stock_movements` question** before touching anything else in the Stock module — this single decision reshapes a large chunk of the remaining list.