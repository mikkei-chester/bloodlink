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

- `.env.example` defaults to SQLite, but the project runs on MySQL (database `bloodlink`); set the `DB_*` values per the README.
- Tests run on in-memory SQLite (`phpunit.xml`). The migration `2026_09_18_065719_modify_blood_requests_table.php` uses a raw MySQL `ALTER TABLE ... MODIFY ... ENUM` statement, so anything using `RefreshDatabase` may fail on SQLite. Only the Breeze tests exist; there are no tests or seeders for the organization/admin workflows.
- Never run `migrate:fresh` or delete data without asking. Never edit a migration that has already run; add a new one.

## Architecture

### Three portals, one `users` table

`users.role` is only `donor | requester | admin`. An organization is **not** a role: it is a normal user that also has an `organizations` row (`org_type`: hospital, blood_bank, ngo, other). The hierarchy is overlapping: one user can have a `donor_profiles` row, an `organizations` row, and be an admin at once. Admin has no child table.

Login is a single form with a `portal` field (`AuthenticatedSessionController::store`) that decides where to redirect and rejects accounts that do not qualify for the chosen portal.

| Portal | Route prefix / name | Layout component | Access control |
|---|---|---|---|
| Donor / requester | `/ui/*`, `ui.` (plus `/dashboard`, `requests.*`) | `<x-landingPage.sidebar>` | `auth` |
| Organization | `/organization/*`, `organization.` | `<x-landingPage.orgSidebar>` | `auth` + `org.approved` (`EnsureOrganizationApproved`, aliased in `bootstrap/app.php`) |
| Admin | `/admin/*`, `admin.` | `<x-landingPage.adminSidebar>` | `auth` only at the route level; each controller action calls `abort_unless(auth()->user()->role === 'admin', 403)` |

There is no admin middleware and there are no policies. New admin actions must add the `abort_unless` role check themselves, and organization actions that take a route-bound model must check ownership (`abort_unless($model->organization_id === $org->id, 403)`).

Public pages use `<x-landingPage.navigationAndFooter>`; auth pages use the Breeze `<x-guest-layout>`. Each sidebar layout loads Vite assets and exposes `@stack('scripts')`. `OrgSidebarComposer` (registered in `AppServiceProvider`) injects pending-request and low-stock badge counts into the org sidebar.

### Organization module

Nearly all organization behaviour lives in one large controller, `app/Http/Controllers/Organization/DashboardController.php`: dashboard, blood requests, stock, donation drives, drive reports, donor search, audit log, and settings. Splitting it is a known open item, not something to do in passing.

- **Verification**: organizations and donor profiles each have `verification_status` (`pending | approved | rejected`), approved by an admin. An unapproved organization is redirected to `organizations.show` on login and gets a 403 from every `organization.*` route.
- **Blood request flow**: status is `open → awaiting_stock → fulfilled | expired`. An organization must confirm priority (`confirmPriority`) before `dispatchRequest` will run. Dispatch decrements the aggregate `blood_stock` row, or sets `awaiting_stock` if there is not enough. Each transition notifies the requester through database notifications (`BloodRequestStatusUpdated`), shown by the dashboard bell.
- **Donor verification by donation**: `logDonation` on a drive, when `attended` is true, increments stock and upserts the donor's profile to `approved`. For this reason donor search is intentionally not limited to verified donors. Do not "fix" that.
- **Stock has two overlapping models**: the aggregate `blood_stock` counter (one row per organization and blood type) is what requests, drives, the dashboard, and the sidebar read and write. The stock page's intake, dispatch, and unit-action endpoints also write `blood_units` and `stock_movements`. `TODOaudit.md` records the full unit ledger as out of scope, and `.zoorules` leaves the choice between the two as an unfilled placeholder. Ask before extending either side; drive donations and request dispatch do not create unit or movement rows.
- **Audit log**: `AuditLog::record($action, $description)` writes to `audit_logs` with `admin_id = auth()->id()`. Despite the column name it is used for organization actions too; the org audit page filters by that column.

### Other notes

- `TODO.md` and `TODOaudit.md` track what is built, what is deliberately out of scope, and what is unverified. Read `TODOaudit.md` before changing organization features.
- `plans/` holds ERD/EERD drafts and migration notes. Many are superseded drafts; the migrations are the source of truth.
- Brand colours are Sass variable overrides in `resources/css/app.scss`, set before Bootstrap is imported.

## Conventions (from `.zoorules`)

### Laravel

- Models declare fillable fields with the `#[Fillable([...])]` attribute directly above the class line. Never use `protected $fillable`.
- Route names inherit group prefixes (`ui.`, `admin.`, `organization.`). Confirm with `php artisan route:list` before referencing one.
- A page that needs data uses a controller. `Route::view` and closures are for fully static pages only. No hardcoded placeholder arrays in Blade.
- Page JavaScript goes in `@push('scripts')`, never inline in the page body.
- State-changing actions call `AuditLog::record()`.
- Uploaded documents live on the private `local` disk and are served through an authorized controller route, not `Storage::url()`.
- Carbon 3: `diffInDays()` returns a float. Cast with `(int) floor()` before displaying.
- Validation `in:` lists must match the migration enums. Read the existing migrations before adding a column or table.

### Data modelling and ERD work

- Derive entities, subtypes, and enum values from what the migrations actually contain. Never invent tables, columns, or enum values. Label anything not in the code as a proposal.
- Target 3NF. State the `cascadeOnDelete` or `nullOnDelete` choice for every foreign key.
- Do not model "organization" or "facility" as a user role, and draw the User hierarchy as overlapping (see above).
