# TODO: Organization Views and Routes Wiring Audit

Scope scanned:
- `resources/views/organization/`
- `resources/views/member/drives/show.blade.php`
- `resources/views/components/layouts/organization.blade.php`
- `routes/web.php`
- Related organization and donation-drive controllers/models/migrations

## Organization Access, Navigation, and Account Module

### Static or unwired UI elements
- Organization sidebar `Settings` menu item is `href="#"` and has no destination or form.
- Sidebar pending request badge expects `$pendingRequestCount`, but the layout does not compute or share it globally.
- Organization pages are protected by `auth` only at the route level; role/organization approval is enforced inside the controller, not consistently at middleware level.

### Missing controllers/routes
- Add an organization settings page route and controller action, for example `organization.settings.edit` and `organization.settings.update`.
- Add dedicated middleware for approved organization users instead of relying on each controller method to call the local `org()` guard.
- Add a view composer/service provider binding for sidebar counts such as pending requests and low-stock alerts.

### Database wiring needed
- Confirm `organizations` has all editable profile/settings fields that the settings page will expose.
- Add organization notification preference fields/table if settings include alerts, email, SMS, or stock thresholds.

---

## Organization Dashboard Module

### Static or unwired UI elements
- `View Stock` is only an anchor jump to `#stock`, not a separate workflow.
- `New Drive` opens a collapsible form, but the form only captures title, city, description, date, and time; it does not capture venue/address, latitude, or longitude even though the controller accepts coordinates.
- Dashboard stock display says stock is fully auto-tracked, but not all stock-affecting flows write to the unit/movement ledger yet.

### Missing controllers/routes
- Done 2026-10-23: the organization controller is split into `DashboardController`, `BloodRequestController`, `StockController`, `DriveController`, `DonorSearchController`, `ActivityLogController` and `SettingsController` (see CLAUDE.md).

### Database wiring needed
- Drive creation should store full venue/address and coordinates if public maps are expected to be accurate.
- Dashboard donation KPI currently counts donation records this week, not units collected; decide whether this should be record count or `units_donated` sum.

### Forecasting (tracked in `ROADMAP.md`)
- The demand panel and the stock-page outlook say so whenever the history includes demo requests (`DemandForecast::demoRequests`: notes starting `[Demo history]` or a requester ending `@bloodlink.demo`). Demo data must never be shown as real Philippine demand.
- The forecast shows its own past error next to "same as last period" once three past periods can be tested. The minimum of three is a working choice, not a published figure.

---

## Blood Requests Module

### Static or unwired UI elements
- Request expiry is shown as a hard-coded 30-day rule in the view, while the model has an `expires_at` cast. The UI does not use the database expiration date.
- Dispatch button fulfills a request directly but does not show which physical blood units/batches were dispatched.
- `awaiting_stock` requests show `Queued`, but there is no visible queue workflow, stock-match retry action, or notification to requesters.
- Proof document link exists, but there is no visible fallback/error UX if the file is missing from storage.

### Missing controllers/routes
- Add action to retry/fulfill `awaiting_stock` requests when stock becomes available.
- Add action to expire requests automatically or manually based on `expires_at`.
- Add notification/action route for requesters when an organization confirms priority, queues, dispatches, or rejects a request.
- Add a detailed organization-side request show page if staff need full request notes, document preview, request history, and stock match context.

### Database wiring needed
- `dispatchRequest` decrements `blood_stock` directly but does not mark `blood_units` as used and does not create a `stock_movements` row. This bypasses FIFO unit tracking and makes the movement log incomplete.
- Add a request dispatch/fulfillment table or enhance `stock_movements.reference` so each fulfilled request is linked to the exact request and units used.
- Use `blood_requests.expires_at` consistently instead of view-level hard-coded expiration math.
- Add fields for dispatch metadata if needed: dispatched_at, dispatched_by, fulfilled_units, partial fulfillment status, recipient/hospital confirmation.

---

## Blood Stock and Unit Ledger Module

### Static or unwired UI elements
- `Record Intake` source `Donation drive / registered donor` uses a donor/user search, but the label suggests drive linkage. There is no drive picker, and selected `reference_id` is treated as a user ID if it exists.
- `Walk-in Donor Name` field exists in the intake form, but the controller does not validate or store `walk_in_name` for blood units or movements.
- Done 2026-11-03: transfers name the facility (`transfer_from` on intake, `transfer_to` on dispatch), suggested from verified facilities by `organization.facilities.search` or typed. No partner transfer record, by choice.
- Done 2026-11-03: the typed request number is gone from Log dispatch; a request picker (`organization.requests.search`) opens the request's page, where it is dispatched.
- `Priority Dispatch` on expiring units marks a unit used, but does not link the dispatch to a request, hospital, or recipient.
- `updateStock` route/action still exists although the UI says stock is not manually adjusted.

