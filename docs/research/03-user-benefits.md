# 03. How BloodLink helps each user type

**Summary**
1. Each role has a documented pain point: donors cite time and distance and give once or only when needed [23][22]; families are still asked for replacement donors, which DOH warned against in June 2026 [28]; facilities must network to avoid wastage [9]; and DOH sets indicators (1% collection, 20% repeat donors) that need data to monitor [9].
2. BloodLink's answer per role is already mostly built. The table maps each pain point to the code that addresses it.
3. Every outcome metric below can be computed from BloodLink's own tables. Field names are given so the paper's results chapter can report them.
4. No Philippine baseline exists for most metrics. The paper should report a before/after or pilot comparison, not a comparison with national figures. Demo data must never be reported as results.
5. Pain points for organization staff in Davao del Norte are the least sourced. Interviewing two facility staff would close this [NEEDS RESEARCH].

---

## A. Sourced facts: pain points

| Role | Pain point | Source |
|------|-----------|--------|
| Donor | Time constraints are the main hindrance; next are no blood service facility in the area and difficulty reaching one. Respondents asked for better information on eligibility. (Metro Manila, n = 260, 2023) | [23] |
| Donor | Of those who had donated, 32% donated only when needed and 28% never donated again after the first time. | [23] |
| Donor | Proximity, staff attitude and available communication lines were rated as motivators. | [22] |
| Donor | In a rural youth sample (Ayungon, Negros Oriental, n = 76), 85% had never donated; lack of awareness and willingness to donate only to loved ones were among the reasons. | [34] |
| Requester | DOH (19 June 2026) warned facilities against asking patients for "replacement blood"; blood must be given according to patient need, and such a policy could delay life-threatening treatment. Some families are still asked to donate to replace blood used. | [28] |
| Requester | In 2016, 17% of units came from replacement donation [29]; in 2009 about one in four [22]. | [22][29] |
| Requester | Patients seek donors online when supply is short (UP Red Cross Youth "Dugong Bayani" posts requests). [uncertain: Rappler blocked, search summary only] | [35] |
| Organization | AO 2010-0002 calls for efficient networking among hospitals and the blood center "to make blood available to all patients and avoid wastage", and for quarterly reports to the Regional Blood Council. | [9] |
| Organization | Short shelf lives (35 days red cells, 5 days platelets) and a daily need of about 100 units at SPMC Davao. | [12] |
| Organization | Inventory transparency and simple procedures are linked to low wastage (UK, not Philippine). | [20] |
| Admin | DOH performance indicators: 1% of population collected, 2% recruited, 20% repeat donors; a rare-donor registry. | [9] |

## B. What BloodLink changes

| Role | Pain point | What BloodLink does now | Where in the code |
|------|-----------|--------------------------|-------------------|
| **Donor** | Does not know where or when drives are | Drive list with map and distance, details donors see, needed blood types, Google Calendar / `.ics`, day-before reminder | `Member\DonationDriveController`, `DriveCalendar`, `DriveReminder`, `DriveBloodTypes` |
| | Does not know when they may give again | Donor card shows next eligible date (3-month gap) | `UserDonationHistory::nextEligible` |
| | Gives only when a relative needs it | Alerts when a nearby blood bank lacks a compatible type, and a public list of needs they can respond to, without naming the patient | `DonorAlerts`, `DonorsNeeded`, `/requests` (`Member\BloodRequestController::respond`) |
| | No acknowledgement after giving | Thank-you notification after a drive or request donation is recorded (not yet for Record intake) | `DriveDonationRecorded`, `DonorResponseUpdated` |
| | Slow check-in at drives | Personal QR code scanned by staff | `CheckInController`, `partials.checkin-qr` |
| | Privacy | Organizations never see the donor's email or phone; BloodLink sends every message | donor search, `/privacy` |
| **Requester** | Asked to find replacement donors | A request goes to one verified facility, which confirms priority and dispatches from stock. Nothing in BloodLink asks the family for donors, and a request is never held for that reason | `Member\BloodRequestController`, `Organization\BloodRequestController::dispatchRequest` |
| | Does not know what is happening | Step-by-step progress with dates (sent, priority confirmed, waiting for stock, released or closed) and notifications | `RequestProgress`, `BloodRequestStatusUpdated` |
| | Facility has no stock | Nearby verified facilities that have the type are listed | `NearbyFacilities` |
| | Posting personal details on social media | Donors are told a type is needed, never who needs it | `DonorAlerts` ("never name the requester") |
| **Organization** | Stock on paper or in spreadsheets, expiry missed | Per-bag ledger, FEFO, expiring-soon list and alert, daily expiry, count correction, reconciliation | `StockController`, `bloodlink:expire-units`, `bloodlink:reconcile-stock` |
| | Running low unnoticed | Days-of-supply status, stock alerts that escalate and close, projected run-out date | `StockStatus`, `StockAlerts` |
| | Finding donors quickly | "Call donors" for one type, with a cooldown | `DonorCallController` |
| | Reporting | CSV exports of requests, movements and drive donations; audit log; demand forecast | `ExportController`, `AuditLog`, `DemandForecast` |
| **Admin** | Trusting who is on the platform | Verification queue for organizations (with rejection note and resubmission) and donor cards | `Admin\OrganizationController` |
| | Seeing shortages across facilities | Open stock alerts on the dashboard, each with the nearest facilities that have the type to spare | `NearbyFacilities::nearest(..., onlyWithoutAlert: true)` |
| | Oversight | Audit log with System entries, exports without requester names | `AuditLog::actorName`, `Admin\ExportController` |

