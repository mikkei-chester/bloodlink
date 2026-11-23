# 05. Notifications and further features

**Summary**
1. BloodLink already sends nine notification types (section A). The 15 new ones proposed here fill gaps found in the code: staff are not told about new requests or donor offers, applicants are not told the admin's decision, and nobody is told if the daily jobs stop running.
2. Under RA 10173 health information is sensitive personal information, and processing it needs consent specific to the purpose [39]. A blood type combined with "you are eligible" is health information, so SMS and email previews must stay generic.
3. SMS reminders alone did not raise overall re-donation in a large trial of lapsed donors, but they brought donors back sooner and cost less than phone calls [40] (uncertain, summary only). SMS is worth adding for urgent calls only, opt-in.
4. Twenty-two features are ranked by impact and effort. The recommended capstone scope is eight Core items with no new infrastructure (section D).
5. Tiers follow the brief: **Core** (no new infrastructure), **Phase 2 (Redis)** (needs Redis or another external service such as an SMS gateway), **Phase 3 (ML)**.

---

## A. Already built (verified 2026-11-03)

| Notification | Audience | Trigger |
|--------------|----------|---------|
| `BloodRequestStatusUpdated` | requester | priority confirmed, waiting for stock, released, expired |
| `DonorResponseUpdated` | donor who offered | confirmed, declined, donation recorded (thank-you) |
| `DonorVerificationUpdated` | donor | donor card approved or rejected |
| `DonorsNeeded` | matching donors | request without enough stock, or staff "Call donors" |
| `DriveReminder` | signed-up members | the day before a drive |
| `DriveCancelled` | signed-up members | drive cancelled |
| `DriveDonationRecorded` | donor | drive donation logged (thank-you) |
| `LowStockAlert` | org staff; admins for out of stock | type becomes low, critical, out, or worse |
| `UnitsExpiringSoon` | org staff | bags expire within 7 days (once per bag) |

All use `AlsoSentByEmail` (bell now, email by queue, `users.email_notifications` turns email off). The brief's planned items are low-stock (built), drive reminders (built) and eligibility-return reminders (not built, included as N1).

## B. Sourced facts

| # | Fact | Source |
|---|------|--------|
| F1 | RA 10173 Sec. 3(l)(2): information about an individual's health is sensitive personal information. | [39] |
| F2 | Sec. 13: processing sensitive personal information is prohibited unless an exception applies, including consent "specific to the purpose prior to the processing" (13(a)) and medical treatment (13(e)). Consent must be freely given, specific and informed (Sec. 3(b)). | [39] |
| F3 | Sec. 11: processing must be transparent, for a legitimate purpose and proportional; data "adequate and not excessive". Sec. 16(e): the data subject may withdraw or block processing. | [39] |
| F4 | Guangzhou trial, 11,880 lapsed donors (phone, SMS, no contact): no significant difference in re-donation by intention-to-treat; among those reached, phone calls beat SMS and no contact; SMS brought donors back sooner within 6 months and was more cost-effective than calls; SMS is easily ignored, so keep it short. [uncertain: search summary only; BMC/Springer and PMC pages blocked] | [40] |
| F5 | Deferred first-time donors returned less often than non-deferred (36.4% vs 60.8%) in a pilot study. [uncertain: summary only] | [41] |
| F6 | Follow-up calls raised 12-month return among first-time male donors (89.2% vs 58.3%). [uncertain: summary only] | [19] |
| F7 | 98.8% of Filipino internet users use a cellphone; only 48.8% of households have internet. | [30] |
| F8 | SPMC Davao keeps stock for typhoons and accidents; types O and A are most in demand. | [12] |
| F9 | AO 2010-0002 asks for a registry of rare-type donors; PRC says under 1% of Filipinos are Rh-negative. | [9][31] |

## C. Proposed notifications

Channel: **App** = bell, **Email** = through `AlsoSentByEmail`, **SMS** = needs an SMS gateway (Phase 2). Caps are my proposals (assumption), to be tuned in a pilot.

