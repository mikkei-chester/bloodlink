# 01. Blood stock movement and related formulas

**Summary**
1. Every stock figure in BloodLink can be built from `blood_units` (one row per bag) and `stock_movements` (one row per change). The stock balance equation is a sum over movements.
2. Inventory formulas (ADRD, days of supply, inventory index, target stock) follow Canadian Blood Services (CBS) definitions [2][3]. Reorder point, safety stock and turnover are general inventory theory and are labelled as assumptions.
3. Six of the eighteen formulas cannot be computed exactly today: replacement donations, transfers out vs. issues, expired vs. other discards, deferrals, crossmatches and components are not recorded separately.
4. The default shelf life in `config/blood.php` (42 days) disagrees with the only Davao source found (35 days for whole blood and red cells [12]). This is the most important correction in this file.
5. The brief says stock is aggregate and D1 is undecided. That is out of date: `CLAUDE.md` records D1 as decided on 2026-10-13 (per-bag unit ledger), and the code matches. The "aggregate" column below says what would still work if only `blood_stock` existed.

---

## A. Sourced facts

| # | Fact | Source |
|---|------|--------|
| F1 | CBS defines **red cell demand** = RBC transfused + RBC outdated + RBC wasted (all in-date discards); **ADRD** = red cell demand ÷ number of days; **inventory index** = inventory level ÷ ADRD. | CBS best practices guide, Oct 2018, p.1 [2]; CBS "Understanding hospital inventory" [3] |
| F2 | CBS recommends target inventory of about **4–6 days** of average daily use for red cells and **2 days** for platelets, reviewed at least yearly. | [2] p.3 |
| F3 | CBS: keep a strict "oldest unit first out" policy and alert staff to units outdating soon (e.g. red cells within 5 days); smaller hospitals should transfer soon-to-outdate units to a nearby larger hospital. | [2] pp.3, 6 |
| F4 | CBS: set collection targets from a demand forecast, adjusted for seasonal demand. | [2] p.1 |
| F5 | Transfusion Ontario: ADRD = units used ÷ 90 days; optimal inventory 6–9 days on hand × ADRD (10–12 for remote sites); platelets 1–2 days on hand; minimum emergency stock 4 O-pos and 2 O-neg. | [4] |
| F6 | CBS national shortage plan phases: GREEN > 3 days, AMBER 2–3 days, RED < 2 days of red cell inventory. [uncertain: seen only in a search-result summary of a CBS report legend; the 2023 advisory [5] uses "days on hand" (2.3 days O-neg) but does not restate the bands] | [5] |
| F7 | C:T ratio = units crossmatched ÷ units transfused; a value above 2 indicates excessive ordering (attributed to AABB); introduced by Boral and Henry (1975 or 1977, the article is inconsistent). | Joon et al., Cureus 2024 [6] |
| F8 | Australia's National Blood Authority reports **DAPI** (discards as a percentage of issues) and defines wastage as the share of discards that are "neither inevitable nor appropriate". [uncertain: page timed out; taken from a search summary] | [7] |
| F9 | NHSBT tracks **WAPI** (wastage as a percentage of issues); a 2015 slide gives a hospital red cell target under 2.5%. [uncertain: 2015 slide, search summary only] | [8] |
| F10 | DOH AO 2010-0002 performance indicators: recruit **2%** of the population as potential donors, collect **1%** of the population, repeat donors **20%** of total donors. | [9] |
| F11 | WHO uses whole-blood donations per 1,000 people as the main indicator of blood availability. Medians (fact sheet, 12 June 2026): high-income 28.9, upper-middle 18.2, lower-middle 8.5, low-income 4.5; 55 countries collect fewer than 10 per 1,000. | [1] |
| F12 | A 2024 Lancet Viewpoint argues that the "10 per 1,000" minimum should be discouraged as misleading. [uncertain: secondary summary; AABB page returned 404] | [15] |
| F13 | Shelf lives stated by SPMC Davao (2024): whole blood and red cells **35 days**, platelets **5 days**, fresh frozen plasma up to **1 year**. | SunStar Davao, 25 Jun 2024 [12] |
| F14 | Deferral rate is computed in studies as deferred ÷ presenting donors: 18.84% (NE Malaysia), 19.4% (Dubai). Definitions vary (pre-donation only vs. all). | [17][18] |
| F15 | First-time donor return is conventionally measured as donating again within 12 months. | [19] |

