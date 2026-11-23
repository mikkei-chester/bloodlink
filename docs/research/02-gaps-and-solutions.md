# 02. Advantages, gaps and solutions

**Summary**
1. BloodLink's main strengths are already in the code: a per-bag ledger with FEFO and daily expiry, automatic stock alerts, privacy-preserving donor alerts, requests that are never blocked, and nearby-facility suggestions.
2. The most serious gap is a correctness bug, documented but not fixed: Log dispatch with a typed request number marks bags as issued but leaves the request open, so the same request can take bags twice (`plans/request-picker-plan.md`).
3. The largest data gaps are that movements carry their meaning in free text (transfers, expiry vs. damage, replacement) and that donor screening and deferral are not recorded at all.
4. Documented Philippine problems the system should answer are replacement-donor demands on families [22][25], collections near or below the 1% target [9][13], short shelf lives [12] and demand surges (dengue platelets [26], uncertain).
5. Recommended capstone scope is 8 items of effort S or M with no new infrastructure (rows marked ★). Components, inter-facility transfers and SMS are larger and belong in Phase 2 or the limitations.

---

## A. Sourced facts: documented problems in the Philippine blood supply

| # | Problem | Evidence |
|---|---------|----------|
| P1 | Families are asked to bring replacement donors. About one in four units collected in 2009 came from replacement donation (DOH, cited by Antonio 2023). | [22] |
| P2 | In 2018 the PRC chair asked hospitals to stop requiring patients to replace blood, calling the requirement contrary to RA 7719. [uncertain: Inquirer page blocked, search summary only] | [25] |
| P3 | Policy is voluntary, non-remunerated donation only (RA 7719; AO 2008-0008), and DOH targets 1% of the population collected, 2% recruited, 20% repeat donors. | [9][10][11] |
| P4 | National collection reached 1,120,408 units as of Dec 2017 [13]; a reported 1.04 M units in 2020, down from 1.38 M in 2019 [uncertain: blocked source [24]]. Against a 2024 population of 112.7 M [14], the 1% target is about 1.13 M units. | [13][14][24] |
| P5 | One Davao hospital blood bank (SPMC) needs about 100 units per day; stock is needed for typhoons and accidents; whole blood and red cells keep 35 days, platelets 5. | [12] |
| P6 | Davao City and Davao del Norte facilities (SPMC, PRC, DOH Sub-National Blood Center, DRMC Tagum, DdN Provincial Blood Center) already share a networked blood inventory. | [12] |
| P7 | Among young, urban, educated respondents in Metro Manila, about one in three had ever donated, and two-thirds of those donated once or only when needed. Proximity, staff attitude and available communication lines were rated as motivators. | [22][23] |
| P8 | Dengue raises platelet demand: PRC dispensed 1,078 units for dengue from January to mid-February 2025 vs. 524 in the same period of 2024, while saying supply was sufficient. [uncertain: ABS-CBN and Manila Bulletin blocked, search summary only] | [26] |
| P9 | Expiry is the leading cause of discards in hospital blood banks studied in South Asia (e.g. 96% of wastage in one Lahore study). **Not Philippine data**; no Philippine wastage study was found [NEEDS RESEARCH]. | [27] |
| P10 | Inventory transparency and simple procedures are associated with low wastage in UK hospitals. **Not Philippine data.** | [20] |

## B. Current strengths (verified in the code, 2026-11-03)

| Strength | Where |
|----------|-------|
| Per-bag ledger: unit number, volume, source, expiry, status; every change writes unit, counter and movement in one transaction | `blood_units`, `stock_movements`, `StockController`, `BloodRequestController::dispatchRequest` |
| FEFO dispatch, expired bags never issued, daily expiry job, one-time expiring-soon alert | `orderBy('expires_at')`, `bloodlink:expire-units`, `bloodlink:expiring-alerts` |
| Counts can be corrected and counters reconciled with an audit trail | `organization.stock.count`, `bloodlink:reconcile-stock` |
| Stock status by days of supply with alerts that escalate and close; runs on the database queue without Redis | `StockStatus`, `StockAlerts`, `CheckStockLevel` |
| Requests are never ranked, delayed or refused by a score; a test guards it | `test_forecasts_outlooks_and_stock_alerts_never_change_the_order_of_requests` |
| Donor privacy: organizations never see donor email or phone; alerts never name the requester | `DonorAlerts`, donor search |
| Requests awaiting stock see nearby verified facilities with that type | `NearbyFacilities` |
| Drive sign-ups, reminders, QR check-in, calendar export, donor notes and needed types | `DriveSignupController`, `CheckInController`, `DriveCalendar` |
| Audit log, CSV exports with formula-injection guard, security headers, rate limits, tests | `AuditLog`, `Csv`, `SecurityHeaders`, `tests/Feature` |