| # | Notification | Trigger | Audience | Channel | Frequency cap | Opt-out | Privacy risk and mitigation |
|---|--------------|---------|----------|---------|---------------|---------|------------------------------|
| N1 | **Eligible to donate again** (planned) | `UserDonationHistory::nextEligible` reached, donor card not rejected, `is_available` | donor | App, Email; SMS opt-in | Once per donation, plus one nudge 30 days later | Email toggle; `is_available` off stops it | Low. Says "you can donate again", no type |
| N2 | **New request received** | `blood_requests` created for this organization | org staff | App, Email | One per request; email batched to one every 15 min if several arrive | Email toggle (bell always on for staff) | Low; staff already see requester details |
| N3 | **Request waiting for a priority** | open, priority not confirmed after X hours (X = [NEEDS DECISION], e.g. 2) | org staff | App, Email | Once per request | Email toggle | Low. Must not rank or hold the request (advisory rule) |
| N4 | **Held request can now be filled** | stock change makes an `awaiting_stock` request fillable (already listed in "Needs your attention") | org staff | App, Email | Once per request per stock arrival | Email toggle | Low |
| N5 | **Request about to expire** | 24 h before `expires_at`, still open or awaiting stock | requester, org staff | App, Email; SMS opt-in for requester | Once | Email toggle | Low. Requester message includes the nearby-facilities link |
| N6 | **Request received** confirmation | request created | requester | App, Email | Once | Email toggle | Low |
| N7 | **A donor offered to help** | `responses` row created | org staff | App, Email | Batched hourly per request | Email toggle | Medium: shows name and city only (never contact details, as now) |
| N8 | **Organization application decided** | admin approves or rejects (`Admin\OrganizationController`) | applicant | App, Email | Once per decision | none (transactional) | Low. Rejection includes the note and a resubmit link |
| N9 | **Thank-you for an intake donation** | Record intake with a registered member as source | donor | App, Email | Once per bag | Email toggle | Low |
| N10 | **Your donation was issued** | a bag with `donor_id` is dispatched (`dispatched_request_id` set) | donor | App | Weekly digest at most; opt-in | Opt-in only | **Medium–high:** must never name the patient, hospital ward or exact time. Weekly delay prevents linking a donor to a patient. [uncertain: no source on practice elsewhere fetched] |
| N11 | **Deferral follow-up** (needs file 02 G9) | temporary deferral recorded | donor | App, Email | Once, on the date deferral ends | Email toggle | **High:** deferral reason is health data (F1). Never state the reason; say only "you may donate again from {date}" |
| N12 | **Drive is full / sign-ups milestone** | `max_signups` reached, or 50% / 100% | organizer staff | App | Once per threshold | none | Low |
| N13 | **A nearby facility is short; you have spare** | another organization's open alert, this one has the type without its own alert (`NearbyFacilities`) | org staff of the spare facility | App, Email | Once per alert | Org setting | Low (organization-level). Suggestion only; admins and BloodLink never move stock |
| N14 | **Weekly stock digest** | weekly schedule | org staff | Email | Weekly | Email toggle | Low |
| N15 | **Daily jobs did not run** | no heartbeat from the scheduled commands for 26 h (they only run while `schedule:work` runs) | administrators | Email | Once a day while failing | none | None (no personal data) |
| N16 | **Applications waiting** | organization or donor card pending > 3 days | administrators | App, Email | Daily digest | Email toggle | Low |
| N17 | **Emergency appeal** | admin broadcast during a typhoon or mass-casualty event (F8) for chosen types and city or province | eligible donors | App, Email, SMS (opt-in) | Max 1 a week per donor; admin must confirm the recipient count | Email/SMS toggles; `is_available` | **High** for fatigue and for over-broad sending. Generic SMS text; audited (`AuditLog::record`) |
| N18 | **Security: password or email changed** | account change | account owner | Email | Per event | none | Low; helps detect account takeover |

**SMS content rule (recommendation from F1–F3):** SMS and email subject lines carry no blood type, no diagnosis, and no deferral reason. Example: "BloodLink: a blood bank near you needs donors this week. Details in the app." Consent for SMS is a separate, unticked opt-in that states the purpose (F2), can be withdrawn in Account Settings (F3), and is recorded with a timestamp. `/privacy` must be updated before any SMS is sent.