## B. Assumptions (mine, not sourced)

- A1. Reorder point, statistical safety stock, order quantity and inventory turnover use textbook inventory formulas. No open-access blood-specific source was readable (Springer redirected to a login, see sources.md). [NEEDS RESEARCH: ask the adviser for the operations-management reference the college uses]
- A2. Fulfillment rate, unmet demand and time-to-fulfil are BloodLink's own service metrics. There is no external standard; the definitions below are proposals.
- A3. All worked examples use a fictional "Demo Blood Bank", blood type O+, over a 30-day window. **Demo numbers, not Philippine data.**
- A4. Wastage collection-target adjustment and donor-invitation arithmetic (section 16) are my construction from F4 and F14.

---

## C. The stock balance equation

```
closing = opening + collections + transfers_in + replacement_in
          − dispatched − transfers_out − expired − discarded ± adjustments
```

In BloodLink, `closing − opening` for a type and period is `SUM(stock_movements.change)`, so the equation holds by construction. The question is whether each **term** can be separated.

| Term | BloodLink source today | Separable? |
|------|------------------------|------------|
| opening / closing | `COUNT(blood_units WHERE status='available')` at a time, or `blood_stock.units_available` now | Yes (now). For a past date: closing now − sum of later movements |
| collections | `INTAKE` movements whose unit `source` is `drive` or `walk_in`, plus drive donations (`DriveController` writes `INTAKE`, reference `donation drive · drive:#`) | Yes |
| transfers_in | `INTAKE` with `blood_units.source = 'transfer'` | Yes |
| replacement_in | **Not recorded.** No field says a donation replaces a request's units | **No** (gap G1) |
| dispatched | `DISPATCH` movements with `blood_request_id` or reference "Hospital Order" / "Request dispatch" | Partly |
| transfers_out | `DISPATCH` with reference "Transfer" (`StockController::recordDispatch`, reason `transfer`) | **Only by reference text** (gap G2) |
| expired | `DISCARD` with reference "Expired (automatic)" (`routes/console.php`) | Only by reference text |
| discarded | `DISCARD` from staff ("Expired/Discarded"), which also sets unit status `expired` | **Mixed with expired** (gap G3) |
| adjustments | `ADJUST`: count corrections (units become `removed`), counter fixes, donation removed | Yes |

**Worked example (demo).** Opening 30, collections 50, transfers in 6, replacement 0, dispatched 66, transfers out 4, expired 3, discarded 1, adjustments −1:
`30 + 50 + 6 + 0 − 66 − 4 − 3 − 1 − 1 = 11` bags on hand at close.

---

## D. Formula catalogue

"Aggregate" = would it work with only `blood_stock` counters. "Units (D1)" = works with the per-bag ledger BloodLink has.

### 1. ADU / ADRD (average daily use)
- **Definition:** CBS: (transfused + outdated + wasted) ÷ days [2]. BloodLink currently uses bags dispatched ÷ days (`StockStatus::dailyUse`, window `blood.stock.usage_window_days` = 30, shorter for a new organization).
- **Example:** 66 dispatched ÷ 30 = **2.2 bags/day**. CBS-style (66 + 3 + 1) ÷ 30 = 2.33.
- **Field:** `stock_movements` `type='DISPATCH'`, `change`, `created_at`.
- **Note:** the code's sum also includes transfers out (also `DISPATCH`), so with 4 transfers out it computes 70 ÷ 30 = 2.33. Transfers are not patient use and inflate ADU (gap G2).
- **Aggregate:** only if each counter change is logged. **Units:** yes.

### 2. Days of supply (inventory index)
- **Definition:** on hand ÷ ADU [2][3].
- **Example:** 11 ÷ 2.2 = **5.0 days** → "normal" under `config/blood.php` (critical < 2, low < 4, oversupply > 7). With the code's inflated ADU: 11 ÷ 2.33 = 4.7.
- **Field:** `blood_stock.units_available` ÷ `dailyUse`; status in `StockStatus::status`.
- **Cutoffs:** Philippine values [NEEDS RESEARCH: ask PRC or the DOH regional blood center]. The config's 2-day critical line is close to CBS's RED < 2 days (F6, uncertain).
- **Aggregate:** yes. **Units:** yes.