## C. Measurable outcome metrics for the paper

All metrics come from BloodLink data. "Baseline" says what to compare against. Definitions match file 01.

| Role | Metric | Definition | Fields | Baseline |
|------|--------|------------|--------|----------|
| Donor | 12-month return of first-time donors | first-timers in a cohort who donate again within 12 months ÷ first-timers [19] | `drive_donations.donor_id`, `donations.donor_id`, dates | Pilot cohort vs. later cohort; DOH repeat target 20% [9] |
| Donor | Sign-up show-up rate | sign-ups with a logged donation ÷ sign-ups not cancelled | `drive_signups`, `drive_donations` | Between drives |
| Donor | Return soon after eligibility | share of returning donors who give within 30 days of `nextEligible` | donation dates | After an "eligible again" reminder is added (file 05) |
| Donor | Alert response rate | responses within 7 days ÷ donors alerted | `responses.created_at`, `notifications` (`DonorsNeeded`) | Per alert |
| Requester | Median time to dispatch | median(`dispatched_at` − `created_at`) | `blood_requests` | Facility's pre-BloodLink estimate [NEEDS RESEARCH: ask staff] |
| Requester | Fulfillment rate | fulfilled ÷ (fulfilled + expired) | `blood_requests.status` | Over time |
| Requester | Time spent waiting for stock | median time in `awaiting_stock` | status notifications (`RequestProgress`) | Over time |
| Requester | Replacement asked | share of requests where the family reports being asked for donors | **survey item** (not in the data) | Survey before and after the pilot |
| Organization | Wastage (DAPI) | discards ÷ issues × 100 (file 01 §7) | `stock_movements` | First month vs. later months; published targets are foreign [7][8] |
| Organization | Outdate rate | expired ÷ issues × 100 | `stock_movements` `DISCARD` "Expired (automatic)" | Same |
| Organization | Stock-out days | days a type was `out_of_stock` per month | `stock_alerts` opened/closed times | Over time |
| Organization | Count accuracy | bags removed by count correction ÷ bags on hand at count; counter mismatches found by `reconcile-stock` | `ADJUST` movements | Over time |
| Organization | Donor call yield | donations from called donors within 7 days ÷ donors called | `donor_calls`, donation dates | Per call |
| Admin | Verification turnaround | median time from application to approval or rejection | `organizations`, donor profile timestamps | Over time |
| Admin | Alert time to close | median duration of a `stock_alerts` row | `stock_alerts` | Over time |
| Admin | Repeat-donor share | repeat donors ÷ all donors in a year | donation tables | DOH 20% [9] |
| Admin | Forecast error | mean absolute error of the three-period average vs. "same as last period" | `DemandForecast` backtest | Already shown on the dashboard |
| All | Usability | System Usability Scale score per role in user testing (assumption, not sourced here) | test sessions | SUS 68 is commonly cited as average [uncertain: no source fetched] |

## D. Assumptions

- A1. Organization pain points beyond those sourced (phone calls between facilities, paper logbooks) are likely but unsourced for Davao del Norte. [NEEDS RESEARCH: interview staff at DRMC Tagum or the Davao del Norte Provincial Blood Center, both named in [12]]
- A2. "Replacement asked" can only be measured by survey unless file 02 G1 (donation purpose) is built.
- A3. A pilot in one facility is assumed; results from demo seeders (`DemoSeeder`, `DemandHistoryDemoSeeder`) are excluded from every metric.

## E. Recommendations

1. In the paper, pair each objective with one metric from section C, and report only what was measured in a pilot.
2. Add a short requester survey item on whether the family was asked for donors; it ties BloodLink to the June 2026 DOH statement [28].
3. Build the "eligible again" reminder (file 05) before a pilot, so the return metric has something to measure.
4. Keep the claim modest: BloodLink cannot stop a hospital from asking for replacement donors; it removes the need inside its own flow.

## F. Open items

- [uncertain] [35] Rappler (blocked); SUS average of 68 (no source fetched).
- [NEEDS RESEARCH] Facility staff pain points in Davao del Norte; pre-BloodLink request turnaround time.
