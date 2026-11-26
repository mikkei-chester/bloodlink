# BloodLink final presentation: presenter guide

For the ITELEC3 (Object Oriented Programming) final, 15–30 minutes, closed room. The slides are [BloodLink-final-slides.html](BloodLink-final-slides.html); open it in a browser.

- **Arrow keys** or a click move between slides.
- **N** shows the speaker notes.
- **F** goes full screen.

Fill in the `[Group name]` and `[Member 1]`–`[Member 4]` placeholders on slides 1, 13 and 15 before presenting. Slide 2 (the problem) should repeat your approved concept paper and its sources; add no new statistics.

## Timing (about 25 minutes)

| Part | Slides | Who | Time |
|---|---|---|---|
| Opening and overview | 1–3 | Group leader, Member 1 | 3 min |
| The two transactions | 4–5 | Member 2 | 3 min |
| How the code meets the rubric | 6–12 | Members 3 and 4 | 6 min |
| Live demo | 13 | Everyone, one portal each | 12 min |
| Limits, questions | 14–15 | Group leader, everyone | 1 min + Q&A |

## Before you present

1. **Use the demo database, never the real one.** A separate database, `bloodlink_demo_nov26` (made 26 Nov, for rehearsal), is ready. It holds the demo accounts below, 18 months of simulated history at "Simulated City Blood Bank (not real)", and stock at "Demo City Blood Bank". In `.env`, change two lines, then clear the config:

   ```
   DB_DATABASE=bloodlink_demo_nov26
   MAIL_MAILER=log
   ```

   ```
   php artisan config:clear
   composer dev
   ```

   `MAIL_MAILER=log` stops real emails from going to the made-up `@bloodlink.demo` addresses. Change both lines back after the presentation and run `php artisan config:clear` again.