## C. Gaps and proposed solutions

Effort: S = under a day, M = a few days, L = a week or more. Dependency: D1 is the unit ledger, already in place, so "D1" means "builds on it", not "blocked". ★ = recommended for the capstone.

| # | Current strength | Gap or weakness | Evidence | Proposed solution | Effort | Dependency |
|---|------------------|-----------------|----------|-------------------|--------|------------|
| G0 ★ | Stock page can log a dispatch against a request | **Bug:** a typed request number marks bags issued but leaves the request open; a fulfilled, expired or wrong-type request is accepted, priority is skipped and the requester is not told | `StockController::recordDispatch`; `plans/request-picker-plan.md` | Carry out phase 1 of the request-picker plan: one dispatch path through the request page, a search picker, `recordDispatch` refuses `request_id` | M | none |
| G1 | Movements are logged with a free-text reference | Replacement donations are not recorded at all, though they are a known share of supply (P1) | No field in `blood_units`, `drive_donations`, `donations` | Optional `donation_purpose` (`voluntary`, `replacement`) and `replacement_for_request_id` on donations; show "replacement: 1 of 2", informational only, **never gating dispatch** (P2) | M | D1 |
| G2 ★ | Dispatch requires a reason | Transfers out are `DISPATCH` rows told apart only by the word "Transfer", so they inflate ADU and days of supply | `StockStatus::dailyUse` sums all `DISPATCH` | Add `stock_movements.reason` enum; exclude `transfer_out` from ADU | S | D1 |
| G3 ★ | Expired bags are discarded automatically | Staff "Expired/Discarded" and automatic expiry are both `DISCARD` with status `expired`, so outdate rate and other wastage cannot be separated | `recordDispatch`, `recordUnitAction`, `routes/console.php` | Same `reason` column (`expired`, `damaged`, `reactive`, `other`); report outdate rate and DAPI separately | S | D1 |
| G4 ★ | Wastage shown on the stock page | Divides by intake, while published measures divide by issues (DAPI/WAPI), so it cannot be compared | `StockController::wastage`; [7][8] | Report discards ÷ issues, label the basis, keep intake-based figure secondary | S | none |
| G5 ★ | Shelf life is configurable | Default 42 days; the Davao source says 35 for whole blood and red cells (P5) | `config/blood.php` `shelf_life_days`; [12] | Set default to 35 after confirming with SPMC/PRC; add `collected_at` so transfers keep their real age | S | D1 |
| G6 | Nearby facilities with spare stock are suggested | No record of a transfer between facilities: free-text number in, no destination out, no "units on order"; and Davao facilities already network their inventory (P6) | TODOaudit "Transfer Reference ID is a free numeric field"; request-picker plan D2 | Short term: facility picker with free-text fallback (plan phase 2). Long term: paired transfer record (out at one facility, in at the other). Present BloodLink as complementing the existing network, not replacing it | M (picker) / L (paired) | D1 |
| G7 ★ | Donors are alerted by compatible type and city | Members without a city are never alerted (6 of 7 in the 2026-10-23 test); exact city text match misses neighbouring towns | `ROADMAP.md` progress log; `DonorAlerts` | Choose city from a fixed PSA list instead of free text; match by province as a fallback when the city has too few donors | S–M | none |
| G8 | Email and in-app notifications, email opt-out | No SMS; urgent donor calls reach only people who read email or open the app | No SMS code in `app/`, `config/` | Opt-in SMS for "Call donors" and drive reminders only, through a Philippine SMS gateway [NEEDS RESEARCH: provider, cost, NPC rules] | M | none (Redis optional for queue) |
| G9 ★ | Donation interval enforced (3 months) | No eligibility self-check and no deferral record; no birthdate or weight is stored, so age (16+, consent under 18) and 50 kg rules (P5) are not shown before a drive | `drive_donations.attended` only; TODOaudit "No eligibility/deferral workflow" | Advisory pre-donation self-check on the drive page (no data stored); a `deferral` outcome (temporary/permanent, reason category) on drive donations so the deferral rate can be reported | M | none |
| G10 | Whole blood tracked per bag | Components (red cells, platelets, plasma) not tracked, yet dengue demand is for platelets with a 5-day life (P5, P8) | Stated limitation in `CLAUDE.md` | Component column, parent bag, `SPLIT` movement, per-component shelf life and targets (file 01 §F); for the capstone, keep as a limitation | L | D1 |
| G11 | Cutoffs in one config file | Thresholds are global and unconfirmed for the Philippines | `config/blood.php` `stock`; ROADMAP Q1 | After officials answer, allow per-organization target days within config limits | S | none |
| G12 ★ | Drive reminders exist; a thank-you is sent after drive and request donations (`DriveDonationRecorded`, `DonorResponseUpdated` "donated") | No "eligible again" reminder, and no thank-you for a registered member's bag recorded through Record intake, though follow-up contact raised 12-month return among men in one study [19] and P7 shows one-time donors are common | `Notifications/` has no eligibility-return notice; `StockController::recordIntake` notifies no one | "Eligible again" reminder at the donation interval; thank-you on member intake (details in file 05) | S | none |
| G13 ★ | Donation history per member | DOH repeat-donor target (20%) and 12-month return rate are not reported anywhere | AO 2010-0002 [9]; no KPI in dashboards | Admin and organization KPI: repeat-donor share and 12-month return of first-timers | S | none |
| G14 | Walk-in intake keeps a typed name | Walk-in donors without an account cannot be followed, so return rate and recall are incomplete | `StockController::recordIntake`, `walk_in_name` | Offer walk-ins a printed QR or link to register later; link the bag only with consent | S | none |
| G15 | ABO/Rh compatibility built in | No rare-donor registry, which AO 2010-0002 asks Local Blood Councils to keep [9]; Rh-negative frequency in Filipinos [NEEDS RESEARCH] | `BloodCompatibility` only ABO/Rh | Opt-in "rare type" flag on the donor card for Rh-negative donors, used only for targeted calls | M | none |
| G16 | Pages are in English | No Filipino or Cebuano/Bisayan text for members in Davao del Norte [NEEDS RESEARCH: PSA language data] | No `lang/` directory | Laravel localization for member and public pages first | M | none |
| G17 | Forecast is advisory, three-period average | Little real history; ML model only ties the average (`ml/RESULTS.md`) | ROADMAP Phase 3 | Keep the average; re-run `ml/` after 16+ months of real data | S | ML |
| G18 | Alert pipeline works on the database | Redis path never verified (install failed) | ROADMAP step 1 | Keep the database default; show Redis only if the adviser asks | S | Redis |
| G19 | n/a | C:T ratio, transfusion and crossmatch data are not available to BloodLink | File 01 §10 | Declare out of scope (hospital laboratory systems) | S | none |

