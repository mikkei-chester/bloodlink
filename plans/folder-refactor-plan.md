# Folder refactor plan (2026-10-24)

Goal: make it obvious from the path which portal owns a file. Moves and renames only. No route name, URL, behaviour, style or copy changes. Status: **done** (2026-10-25, branch `refactor/folder-layout`, all 8 batches including the split). Historical records in `plans/audit/` and `plans/todofixes.md` keep the old paths on purpose.

Findings from the inspection that shape the plan:

- No test refers to a controller class or a view name (only `assertViewHas` on data), so the tests will catch broken references but need no edits themselves.
- Route names such as `ui.findDonationDrive` and `auth.registerOrganization` keep their old spelling. Only the files behind them change.
- The top-level `OrganizationController` is two controllers in one: the applicant's page (`show`, `resubmit`) and the admin verification queue (`adminIndex`, `approve`, `reject`, `adminDocument`). It also shares its name with the base class `Organization\OrganizationController`.
- `app/View/Components/Composers/` holds view composers, not components.
- Nothing in `vite.config.js` or `app.scss` names a view path.

## 1. Current tree by portal

```
MEMBER (donor / requester)
  app/Http/Controllers/  ActivityLogController, BloodRequestController, DashboardController,
                         DonationDriveController (also the public /find-drive page),
                         DonorPageController, DonorRegisteredUserController (donor card;
                         show is also opened by admins), DriveSignupController
  resources/views/ui/    dashboard, findDonationDrive, donationDriveDetails, request-donation,
                         my-requests, donation-history, activity-log, profile, partials/ui
  resources/views/requests/index          (open requests)
  resources/views/donors/create, show     (donor card)
  resources/views/components/landingPage/sidebar

ORGANIZATION
  app/Http/Controllers/Organization/      13 area controllers + OrganizationController (base class)
  app/Http/Controllers/OrganizationController   (applicant page + admin verification, see above)
  resources/views/organization/           14 pages, flat, mixed names (blood-stock, donation-drive-show, audit-log)
  resources/views/organization/partials/  ui, demand-forecast, drive-detail-fields
  resources/views/organizations/show      (application page, guest layout)
  resources/views/components/landingPage/orgSidebar
  app/View/Components/Composers/OrgSidebarComposer

ADMIN
  app/Http/Controllers/Admin/             AuditLog, Dashboard, Donor, Export, Notification, User
  resources/views/admin/                  dashboard, notifications, audit/, donors/, organizations/, users/, partials/ui
  resources/views/components/landingPage/adminSidebar
  app/View/Components/Composers/AdminSidebarComposer

PUBLIC
  app/Http/Controllers/LandingPageController
  resources/views/landingPage/            home, about, faq, find-drive, terms, privacy, partials/legal-style
  resources/views/components/landingPage/navigationAndFooter
  resources/views/errors/

AUTH
  app/Http/Controllers/Auth/              Breeze controllers
  app/Http/Controllers/OrganizationRegisteredUserController
  resources/views/auth/                   login, register, registerOrganization, ...
  resources/views/layouts/guest + app/View/Components/GuestLayout

SHARED (all signed-in portals)
  app/Http/Controllers/ProfileController, ProfileAvatarController   (Account Settings)
  resources/views/profile/edit, profile/partials/avatar-form
  resources/views/partials/checkin-qr, notification-list
  resources/views/components/avatar, brand-mark, input-error, auth-session-status
```

## 2. Proposed moves

### Controllers

| Old | New | Reason | Also touches |
|---|---|---|---|
| `Controllers/ActivityLogController` | `Controllers/Member/ActivityLogController` | member page | `routes/web.php` import |
| `Controllers/BloodRequestController` | `Controllers/Member/BloodRequestController` | member pages; ends the clash with the Org one | `routes/web.php`; CLAUDE.md "Donor responses" line |
| `Controllers/DashboardController` | `Controllers/Member/DashboardController` | member dashboard | `routes/web.php` (alias `UserDashboardController` → `MemberDashboardController`) |
| `Controllers/DonationDriveController` | `Controllers/Member/DonationDriveController` | member drive pages (keeps `publicIndex`, see §3) | `routes/web.php`; TODOaudit.md:115 |
| `Controllers/DonorPageController` | `Controllers/Member/DonorPageController` | member pages | `routes/web.php` |
| `Controllers/DriveSignupController` | `Controllers/Member/DriveSignupController` | member action | `routes/web.php`; CLAUDE.md "Drive sign-ups" |
| `Controllers/DonorRegisteredUserController` | `Controllers/Member/DonorCardController` | it manages the donor card, not a registered user | `routes/web.php` (4 routes) |
| `Controllers/ProfileController` | `Controllers/Account/ProfileController` | Account Settings, used by every account type | `routes/web.php` |
| `Controllers/ProfileAvatarController` | `Controllers/Account/ProfileAvatarController` | same | `routes/web.php` |
| `Controllers/OrganizationRegisteredUserController` | `Controllers/Auth/OrganizationRegisteredUserController` | sits next to Breeze's `RegisteredUserController` | `routes/web.php`; TODO.md:223 |
| `Controllers/LandingPageController` | `Controllers/Site/LandingPageController` | public pages (`Site`, since `Public` is a PHP keyword) | `routes/web.php` |
| `Controllers/OrganizationController` | **split**: `Admin/OrganizationController` (`adminIndex`, `approve`, `reject`, `adminDocument`) + `Organization/ApplicationController` (`show`, `resubmit`) | one class serves two portals and shares a name with the org base class | `routes/web.php` (7 routes); CLAUDE.md "Verification". **Splitting a class: needs your explicit OK** |