### Missing controllers/routes
- Done 2026-10-28: count corrections on `organization.stock.count`, with a reason and an audit entry.
- Done 2026-11-03 for requests (`organization.requests.search`) and facilities (`organization.facilities.search`). A drive search is not built: drive donations are logged from the drive's own page.
- Add route/controller action to reconcile stock counts from `blood_units` and `stock_movements`.
- Add scheduled command/controller logic to expire units automatically when `expires_at` passes.

### Database wiring needed
- `blood_units` does not store `walk_in_name`, drive donation ID, stock movement ID, request ID, or transfer reference. Add nullable linkage fields if those references are required.
- `stock_movements` has only a string `reference`; consider polymorphic references or columns such as `blood_unit_id`, `blood_request_id`, `drive_donation_id`, `reason`, and `metadata`.
- `recordIntake` creates one `blood_units` row per unit and a movement, but does not preserve walk-in donor name.
- `logDonation` increments `blood_stock` but does not create corresponding `blood_units` with expiry dates and does not create `stock_movements`; this breaks the FIFO/expiration model.
- `dispatchRequest` decrements aggregate stock only; it should consume oldest eligible `blood_units`, update statuses, and create `stock_movements` records.
- Expired units are only handled when manually discarded; add a scheduled expiration process that updates unit statuses and aggregate stock.
- Add database constraints/indexes for unit lifecycle queries if stock volume grows.

---

## Donation Drives - Organization Management Module

### Static or unwired UI elements
- Drive list supports create and view only; there are no edit, cancel, complete, publish/unpublish, or delete actions.
- New drive forms do not expose latitude/longitude or exact venue/address even though public detail pages render a map.
- Drive status badges are rendered in reports/detail pages, but the `donation_drives` migration and model fillable list do not include a `status` column.
- `donation-drive-show` contains CSS for disabled/mock UI that is no longer visibly used, indicating leftover design-mode styling.

### Missing controllers/routes
- Add routes/actions for drive edit/update, cancel, complete, and delete.
- Add route/action for managing drive status transitions.
- Add route/action for importing/exporting drive attendance/donation records.
- Consider a dedicated organization donation-drive controller instead of placing all drive actions in the dashboard controller.

### Database wiring needed
- Add `status` to `donation_drives` with allowed values such as upcoming, ongoing, completed, cancelled.
- Add venue/address fields to `donation_drives` instead of falling back to organization facility address or city.
- Add published/visibility fields if organizations can draft drives before public display.
- Add audit fields for drive lifecycle changes: created_by, updated_by, cancelled_by, completed_at.

---

## Donation Logging Module

### Static or unwired UI elements
- Donation logging has donor search and walk-in name, but no eligibility screening, deferral reason, consent, hemoglobin/vitals, or staff notes.
- Attendance field allows no-show records, but there is no separate registration/RSVP data to compare against.
- Logged donation table shows donor as `Walk-in` even if a walk-in name was recorded; it does not display `walk_in_name`.
- Units donated can be any integer without per-unit expiry entry; the UI does not capture expiry date for drive donations.

### Missing controllers/routes
- Add endpoints for donor registration/RSVP to a drive.
- Add endpoints for editing/correcting/removing a donation record.
- Add eligibility/deferral workflow if donation screening is part of the system.

### Database wiring needed
- `drive_donations.walk_in_name` exists via later migration/model fillable, but the table view does not display it.
- Drive donations should generate `blood_units` records and `stock_movements` when attended donations are logged.
- Add expiry date handling for donations logged through a drive.
- Add screening/eligibility fields or a separate donation screening table if required.
- Add uniqueness/validation rules if one donor should not be logged multiple times for the same drive without explicit override.

---

## Donation Drive Reports Module

### Static or unwired UI elements
- `Export` button is disabled and marked `Coming soon`.
- Report filters submit to the controller and work for listed fields, but there is no reset button.
- Report table assumes a `status` property even though the migration does not define it.

### Missing controllers/routes
- Add export route/controller action for CSV/PDF report download.
- Add route/controller action for report detail exports per drive.
- Add optional analytics endpoints for date ranges, blood type breakdowns, and donor attendance trends.

### Database wiring needed
- Add and backfill `donation_drives.status` or derive status consistently from dates.
- Store reportable metrics in queryable tables or views if reporting becomes expensive.

---

## Public Donation Drive Discovery and Donor Sign-up Module

### Static or unwired UI elements
- Public drive detail CTA is disabled: `Sign-up Coming Soon`.
- Share icon button has no JavaScript or route-backed behavior.
- Eligibility and what-to-bring lists are hard-coded in the view, not managed by organizations/admins.
- Blood types needed are derived from organization stock available, which may not represent what the drive actually wants to collect.

