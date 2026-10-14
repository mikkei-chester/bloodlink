# BloodLink: what the system does

A summary of every feature in the system as built on 2026-10-14. BloodLink is a blood donation platform that connects people who give blood, people who need it, and the hospitals and blood banks that handle it.

## The three kinds of account

Every account is exactly one of these. One person cannot be two at once.

| Account | Who it is | What it is for |
|---|---|---|
| **Member** | A donor, a requester, or both | Giving blood and asking for blood |
| **Organization** | A hospital, blood bank, NGO or similar, checked by an administrator | Handling requests, keeping blood stock, running donation drives |
| **Administrator** | Platform staff | Verifying organizations and donor cards, managing accounts |

Signing in is one page with three tabs. An account can only enter through its own tab.

## Public pages (no account needed)

- **Home page** with live counts taken from the database.
- **Find a donation drive:** upcoming drives on a map and in a list.
- **About** and **FAQ**.
- **Terms of Service** and **Privacy Policy**.
- **Register** as a member or as an organization.

## Members

### Signing up and the account

- **Registration in four steps:** personal details, an optional donor card, a password, then a review.
  - Requires a city; a phone number is optional and must be a Philippine number.
  - An email that already has an account is stopped at the first step.
  - Passwords need 8 characters with upper and lower case letters and a number.
  - The Terms and Privacy Policy must be accepted.
- **Profile:** name, email, phone, city, blood type and a summary of donations, on one screen.
- **Profile picture:** optional; upload, replace or remove.
- **Account settings:** change details and password, or delete the account.
- **Forgot password** page (needs outgoing email to be configured before it can send).

### Dashboard

- Four figures: donations made, the date they can donate again, donor level, and open requests.
- A map of upcoming drives.
- Recent activity.
- A notification bell.

### Giving blood

- **Donor card:** submit a blood type and a photo of an ID or donor card for an administrator to verify. A rejected card can be resubmitted.
- **Find a donation drive:** search by name, city or date.
- **Drive sign-up:** sign up for a drive and cancel until it starts. A drive can have a limit on places. A reminder is sent the day before.
- **Help a request:** a list of other people's open blood requests, most urgent first.
  - Shows the need only. The requester is never named.
  - Requests the donor's blood type can help are listed first, and only those can be offered on (O- can give to everyone, AB+ only to AB+).
  - "I can help" tells the blood bank, which confirms or declines. The offer can be withdrawn.
- **Donation history:** every donation a blood bank has recorded, with totals, units by year and the next eligible date.
- **Donor level:** New, Active, Gold or Elite, by number of donations.
- **Two-month rule:** the system shows when a donor can give again.

### Asking for blood

- **Request blood:** choose a verified blood bank from a list and a map.
  - Each facility shows the blood types it has in stock.
  - **Distance:** with location allowed, each facility shows how far it is and the nearest is listed first.
- **File a request:** blood type, units, urgency, hospital, reason, the date it is needed by, and a doctor's request or other proof.
- **My requests:** every request with its status (pending, awaiting stock, fulfilled, expired), the days left, and how many donors offered to help.
- **Notifications** at every change of status.

### Activity log

- Everything the member has done and been told, grouped by day.

## Organizations

### Getting verified

- **Registration in four steps:** organization details, location pinned on a map, storage facility details, a verification document, and the account.
- **Application page:** shows where the application stands while it waits. The portal stays closed until an administrator approves.
- **If not approved:** the administrator's reason is shown and a new document can be sent.

### Dashboard

- Requests awaiting a priority decision, units in stock, upcoming drives, and units collected this week.
- Latest requests, stock by blood type, upcoming drives, requests by status, and latest stock movements.

### Blood requests

- A list with tabs by status, search and filters.
- **Confirm priority:** staff review the proof document and set the urgency. Nothing can be dispatched before this.
- **Dispatch:** releases units, soonest to expire first. If there is not enough, the request waits as "awaiting stock".
- **Mark expired** once the needed-by date has passed.
- **Donor offers:** confirm or decline each donor who offered, and record their donation.
- The requester is notified at each step.

### Blood stock

- **A record for every unit:** where it came from, when it expires, and what happened to it.
- **Record intake:** from a walk-in, a registered donor, or a transfer.
- **Log dispatch or discard.**
- **Expiring soon:** units within seven days of expiry, with discard or priority dispatch.
- **Stock movements:** a full history of every unit in and out, with filters.
- Units past their expiry date are taken out of stock automatically each day.
- Low types (under five units) are flagged.

### Donation drives

- **Post a drive** from its own page: title, city, date and time, an optional sign-up limit, and the venue pinned on a map with search and "my location".
- **Drive page:** who signed up, units collected by blood type, and the donations recorded.
- **Log a donation** for a signed-up member, another member, or a walk-in. This adds units to stock and verifies a first-time donor.
- **Status:** upcoming, ongoing, completed or cancelled. It moves by date automatically each day.
- **Cancelling** a drive notifies everyone who signed up.
- **No-shows** are worked out from who signed up and who was logged.

### Reports, activity and settings

- **Drive reports:** every drive with donors attended and units collected, with filters.
- **Activity log:** the organization's own actions, by day, with search.
- **Organization settings:** details, representative and storage facility.

## Administrators

- **Dashboard:** registrations waiting for review, accounts by type, open requests, units in stock; requests and donations per month; requests by status; donor cards and stock by blood type; organizations by verification status; latest actions.
- **Organizations:** approve, or reject with a reason, after opening the verification document.
- **Donor cards:** verify, or reject with a reason, after opening the card.
- **Users:** search and filter every account; open one to see its details, donor card and organization; change its role; delete it.
- **Audit log:** every recorded action on the platform, by day, with search and filters.
- The first administrator is created from the command line.

## Across the whole system

- **Notifications** inside the app for request updates, donor card decisions, donor offers, recorded donations, drive reminders and drive cancellations.
- **Audit trail:** every action that changes something is recorded with who did it and when.
- **Private documents:** ID cards, donor cards, proof documents, licences and profile pictures are stored out of public reach and shown only to those allowed.
- **History is kept:** when an account is deleted, its requests and donations stay without the name, so blood can still be traced.
- **Philippine time** on every date shown.
- **One-screen pages** on a desktop for the main pages of each portal.

## Automatic daily jobs

| Job | What it does |
|---|---|
| Expire units | Takes blood units past their expiry date out of stock |
| Update drives | Sets a drive to ongoing on its date and completed afterwards; sends the day-before reminder |

These run by themselves only while the scheduler is running on the server.

## Not built

- **Email:** the app sends none yet, so there is no email verification and no emailed notices. Everything is shown inside the app.
- **Export** of reports.
- **Editing** an organization's details while its application is still waiting.
- **Text messages** and a mobile app.