### 3. Safety stock
- **Definition (A1):** simple: SS = ADU × safety days. Statistical: SS = z × σ_d × √L (σ_d = standard deviation of daily use, L = lead time in days, z = service factor).
- **Example (demo):** simple, 2 safety days: 2.2 × 2 = **4.4 bags**. Statistical, σ_d = 1.1, L = 1, z = 1.65 (about 95% service): 1.65 × 1.1 × 1 = **1.8 bags**.
- **Field:** daily `DISPATCH` sums; lead time is not stored [NEEDS RESEARCH: resupply lead time from the Davao regional blood center; ROADMAP Q1 already asks].
- **Aggregate:** yes. **Units:** yes.

### 4. Reorder point
- **Definition (A1):** ROP = ADU × L + SS.
- **Example:** 2.2 × 1 + 4.4 = 6.6 → **7 bags**. At or below 7 bags, request resupply.
- **Field:** as above. Not in the code; the closest is the "low" status.
- **Aggregate:** yes. **Units:** yes.

### 5. Target stock level
- **Definition:** ADU × target days; CBS 4–6 days for red cells, 2 for platelets [2]; Ontario 6–9 days, remote 10–12 [4].
- **Example:** 2.2 × 5 = **11 bags**.
- **Field:** `dailyUse`; target days would be a new `config/blood.php` value.
- **Aggregate:** yes. **Units:** yes.

### 6. Order quantity
- **Definition (A1):** when on hand ≤ ROP: order = target − on hand − units already on order.
- **Example:** on hand 6 (≤ 7), nothing on order: 11 − 6 = **5 bags**.
- **Field:** units on order are not tracked (no transfer request record; TODOaudit notes the transfer reference is free text).
- **Aggregate:** yes. **Units:** yes.

### 7. Wastage rate
- **Definition:** sources divide by **issues**: DAPI = discards ÷ issues × 100 [7]; WAPI = wastage ÷ issues × 100 [9]. BloodLink divides by **intake** (`StockController::wastage`: `DISCARD` ÷ `INTAKE` over `blood.wastage_window_days`).
- **Example:** discards 4 (3 expired + 1 other). Issues basis: 4 ÷ 66 = **6.1%**. BloodLink basis: 4 ÷ 56 = 7.1%.
- **Field:** `stock_movements` `DISCARD`, `DISPATCH`, `INTAKE`. Count corrections (`ADJUST`, status `removed`) are correctly left out.
- **Recommendation:** show the issues-based figure so it can be compared with published DAPI/WAPI, and label the basis.
- **Aggregate:** only with a movement log. **Units:** yes.

### 8. Outdate rate
- **Definition:** expired units ÷ units issued × 100 (one of several conventions; NHSBT reported expiries as % of issues [8], uncertain).
- **Example:** 3 ÷ 66 = **4.5%**.
- **Field:** `DISCARD` with reference "Expired (automatic)". Staff discards are mixed in (gap G3).
- **Aggregate:** no (needs per-bag expiry). **Units:** yes.

### 9. Inventory turnover
- **Definition (A1):** issues ÷ average inventory; average inventory = (opening + closing) ÷ 2.
- **Example:** 66 ÷ ((30 + 11) ÷ 2) = 66 ÷ 20.5 = **3.2 turns in 30 days**, i.e. a bag sits about 30 ÷ 3.2 = 9.3 days on average.
- **Field:** movements plus available-unit counts. The mean age of issued bags (`dispatched` movement time − `blood_units.created_at`) is a better per-bag measure.
- **Aggregate:** yes (approximate). **Units:** yes (exact age).

### 10. Crossmatch-to-transfusion (C:T) ratio
- **Definition:** units crossmatched ÷ units transfused; above 2.0 is excessive ordering [6].
- **Example (demo):** 140 ÷ 60 = **2.33**.
- **Field:** **none.** BloodLink records dispatch to a request, not crossmatch or transfusion. This belongs to a hospital laboratory system.
- **Aggregate / Units:** neither. Recommend listing it as out of scope.

### 11. Fulfillment rate (A2)
- **Definition:** requests `fulfilled` ÷ requests closed (`fulfilled` + `expired`) in the period. A bag-weighted version uses `units_needed`.
- **Example:** 48 fulfilled, 6 expired: 48 ÷ 54 = **88.9%**.
- **Field:** `blood_requests.status`, `dispatched_at` (fulfilled), `expires_at` (expired).
- **Aggregate / Units:** both (request data).