### Missing controllers/routes
- Add donor sign-up/RSVP routes for a drive.
- Add route/action for cancelling donor RSVP or marking donor attendance from RSVP.
- Add share behavior, either Web Share API JavaScript or copy-link fallback.
- Add admin/organization controls for drive-specific eligibility instructions and required documents if these vary by organization.

### Database wiring needed
- Add drive registrations/RSVP table with `drive_id`, `user_id`, status, registered_at, cancelled_at, attended_at.
- Add drive target blood types table or JSON column so drive needs are not inferred from current stock.
- Add drive capacity/slots if scheduling is needed.
- Add public contact fields specific to a drive if the organization facility phone/address is insufficient.

---

## Donor Search Module

### Static or unwired UI elements
- Donor search labels say donor/requester, but the endpoint searches all users by name/email.
- No indication whether a returned user is an approved donor, requester, or ordinary account.

### Missing controllers/routes
- Add dedicated donor lookup endpoint scoped to approved donors when logging donations.
- Add separate requester lookup endpoint for stock dispatch references if needed.

### Database wiring needed
- Join/search against `donor_profiles` and filter by verification status, availability, and blood type where appropriate.
- Return donor metadata such as blood type and verification status to help staff select the correct record.

---

## Cross-cutting Audit, Notifications, and Consistency

### Static or unwired UI elements
- Many successful workflows only flash a success message; there is no audit trail view for organization actions.
- Organization staff do not see requester/donor notifications or confirmation states after key actions.

### Missing controllers/routes
- Add notification dispatching for request priority confirmation, fulfillment, drive sign-up, donation logged, and stock shortage/expiry alerts.
- Add organization audit-log views or filters if admins/staff need to review activity.
- Add background jobs/commands for expiring requests and expiring blood units.

### Database wiring needed
- Ensure all stock-affecting actions write to the same ledger (`blood_units` + `stock_movements`) and keep `blood_stock` as a derived or consistently updated aggregate.
- Add audit logs for approval, stock movement, request dispatch, drive changes, and donation corrections.
- Add tests/seeders that cover the full organization workflow: create drive, donor signs up, organization logs donation, stock unit created, request dispatched FIFO, movement logged, request fulfilled.



### Fix Login routes
The login and registration routing in this Laravel project is broken. I don't have the exact error message in front of me right now, so your first job is to find it, not guess at it.

Context you need

This project has a 3-portal login system: donor/requester, organization, and admin all log in through the same form, with a hidden portal field distinguishing them, likely handled in a custom AuthenticatedSessionController or similar. Registration has two separate flows:

Normal donor/requester registration (Breeze's default, possibly customized)
A multi-step organization registration wizard at auth/registerOrganization, handled by OrganizationRegisteredUserController, which creates both a User and an Organization row together
Step 1 — Reproduce and identify the actual error

Before changing anything:

Open routes/web.php and routes/auth.php and list every route related to login and registration — note each route's name, URI, and controller/closure.
Check for duplicate or conflicting route names — e.g. two different routes both trying to use the name login, or a route defined twice with different handlers.
Check every Blade file that calls route('login'), route('register'), route('auth.registerOrganization'), or similar — confirm each of those route names actually exists and matches what's registered. A common failure mode here: a Blade file references a route name that was renamed or removed when the 3-portal system or the org registration wizard was added, but not every reference was updated.
Check the portal hidden field handling in the login form/controller — confirm the post-login redirect logic (wherever it decides "donor goes to /dashboard, org goes to /organization/dashboard, admin goes to /admin") references real, currently-existing route names.
Try actually hitting /login and /register (and the org registration flow) yourself if you can run the dev server, and capture the literal error Laravel shows (exact exception class, file, and line — not a paraphrase).
Step 2 — Report before fixing

Tell me exactly what's broken and where (route name, file, line) before you start changing code. If there are multiple distinct issues, list all of them first rather than fixing one and assuming that's the whole problem.

Step 3 — Fix

Once confirmed, fix each issue. Keep these constraints in mind:

Don't rename working route names just for tidiness — only fix what's actually broken, to avoid introducing new breakage elsewhere that references the names you'd be changing.
If the 3-portal redirect logic is the issue, make sure all three destinations (donor dashboard, organization dashboard, admin dashboard) are tested, not just the one that happened to be reported broken.
If this touches the same area as the EnsureOrganizationApproved middleware or the recent dashboard/sidebar fix from earlier in this session, double check your fix here doesn't reintroduce that 403 issue for non-org accounts.
After fixing, re-verify: donor registration → login → correct dashboard; organization registration (multi-step wizard) → login → correct dashboard or pending-verification status page; admin login → correct dashboard.

Report back with a summary of what was actually broken and what you changed.