## D. Assumptions

- A1. Effort estimates assume one developer familiar with this codebase and include tests.
- A2. G7's province fallback assumes the PSA city/municipality list is acceptable as reference data; licence and format not checked.
- A3. G8 assumes an SMS gateway with a Philippine sender ID exists at student-project cost; not verified.
- A4. Network effect (G6): BloodLink is assumed not to be connected to the DOH/Davao network's own system; how that network shares inventory is [NEEDS RESEARCH: ask DOH-Davao CHD or the Sub-National Blood Center].

## E. Recommendations

1. Fix G0 first. It is a correctness bug in the core flow, and the plan already exists.
2. Do G2, G3, G4 and G5 together: one migration (`stock_movements.reason`, `blood_units.collected_at`) plus a config default. They make the file 01 formulas exact.
3. Then G12 and G13 (follow-up notices and repeat-donor KPI). They are small and map directly to the DOH 20% target, which is useful in the paper.
4. G7 and G9 next, since they improve who gets alerted and give a deferral rate.
5. Put G1, G6 (paired transfers), G8, G10, G15 and G16 in Phase 2 or the limitations section, each with its source.

## F. Open items

- [uncertain] P2, P4 (2019/2020 figures), P8: all from blocked pages, search summaries only.
- [NEEDS RESEARCH] Philippine wastage data (PRC, DOH NVBSP annual report); how the Davao network shares inventory (DOH-Davao); Rh-negative frequency (PRC); SMS gateway and NPC consent rules (adviser); languages spoken in Davao del Norte (PSA).