### 12. Unmet demand (A2)
- **Definition:** bags on requests that expired in the period + bags on requests still `awaiting_stock` at period end.
- **Example:** 6 expired requests with 9 bags + 3 awaiting with 5 bags = **14 bags**.
- **Field:** `blood_requests.units_needed`, `status`. `DemandForecast` already splits by status.
- **Caveat:** an expired BloodLink request does not prove the patient went without blood; they may have been served elsewhere.
- **Aggregate / Units:** both.

### 13. Median time-to-fulfil (A2)
- **Definition:** median of (`dispatched_at` − `created_at`) over fulfilled requests. Median, because a few slow requests distort the mean.
- **Example:** 2, 3, 5, 6, 20, 26, 49 hours → **6 hours** (mean 15.9 hours).
- **Field:** `blood_requests.created_at`, `dispatched_at`. A "priority confirmed" time comes from notifications only (`RequestProgress`); a `priority_confirmed_at` column would make a second interval measurable.
- **Aggregate / Units:** both.

### 14. Donor return rate
- **Definition:** of first-time donors in a cohort period, the share who donate again within 12 months [19].
- **Example:** 40 first-timers, 14 returned: **35%**.
- **Field:** first donation per `drive_donations.donor_id` / `donations.donor_id` (attended). Walk-ins without an account (`walk_in_name`) cannot be followed.
- **Related DOH metric:** repeat donors as a share of all donors, target 20% [9]. Example: 30 repeat out of 120 donors = 25%.
- **Aggregate:** no. **Units:** yes (`blood_units.donor_id`) or from donation tables.

### 15. Donor deferral rate
- **Definition:** deferred ÷ presenting donors [17][18].
- **Example:** 15 deferred of 100 presenting: **15%**.
- **Field:** **none.** `drive_donations.attended = false` is not a deferral, and no screening outcome is stored (TODOaudit: "No eligibility/deferral workflow").
- **Aggregate / Units:** neither until a deferral record exists.

### 16. Collection target adjusted for wastage (A4)
- **Definition:** bags to collect = forecast demand ÷ (1 − wastage rate) − expected transfers in. Donors to invite = bags ÷ (1 − deferral rate) ÷ show-up rate.
- **Example:** forecast 70 bags (`DemandForecast` three-period average), wastage 6.1%: 70 ÷ 0.939 = 74.5 → **75 bags**. Deferral 15%: 75 ÷ 0.85 = 88.2 → 89 presenting donors. Show-up 60% of sign-ups (demo): 89 ÷ 0.6 = **149 sign-ups**.
- **Field:** `DemandForecast`, wastage (section 7), `drive_signups` vs. `drive_donations` for show-up. Deferral is missing (see 15).
- **Aggregate:** partly. **Units:** yes.

### 17. WHO donation rate (donations per 1,000 population)
- **Definition:** whole-blood donations in a year ÷ population × 1,000 [1].
- **Demo example:** a province of 1,100,000 people with 8,800 donations: **8.0 per 1,000**. DOH collection target 1% [9] = 11,000 donations (10 per 1,000).
- **Illustration from sourced figures (different years, so indicative only):** the 1% target on the 2024 census population of 112,729,484 [14] is 1,127,295 units. The Philippines reported 1,120,408 units as of December 2017 [13].
- **Field:** BloodLink sees only its own organizations' collections, so it cannot compute a provincial rate on its own. The denominator is PSA population.
- **Caveat:** the fixed benchmark is disputed (F12).

### 18. Stockout date (already built, for completeness)
- **Definition:** today + floor(days of supply), assuming dispatches continue at ADU and nothing comes in (`StockStatus::forUnits`, `runs_out`).
- **Example:** 11 ÷ 2.2 = 5 days → today + 5.

---

## E. FEFO dispatch logic

**Current code (verified):** `BloodRequestController::dispatchRequest` (unexpired bags only) and `StockController::recordDispatch` select `blood_units` with `status = 'available'` ordered by `expires_at`, then `created_at`, which is first-expired-first-out. (`correctCount` orders by unit number, which is right for a count, not an issue.) Expired bags are taken out daily by `bloodlink:expire-units`, bags expiring within `blood.expiring_soon_days` (7) are listed and alerted once (`UnitsExpiringSoon`), and an expired bag can only be discarded (`recordUnitAction`). This matches CBS "oldest unit first out" and short-dated alerts [2] (F3).