After this, the only file left at the top of `app/Http/Controllers/` is `Controller.php`.

### Other app code

| Old | New | Reason | Also touches |
|---|---|---|---|
| `app/View/Components/Composers/*SidebarComposer` | `app/View/Composers/*SidebarComposer` | composers are not components | `AppServiceProvider` imports |

### Layout components (tag rename)

| Old | New tag | Also touches |
|---|---|---|
| `components/landingPage/sidebar` | `<x-layouts.member>` | 10 member pages |
| `components/landingPage/orgSidebar` | `<x-layouts.organization>` | 13 org pages |
| `components/landingPage/adminSidebar` | `<x-layouts.admin>` | 7 admin pages |
| `components/landingPage/navigationAndFooter` | `<x-layouts.site>` | 6 public pages |

Also: `AppServiceProvider` composer registration strings (`components.landingPage.*`), the `$layout` strings in `ProfileController` and `DonorRegisteredUserController`, CLAUDE.md lines 47–53, TODO.md:6, TODOaudit.md:10.

### Views: member

| Old | New |
|---|---|
| `ui/dashboard` | `member/dashboard` |
| `ui/findDonationDrive` | `member/drives/index` |
| `ui/donationDriveDetails` | `member/drives/show` |
| `ui/request-donation` | `member/requests/create` |
| `ui/my-requests` | `member/requests/mine` |
| `requests/index` | `member/requests/open` |
| `ui/donation-history` | `member/donation-history` |
| `ui/activity-log` | `member/activity` |
| `ui/profile` | `member/profile` |
| `donors/create` | `member/donor-card/create` |
| `donors/show` | `member/donor-card/show` |
| `ui/partials/ui` | `member/partials/ui` |

Touches: the `view()` calls in the member controllers, `@include('ui.partials.ui')` in 9 views, CLAUDE.md lines 79–80, TODO.md:5, TODOaudit.md:115.

### Views: public, auth, applicant

| Old | New | Touches |
|---|---|---|
| `landingPage/*` (6 pages + `partials/legal-style`) | `site/*` | `LandingPageController`, `DonationDriveController::publicIndex`, `routes/web.php` lines 44–46, 2 `@include`s |
| `auth/registerOrganization` | `auth/register-organization` | `OrganizationRegisteredUserController` |
| `organizations/show` | `organization/application` | `OrganizationController::show` (or `ApplicationController`) |

### Views: organization, grouped by area like the controllers

| Old | New |
|---|---|
| `organization/blood-requests` | `organization/requests/index` |
| `organization/blood-request-show` | `organization/requests/show` |
| `organization/blood-stock` | `organization/stock/index` |
| `organization/stock-movements` | `organization/stock/movements` |
| `organization/donation-drive` | `organization/drives/index` |
| `organization/donation-drive-create` | `organization/drives/create` |
| `organization/donation-drive-show` | `organization/drives/show` |
| `organization/donation-report` | `organization/drives/reports` |
| `organization/check-in` | `organization/drives/check-in` |
| `organization/audit-log` | `organization/activity` |

`dashboard`, `notifications`, `settings` and `partials/` stay where they are. Touches the `view()` calls in 6 org controllers and TODO.md:4.

## 3. Considered and rejected

- Renaming route names (`ui.*`, `auth.registerOrganization`) to match: forbidden; links, tests and redirects depend on them.
- Splitting `DonationDriveController::publicIndex` into `Site/`: that is a class split, and too small to be worth it.
- Folding `layouts/guest` + `GuestLayout` into `components/layouts/guest`: it would delete the class. Breeze convention; leave it.
- Renaming `profile/` to `account/`: Breeze convention and route names `profile.*`; the gain is small.
- Moving the org `partials/` into area folders: `ui` and `demand-forecast` are shared with the admin and member views.
- Grouping `app/Support/` (13 classes) or `app/Notifications/` into subfolders: still easy to scan at this size.
- `admin/notifications` → `admin/notifications/index`: cosmetic only.
- Moving `routes/console.php` schedule code: not a folder problem.

## 4. Batches (each one commits on its own and leaves the tests green)

1. **Composers** → `app/View/Composers`. 3 files.
2. **Member controllers** → `Member/` (includes `DonorCardController` rename). ~9 files.
3. **Account, Auth and Site controllers.** ~5 files.
4. **Split `OrganizationController`** into `Admin/OrganizationController` + `Organization/ApplicationController`. Only with your OK; if you say no, it moves whole to `Admin/OrganizationController` with the applicant methods unchanged.
5. **Layout components** → `<x-layouts.*>`. ~42 files, mechanical.
6. **Member views** → `member/`. ~20 files.
7. **Public, auth and applicant views.** ~12 files.
8. **Organization views** into area folders. ~16 files.

Every batch: save `route:list --json` first, `git mv`, fix references, `composer dump-autoload`, `view:clear`, diff `route:list` (only the controller class column may change, in batches 2–4; names, URIs and middleware must match), `composer test`, `pint --test`, `npm run build`, grep for the old names, update CLAUDE.md, commit.

Notes before starting:

- Run this on a new branch (e.g. `refactor/folder-layout`), not `refactor/split-organization-controller`.
- `composer test` needs MySQL (XAMPP) running for `bloodlink_test`.
- In batches 2–4 `route:list` will show the new class names in the action column, which is expected. "Unchanged" is checked on name, method, URI and middleware.