## D. Further features, ranked

Impact: H/M/L for patients and supply. Effort: S/M/L as in file 02. Rank = impact first, then lower effort.

| Rank | Feature | Impact | Effort | Tier | Notes |
|------|---------|--------|--------|------|-------|
| 1 | Single dispatch path with request picker (fixes the double-dispatch bug) | H | M | Core | file 02 G0; plan exists |
| 2 | Movement `reason`, `collected_at`, shelf life default 35 days | H | S | Core | file 02 G2–G5; makes file 01 formulas exact |
| 3 | N1 eligible-again reminder + N9 intake thank-you | H | S | Core | donor retention (F6; DOH 20% repeat target [9]) |
| 4 | N2, N4, N5 request notifications for staff and requester | H | S | Core | faster turnaround; measurable (file 03) |
| 5 | Repeat-donor share and 12-month return KPIs | M | S | Core | file 02 G13 |
| 6 | N8 application decision, N15 job heartbeat, N16 pending digest | M | S | Core | closes silent failures |
| 7 | Pre-donation eligibility self-check (nothing stored) | M | S | Core | fewer wasted trips; file 02 G9 |
| 8 | City from a fixed PSA list, province fallback for alerts | M | M | Core | file 02 G7 |
| 9 | Deferral outcome + N11 follow-up | M | M | Core | enables deferral rate (file 01 §15); F5 |
| 10 | Opt-in SMS for N1, N5, N17 and "Call donors" | H | M | Phase 2 (Redis) | external gateway, cost and consent [NEEDS RESEARCH]; Redis for queue throughput is optional |
| 11 | Replacement donation link, informational only | M | M | Core | file 02 G1; never gates dispatch |
| 12 | Filipino and Cebuano text for member pages | M | M | Core | file 02 G16 |
| 13 | N13 spare-stock suggestion to facilities, N14 digest | M | S | Core | builds on `NearbyFacilities` |
| 14 | N10 "your donation was issued" (opt-in, weekly) | M | S | Core | privacy design first |
| 15 | N17 emergency appeal with caps | M | M | Phase 2 (Redis) | rate limiting and bulk send benefit from Redis |
| 16 | Opt-in rare-type flag for Rh-negative donors | L–M | M | Core | F9 |
| 17 | Paired inter-facility transfer record | M | L | Core | file 02 G6 |
| 18 | Blood components (red cells, platelets, plasma) | H | L | Core (but large) | file 01 §F; capstone limitation |
| 19 | Offline-capable check-in at drives (PWA) | M | L | Phase 2 | venues with poor signal [assumption] |
| 20 | ML demand forecast in the app | L | M | Phase 3 (ML) | `ml/RESULTS.md`: ties the three-period average |
| 21 | ML donor-return propensity | L | M | Phase 3 (ML) | uses personal data; ROADMAP F4 chose not to; **not recommended** |
| 22 | Per-organization stock thresholds | L | S | Core | only after officials answer ROADMAP Q1 |

### Recommended capstone scope

Ranks 1–7 plus N18: a single dispatch path, exact movement data, donor retention reminders, request notifications, KPIs, operational alerts and an eligibility self-check. All are Core, need no Redis or ML, and each maps to a metric in file 03. List ranks 10, 17, 18 and 20 as future work, citing their sources.

## E. Assumptions

- A1. Frequency caps, the 2-hour priority wait (N3), the 26-hour heartbeat (N15) and the 3-day pending window (N16) are proposals, not sourced.
- A2. SMS cost and a Philippine gateway with sender ID are not researched [NEEDS RESEARCH: adviser; NPC guidance on SMS blasts was not found].
- A3. "Your donation was issued" notices are assumed to motivate donors; no source was fetched.

## F. Open items

- [uncertain] F4, F5, F6 (trial pages blocked or summary only); N10's effect.
- [NEEDS RESEARCH] NPC advisory on SMS/text blasts; SMS gateway cost and consent records; whether a "your blood was used" notice is acceptable to PRC or DOH.