FEFO and FIFO give the same order when every bag has the same shelf life. They differ when bags arrive by transfer with less shelf life left, or when anticoagulants differ (35 vs. 42 days). FEFO is the safer rule, and BloodLink uses it.

**Proposed rules (recommendations):**

```
pick(type, n):
    candidates = available bags of `type` with expires_at >= today
    order by expires_at asc, collected_at asc, unit_number asc
    take n, locking rows (already done with lockForUpdate in the transaction)
exceptions, staff-chosen only, never automatic:
    - a clinician asks for fresher blood (e.g. neonatal or massive transfusion) [uncertain: no Philippine protocol found]
    - a bag is reserved for a specific patient (crossmatched), if reservations are ever built
redistribution:
    - bags expiring within N days at a site with low ADU are suggested for transfer to a nearby
      facility with higher ADU (CBS F3); BloodLink's NearbyFacilities already finds candidates
```

A `collected_at` column does not exist; `created_at` (entry time) stands in for it. For transfers, the entry time is not the collection time.

## F. Component-level handling (red cells, platelets, plasma)

**Current state:** one unit is one bag of whole blood (decided 2026-10-16); components are a stated limitation.

**Facts:** blood centers process units into components and hospital blood banks store and issue them (AO 2008-0008 [10]). Shelf lives differ greatly (F13: 35 days, 5 days, up to 1 year). Storage temperatures (red cells about 1–6 °C, platelets 20–24 °C with agitation, plasma frozen) were found only in secondary sources [uncertain]; the WHO cold-chain manual exists but its text was not read.

**What component tracking would need (recommendation, depends on D1 = units, which is in place):**

| Change | Why |
|--------|-----|
| `blood_units.component` enum (`whole_blood`, `red_cells`, `platelets`, `plasma`, `cryo`) | Stock, requests and expiry differ by component |
| `blood_units.parent_unit_id` (nullable FK, `nullOnDelete`) | A whole-blood bag split into components keeps its donor trace |
| A `SPLIT` movement type: −1 whole blood, +1 per component | Keeps the balance equation true |
| Shelf life per component in `config/blood.php` | Replaces the single `shelf_life_days` |
| `blood_requests.component` | A patient needing platelets is not served by red cells |
| Days-of-supply targets per component: red cells 4–6, platelets 1–2 [2][4] | Platelets would always look "critical" against red-cell cutoffs |
| `blood_stock` unique on (organization, type, component) | The counter must split the same way |

Effort is large (L): migrations, every stock write path, forms, forecast and alerts. For a capstone, keep whole blood and state the limitation, but **correct the default shelf life** (below).

## G. Recommendations

1. **Shelf life:** change the default `shelf_life_days` from 42 to 35, or ask the owner and PRC first. The Davao source says 35 days [12], which matches CPDA-1 bags; 42 days applies to additive-solution red cells, which BloodLink does not track. [NEEDS DECISION; confirm with SPMC or the DRMC blood bank in Tagum]
2. **ADU:** count only patient issues (exclude reason `transfer`) in `StockStatus::dailyUse`.
3. **Wastage:** report discards as a percentage of issues, as DAPI/WAPI do, with the basis labelled.
4. **Movement detail:** add a `reason` column to `stock_movements` (`patient_issue`, `transfer_out`, `expired`, `damaged`, `replacement`, ...) instead of parsing `reference` text. This fixes G1–G3 (see file 02).
5. **Out of scope:** declare C:T ratio as outside BloodLink; it needs laboratory crossmatch data.
6. Keep every figure advisory, as `ROADMAP.md` requires.

## H. Open items

- [uncertain] F6 CBS phase bands, F8 DAPI page, F9 WAPI 2.5% target, F12 Lancet Viewpoint, storage temperatures.
- [NEEDS RESEARCH] Philippine stock-status cutoffs and lead time (PRC / DOH regional blood center / adviser); Philippine expiry and disposal rules beyond AO 2008-0008's 48-hour rule for TTI-reactive blood (DOH Manual of Standards for blood service facilities, not found online); operations reference for ROP/safety stock (adviser).