2. Run `php artisan test` the day before. It should end with 377 passing; that number is on slide 6.
3. Open one browser window per portal, ideally separate profiles or private windows, so each person stays signed in.
4. Have VS Code open on the project in case the panel asks to see code.
5. Charge a phone and open the site on it for slide 12. Use the address `composer public` prints, or a phone on the same Wi‑Fi.
6. Run `composer dev` at least 10 minutes early, so waiting background jobs finish. Without it the administrator's dashboard says "Background work has stopped".
7. Put any PDF, JPG or PNG under 5 MB on the desktop. The blood request form needs a proof document.
8. **Check the dates.** This demo data was made on 26 Nov 2026. Its 3 requests are needed by **30 Nov**, the 3 O− bags expire and the first drive is held on **1 Dec**, and the second drive is on **8 Dec**. For the 7 Dec presentation, build a new demo database on **6 Dec**, put its name in `DB_DATABASE`, and update the dates and forecast numbers in this guide.
9. A rehearsal changes the demo data. Back it up first and restore it afterwards (XAMPP's `mysqldump` and `mysql`, the demo database only).

## Demo accounts (demo database only)

| Who | Email | Password | Sign-in tab |
|---|---|---|---|
| Requester | `requester@bloodlink.demo` | `password` | Member |
| Donor (approved card) | `donor1@bloodlink.demo` | `password` | Member |
| Donor (card pending) | `donor3@bloodlink.demo` | `password` | Member |
| Blood bank staff | `bloodbank@bloodlink.demo` | `password` | Organization |
| Bank with 18 months of history | `sim.bank@bloodlink.demo` | `password` | Organization |
| Administrator | `admin@bloodlink.demo` | `Password123` | Member tab is fine; the account decides the portal |

Demo City Blood Bank (Davao City) starts with A+ 7, B+ 5, AB+ 2, O+ 9 and O− 3 bags. It has 2 open requests, 1 awaiting stock, and drives on 1 Dec and 8 Dec.

## Demo script

Keep each step short and say what is happening as you click.

**Member 1: requester (3 min)**
1. Show the public home page, then **Find Donation Drive** (list and map).
2. Sign in as the requester and go to **Request Blood**. Press **File a request** on Demo City Blood Bank: **O+**, **2** bags, hospital **Davao Medical Center**, city Davao City, a needed-by date, a reason and the proof file. Press **Review request**, then **Send request**.
3. On **My Requests**, click the new request: its progress shows "Sent to the blood bank".

**Member 2: blood bank (4 min)**
1. Sign in as `bloodbank@`. The dashboard's **Needs your attention** lists the new request. An older 2-bag O+ request is listed **above** it, so open the one marked "Sent … ago" in seconds or minutes.
2. Open it and **confirm priority**. Then **dispatch**: two bags leave stock, oldest expiry first, and the page lists their bag numbers (`BL-…`).
3. Click a bag number to open **Trace a bag**: where it came from and where it went.
4. Open **Stock**: O+ went from 9 to 7. Show **Record intake** if time allows.
5. Go back to the requester's window: **My Requests** shows it released, and the bell has the update.

**Member 3: donor (2 min)**
1. Sign in as `donor1@`. The dashboard shows when this donor can give again.
2. Open **Find Donation Drive** and sign up for the Demo University Blood Drive. The drive page shows the **check-in QR code** that staff scan on the day.
3. Show **Donation History**, then **View my donor card** (blood type and verification).

**Member 4: administrator (3 min)**
1. Sign in as `admin@`. Show the dashboard, **System health**, and the **Waiting for review** list.
2. Open the **Audit log**: the priority confirmation and dispatch Member 2 just did are there, with who did them.
3. Open **Insights**, then sign in as `sim.bank@` (Organization). Press **Show** on **Trends and forecast** to open the **demand forecast** built on 18 months of history. Point out that the panel labels it as not real demand.
4. Open the site on a phone: the drawer, the bottom tab bar, and the installable app.

If something fails during the demo, say so calmly, show the error message the app gives, and move on. That is the error-handling criterion working.

## Requirements and evidence

Open these files if the panel asks for proof.

| Requirement | Evidence |
|---|---|
| PHP, OOP | `app/` — 20 models (`app/Models`), 52 controllers by portal (`app/Http/Controllers/{Member,Organization,Admin,Account,Auth,Site}`), 37 service classes (`app/Support`), 5 middleware, 20 notifications |
| Encapsulation | `app/Support/Stock/DispatchBloodRequest.php` returns a `DispatchResult` object |
| Inheritance | `app/Http/Controllers/Organization/OrganizationController.php` (abstract parent) |
| Polymorphism / traits | 16 of the 20 classes in `app/Notifications` implement `toArray()` (the other 4 send email only); `app/Notifications/AlsoSentByEmail.php` trait |
| 10+ tables | 28 tables in `database/migrations` (`php artisan migrate:status`) |
| CRUD | Requests, drives (create/edit/cancel/delete), stock, staff (add/remove), profile and picture |
| Advanced SQL | `DB::transaction` (22 uses), `lockForUpdate` (16), `whereExists`, `groupBy` and `selectRaw` counts in `app/Support/Insights.php` |
| No SQL injection | Every raw fragment is fixed text or a `?` binding, for example `app/Support/DonorAlerts.php:51` |
| Password hashing | `Hash::make` (bcrypt) in `app/Http/Controllers/Auth/RegisteredUserController.php`; rules in `AppServiceProvider` (`Password::defaults()`) |
| Authorization | `app/Http/Middleware/Ensure*.php`, ownership checks in organization controllers |
| Error handling | `bootstrap/app.php` (`withExceptions`), `resources/views/errors/*.blade.php`, form validation messages |
| Logging | `audit_logs` table, written by `AuditLog::record()` / `system()` (64 calls); failures go to the log (`report()` in `LoginHistory` and `SystemHealth`, `Log::warning` in `StockAlerts`, plus Laravel's logging of uncaught errors); admin System health card |
| CSS framework | Bootstrap 5 themed in `resources/css/app.scss` |
| Comments | Every file under `app/` is commented; services carry a doc comment explaining why |
| Code standard | `vendor/bin/pint --test` passes (Laravel preset) |
| Tests | `php artisan test`: 377 tests passing |

## Diagrams

The full database diagram (EERD) is in [plans/EERD-current.md](../../plans/EERD-current.md).

### How a page request travels through the code

```mermaid
flowchart LR
    B[Browser] --> R[routes/web.php]
    R --> M{Middleware<br/>auth · member · org.approved · admin}
    M -->|refused| E[403 / 404 / login]
    M --> C[Controller<br/>validates input]
    C --> S[Service class<br/>e.g. DispatchBloodRequest]
    S --> MD[Eloquent models]
    MD --> DB[(MySQL<br/>28 tables)]
    S --> N[Notifications<br/>bell + queued email]
    S --> A[AuditLog::record]
    C --> V[Blade view<br/>Bootstrap 5]
    V --> B
```

### Blood request states

```mermaid
stateDiagram-v2
    [*] --> open : requester sends
    open --> open : staff confirm priority
    open --> fulfilled : dispatch, enough bags
    open --> awaiting_stock : dispatch, not enough bags
    awaiting_stock --> fulfilled : stock arrives, dispatch again
    open --> expired : day after need-by date
    awaiting_stock --> expired : day after need-by date
    fulfilled --> [*]
    expired --> [*]
```

### Journey of one bag

```mermaid
sequenceDiagram
    actor Donor
    actor Staff
    participant App as BloodLink
    participant DB as MySQL
    Donor->>App: Sign up for a drive
    Staff->>App: Scan donor's check-in QR
    App->>DB: Transaction: new blood_units row (BL-org-year-n),<br/>blood_stock +1, stock_movements INTAKE
    Staff->>App: Dispatch to a request
    App->>DB: Transaction with row lock: unit issued,<br/>blood_stock −1, stock_movements DISPATCH
    App-->>Donor: Donation recorded (bell + email)
```

## Practice questions

**What makes this object-oriented and not just procedural PHP?**
Every feature is a class with one job. Controllers handle HTTP, service classes hold the rules, models wrap tables, and notifications are objects that share a trait. Show `DispatchBloodRequest`: it takes objects, returns a `DispatchResult` object, and is reused by the web page and the simulation command.

**Where is inheritance used?**
Every controller extends Laravel's `Controller`. The organization controllers extend our abstract `OrganizationController`, which shares the blood-type list and the stock-status helper. Every model extends Eloquent's `Model`.

**How do you prevent SQL injection?**
Eloquent and the query builder bind every value as a PDO parameter. The few raw SQL fragments are fixed text, or use `?` with a bindings array.

**Which hashing algorithm do you use, and why?**
bcrypt through Laravel's `Hash::make`. It is slow on purpose and salted per password, so stolen hashes are hard to crack. We never store or log a plain password.

**What stops two staff from giving away the same bag?**
Dispatch runs in a database transaction and locks the request and stock rows (`lockForUpdate`), so a second dispatch waits for the first and then sees the new count.

**What happens if the same form is submitted twice?**
Three layers. The browser stops a second click on a busy button. The stock forms and the drive page's donation form carry a one-time token (`app/Support/SubmitOnce.php`), so if the answer never arrives and staff send the same form again, nothing is added or taken twice. Where the database has a unique key, it refuses the second row and `bootstrap/app.php` shows "That was already recorded. Nothing was saved twice." instead of an error page.

**How do you stop a donor from opening the admin pages?**
Route middleware. `EnsureAdmin` answers 404 so the address does not even confirm it exists, and each admin action checks the role again. Organization pages check that the record belongs to the user's organization.

**Why is an organization not a role?**
An organization has staff, a document, a verification status and a location. That is its own table (`organizations`), linked to its owner and staff. A user has exactly one account type: administrator, organization account, or member.

**How many tables, and which are the most important?**
28. The core ones are `users`, `organizations`, `donor_profiles`, `blood_requests`, `blood_units` (one row per bag), `blood_stock` (running totals), `stock_movements` (every change), `donation_drives`, `drive_signups`, `drive_donations` and `audit_logs`.

**What does the forecast do, and is it real data?**
By default it averages the last three complete months of requests per blood type. A trend model and a "same month last year" model are scored against that average on past months; one replaces it only if its error is at least 5% lower. With 18 months of history only the average and the trend can be tested. The panel prints its own error next to the guess "same as the month before". On the data made on 26 Nov the average was only slightly closer (off by 13.4 bags against 13.9), and the app prints both numbers openly. The history in the demo is simulated and labelled "not real demand", so it says nothing about real accuracy. The forecast only advises; it never changes the order of requests.

**Why can a donor sign up for a drive before they may give again?**
Sign-up is open to every member and tells the organizer who to expect. The dashboard shows the date they can give again, and donor alerts skip people who are still inside the three-month wait.

**How did you test it?**
377 automated feature and unit tests run against a separate test database (`php artisan test`). They cover access control, the request flow, the stock ledger, security attacks and more.

**What would you add next?**
Real 24/7 hosting, push notifications, tracking blood components (not only whole blood), and Philippine stock thresholds confirmed by the Philippine Blood Center or the DOH.
