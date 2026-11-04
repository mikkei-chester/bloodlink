# Plan: password reset, dashboard numbers, things that break, new features

Written 2026-11-03 from a read of the code. **Phase A done 2026-11-03** (branch `feat/password-reset`); **C1 done** (scheduler in `composer dev`, jobs hourly, on `feat/stock-cutoffs-sourced`); **B done** (`feat/dashboard-numbers`, plus B7 below); all merged 2026-11-04. **C done 2026-11-04**: C2 System health card (`App\Support\SystemHealth`, branch `feat/system-health`); C3 was covered by the README "Email" section in phase A; C4 decided: leave it (a requester may not know the date, none exist today, staff can close a request by hand; revisit by listing old undated requests in "Needs your attention" if they pile up). **D done 2026-11-04** (branch `feat/donor-features`): donate-again reminders (plus a donor "Pause for now" switch, since nothing let donors stop being asked), Trace a bag and donor look-back, donation certificates, and staff accounts (`organization_staff`). Two migrations: `2026_11_04_000001` and `2026_11_04_000002`.

B7, found while fixing B3: the admin trend drew a **count of requests** against a **count of bags** on one axis, so a 4-bag request showed as 1 next to 4 bags. Both lines are now bags ("Bags requested", "Bags collected"). One phase at a time, each with its own approval, tests and commit.

## Phase A: Forgot password

What is wrong:

| # | Problem | Effect |
|---|---|---|
| A1 | `MAIL_MAILER=log` in `.env`, from `hello@example.com`. | In development nobody receives the reset email. It only lands in `storage/logs/laravel.log`, so "Forgot password" looks broken. |
| A2 | The reset email is Laravel's stock "Reset Password Notification", in English boilerplate with Laravel's look, sent while the page waits. | It doesn't look like BloodLink. If mail fails (bad SMTP), the page errors **only for registered addresses**, which reveals who has an account. |
| A3 | `POST forgot-password` and `POST reset-password` have no rate limit. Login and register do. | The form can be used to send reset emails to many addresses. |
| A4 | After a reset, the login page shows "Your password has been reset." with the Breeze component `x-auth-session-status`, whose classes are Tailwind (`text-green-600`). | The confirmation renders as plain unstyled text. Tailwind isn't loaded. |
| A5 | The new-password box says "At least 8 characters", but the rule also needs upper and lower case and a number. | People fail the rule without being told what it is. Register already shows the full checklist. |
| A6 | Resetting a password does not sign out other sessions (`SESSION_DRIVER=database`). | Someone who reset because their account was taken over stays taken over on the other device. |
| A7 | The reset page's script is inline, against the `@push('scripts')` convention. | Style only. |

Fixes:
1. A BloodLink `ResetPasswordNotification` on `User` (`sendPasswordResetNotification`): BloodLink wording, the 60-minute expiry stated, "If you didn't ask for this, ignore it." A sending failure is logged, and the page still shows the same neutral message.
2. `throttle:6,1` on both POST routes.
3. Styled status on login (`ob`-style alert, literal colours, since this is the guest layout).
4. The same password checklist as register, reused from it.
5. After a successful reset, delete the user's other rows in `sessions`, and write an audit entry ("Password reset").
6. Move the inline script to `@push('scripts')`.
7. README: how to get real email in development (Gmail app password or Mailtrap: the `MAIL_*` lines to set). **You choose which; I won't put credentials anywhere.**

Tests: neutral message for known and unknown emails and when sending fails; throttle; other sessions removed; the email uses BloodLink wording; the weak password is refused with the rule shown.

## Phase B: Dashboard analytics

Most of it is sound: the forecast handles time zones correctly and labels demo data. What is off:

| # | Where | Problem |
|---|---|---|
| B1 | Admin trend (`Admin\DashboardController`) | The six-month window starts at the start of the month in UTC, not Philippine time. Anything posted in the first 8 hours of the oldest month is dropped. |
| B2 | Stock page, "Received this week" | `now()->startOfWeek()` is Monday 00:00 UTC, which is 08:00 in Manila. Bags received early Monday count as last week. |
| B3 | Admin trend, "Donations recorded" | Counts drive donations and request donations, but **not walk-in or member intake** from the stock page, so it under-reports real collections. The organization dashboard already counts "every bag received" from INTAKE movements. Recommend the admin chart do the same and be renamed "Bags received". |
| B4 | Admin, "Donor cards by blood type" | Counts every donor card, **including rejected ones**. |
| B5 | Admin, network stock by type | Sums every organization's counter, including any organization that is no longer approved. |
| B6 | Admin, "Requests by status" and the trend | Include demo requests without saying so. The forecast panel already warns; these don't. |

Fixes: B1–B2 use Manila-time boundaries (`toDisplay()->startOfMonth()/startOfWeek()` then back to UTC). B3: count INTAKE movements and rename. B4: exclude rejected. B5: approved organizations only. B6: the same demo warning as the forecast. A test for each, run with the clock set to a Manila-morning time.

## Phase C: Things that can break

| # | Risk | Fix |
|---|---|---|
| C1 | **The daily jobs never run in development.** `composer dev` starts the server, a queue worker and logs, but not `schedule:work`. Expired bags stay counted, requests past their need-by date stay open, drives never move to ongoing or completed, reminders never go out. | Add `schedule:work` to `artisan dev` (`DevCommands::artisan` in `AppServiceProvider`, the way the Redis worker is added). |
| C2 | Nobody can see when the background work stops (queue worker not running, failed jobs, scheduler not run today). Emails and stock alerts then silently stop. | An admin **System health** card: oldest waiting job, failed jobs, the last time the scheduler ran (each daily job writes a timestamp to the cache), and a warning while mail is on `log`. |
| C3 | Links in queued emails use `APP_URL` (`http://localhost:8000`). Opened on another device, `localhost` is that device, so the link fails. | README note for demos: set `APP_URL` to the address people will use (e.g. the laptop's LAN IP). Nothing to change in code. |
| C4 | A request without a need-by date (`expires_at` is optional) is never closed by `bloodlink:expire-requests`. None exist in the database today. | **Decision:** leave it (recommended: a requester may not know the date), or list such requests older than 30 days in "Needs your attention" so staff close them by hand. |

## Phase D: New features (pick any; each gets its own short plan first)

Ranked by how much each helps a blood bank, against how much it costs:

1. **Organization staff accounts.** Today an organization is **one** login, shared by everyone at the hospital. That means a shared password and an audit log that can't say which staff member did what, which undermines the audit trail everything else relies on. Staff invites, a staff/manager role, and removing someone who leaves. Needs a migration; the largest of these.
2. **"You can donate again" reminders.** The donation interval (`UserDonationHistory::nextEligible`) is already known. A daily job tells each available donor once when they become eligible again. Repeat donors are what keep a blood bank stocked. Small; no migration beyond one timestamp.
3. **Bag lookup and recall.** Type or scan a unit number and see its whole life: donor, drive, intake, who issued it, to which request. Then the reverse: from a donor, every bag they gave and where it went. This is what a blood bank needs if a donor later tests positive (look-back). The data already exists; this is a page. Small to medium.
4. **Donation certificate and history for donors.** A printable or downloadable "thank you" certificate per donation and a lifetime count on the donor card. It costs little, and recognition is a proven reason people donate again. Small.
5. **System health card** (C2 above), if not done there.

My order: A, then C1 (one line, high value), B, the rest of C, then D2, D3, D1.
