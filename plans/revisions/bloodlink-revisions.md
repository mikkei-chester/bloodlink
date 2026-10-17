# BloodLink — Revisions Review Spec (for Claude Code)

Project: BloodLink (Laravel 13, Blade, Bootstrap 5 via Sass, MySQL/XAMPP, Chart.js, Leaflet). Capstone aligned with UN SDG 3.
Owners: Mikkei (Mike Chester Dumail), Jeric Semillano. Davao del Norte State College.

---

## 0. Instructions for Claude Code

1. Read `CLAUDE.md` and this file first.
2. **Phase 1 — Review (NO edits).** For each of the nine items in §3, search the codebase, report what exists, what is missing, what contradicts this spec. Output a findings list.
3. **Phase 2 — Plan.** Propose work in batches of 3–5 tasks. **Wait for user approval** before each batch.
4. **Phase 3 — Implement one batch at a time.** Commit each batch on branch `feat/revisions`.

Hard rules:
- New migrations only. **Never edit a migration that already ran.**
- **Never run** `migrate`, `migrate:fresh`, `migrate:rollback`, `db:wipe` or anything that deletes data. Write the migration and tell the user to run it.
- Verify with `php artisan route:list`, `view:cache`, `migrate:status`, and tests. Tick a checkbox only after verification.
- Do not invent facts. If something is unsourced, keep its tag.

Tags used below: **[DECIDED]**, **[ASSUMPTION]**, **[SOURCED]**, **[NEEDS DECISION]**, **[NEEDS RESEARCH]**.

---

## 1. Project context (verify against the code — do not trust blindly)

- `users.role` is only `donor | requester | admin`. An organization is a normal user with an `organizations` row; `org_type` is `hospital | blood_bank | ngo | other`.
- Every blood request targets one verified organization, which confirms priority (`priority_confirmed`, `confirmed_urgency`).
- Org flow: blood bank first; if no stock, suggest nearest facility with stock.
- Donors browse drives. Logging an attended drive donation verifies the donor (`verified_by` = org user).
- Donor verification has two paths: self-submitted donor card approved by admin (`id_document_path`), or org-confirmed by logging a donation. The verified badge is for prioritization and **never gates participation**. Donor search is intentionally NOT limited to verified donors.
- Stock: aggregate `blood_stock` (org + blood_type). `blood_units` and `stock_movements` appear in ERD/notes; earlier decision called them out of scope, but the last audit found the tables and write paths exist. `TODOaudit.md` and `todofixes.md` disagree (item D15). **Verify in code.**
- Chapter I draft: 6 objectives, FR-1..FR-27, NFR-1..NFR-11, Limitations.
- Known unrelated open bugs: PHP `upload_tmp_dir` unset; 403 on `/dashboard` for donor/requester; login/registration routing.

---

## 2. Decisions needed (user answers; Claude Code must not guess)

| ID | Decision | Status |
|----|----------|--------|
| **D1** | **Stock model.** A: keep aggregate `blood_stock` (document expiry/bag-to-person as a limitation). B: add/activate `blood_units` (per-bag row with `unit_number`, `component`, `volume_ml`, `collected_at`, `expires_at`, `status`, donor link) and derive stock from it. Blocks items 2, 3, 9. | [NEEDS DECISION] |
| D2 | How priority is set after urgency is removed. Leaning: the org assigns a tier on review (reuse `confirmed_urgency`). | [NEEDS DECISION] |
| D3 | Donor/relative priority and credits (item 8). | [NEEDS DECISION] |
| D4 | Canonical crimson and sidebar option (item 6). | [NEEDS DECISION] |
| D5 | Remove the sidebar "Become a Donor" link for everyone (item 7). Leaning yes. | [NEEDS DECISION] |
| D6 | Forecast audience: org dashboard, admin, or both. | [NEEDS DECISION] |
| D7 | Whole-blood donation interval. Proposed 84 days (12 weeks). The wireframe's "45 days" is unsupported. | [NEEDS DECISION] |
| D8 | Expiry / disposal rules (item 2). | [NEEDS RESEARCH] |

If D1 is unanswered, implement only work that does not depend on it, and flag the rest.

---

## 3. The nine items

### 1. Forecasting (demand trend: monthly / quarterly / yearly)
Goal: show demand trend and a simple forecast.
- Demand = units on **fulfilled** requests, grouped by a new `blood_requests.fulfilled_at`. Show **unmet demand** (awaiting_stock / expired) as a separate series.
- Chart.js with a Monthly (last 12) / Quarterly (last 8) / Yearly toggle.
- Forecast = average of last 3 periods. Under 3 periods: show "Not enough data". A same-period-last-year line only with 24+ months.
- Needs migration for `fulfilled_at` (nullable, backfill from `updated_at` where status = fulfilled — tell user, don't run), and a **clearly labelled demo seeder**.
- [ASSUMPTION] Full dispatch only; no partial fulfillment.

Acceptance:
- [ ] `fulfilled_at` migration written and set wherever status becomes fulfilled
- [ ] Aggregation service (period grouping) with tests
- [ ] Chart + toggle on the chosen dashboard (D6)
- [ ] Empty/low-data state
- [ ] Demo seeder labelled as demo data

### 2. Blood expiry handling [NEEDS RESEARCH]
- Shelf lives (study-guide figures, **not Philippine**): red cells 21 d (CPD), 35 d (CPDA-1), 42 d (additive solution) at 1–6 °C; platelets 5 d; frozen plasma/cryo up to 1 yr at ≤ −18 °C; thawed cryo hours.
- Research PH disposal/wastage rules (DOH / PRC). **Do not invent answers**; mark unresolved items.
- If D1 = B: `config/blood.php` shelf lives; daily scheduled command marks expired units (write `AuditLog::record()`); oldest-expiry-first dispatch (FEFO); expiring-soon alerts; wastage KPI.
- If D1 = A: document as a Limitation in Chapter I.

Acceptance:
- [ ] Research notes with sources, gaps flagged
- [ ] (D1=B) config, scheduled command, FEFO, alerts, wastage KPI, tests
- [ ] (D1=A) Limitation paragraph drafted

### 3. Unit of bags (measurement, volume, link to a person)
- A **unit** = one bag or one product, not a volume.
- Whole blood 450 mL ±10% (405–495 mL); 500 mL bag systems exist.
- Red cells ~225–350 mL (300–400 with additive); platelets 50–60 mL per random-donor unit, 150–300 mL apheresis; plasma ~200–375 mL; cryo ~10–25 mL.
- PRC page: whole blood separates into one unit each of red cells, plasma, platelets.
- Schema direction:
  - `drive_donations`: add `unit_number` (unique, e.g. `BL-{org_id}-{year}-{sequence}`, ISBT-128-style), `donation_type`, `volume_ml`
  - `blood_stock.component`, `unique(org_id, blood_type, component)`
  - `blood_requests.component`
  - `config/blood.php`: targets, shelf life, intervals
- Eligibility in config: interval 84 days (D7), age 16–65 (16–17 need consent), min 50 kg.

Acceptance:
- [ ] `config/blood.php`
- [ ] Migration(s) for unit number, donation type, volume, component
- [ ] Unit number generator, unique, tested
- [ ] Forms/views show unit + component
- [ ] Eligibility check uses config

### 4. Inventory thresholds (ADRD) — confirm with adviser
ADRD = average daily red cell demand (Canadian Blood Services term).

```
ADU        = units dispensed in last N days ÷ N      (N = 30, or days org has existed if fewer)
DoS        = on hand ÷ ADU
Reorder pt = ADU × lead time + safety stock          (lead time ≈ 3 d; safety ≈ 1–2 d of ADU)
Target     = ADU × target days                       (red cells 4–6, platelets ~2)
Order qty  = Target − on hand   (when on hand ≤ reorder point)
```
Bands (days of supply): out of stock = 0 units; critical < 2; low 2 to < 4; normal 4–7; oversupply > 7. **The oversupply cutoff is a judgment call, not published.** Small-number rules: under 2 units is critical regardless; no oversupply flag under 10 units; no history → fixed unit floors; optional 1.5× O-type target. Philippine cutoffs were not found — ask adviser or PRC.

```php
public static function status(int $onHand, float $adu, int $minUnits = 2, int $minSurplus = 10): array
{
    if ($onHand <= 0) return ['out_of_stock', null];
    if ($adu <= 0) { return [$onHand < $minUnits ? 'critical' : ($onHand < $minUnits * 2 ? 'low' : 'normal'), null]; }
    $dos = $onHand / $adu;
    $status = match (true) {
        $dos < 2  => 'critical',
        $dos < 4  => 'low',
        $dos <= 7 => 'normal',
        default   => $onHand > $minSurplus ? 'oversupply' : 'normal',
    };
    if ($onHand < $minUnits) $status = 'critical';
    return [$status, round($dos, 1)];
}
```
ADU query: `BloodRequest` where `status='fulfilled'` and `fulfilled_at >= now()->subDays($days)`, sum `units_needed` by `blood_type_needed`. Depends on item 1's `fulfilled_at`. Cutoffs in config, not hardcoded.

Acceptance:
- [ ] `StockStatus` service + unit tests for each band and edge case
- [ ] Cutoffs in `config/blood.php`
- [ ] Status badge (text + color) on org inventory and admin views
- [ ] Note in docs that cutoffs are unconfirmed

### 5. Remove urgency from Request Blood
- Remove the field from the form, `BloodRequestController@store` validation, and requester views.
- New migration makes `urgency` **nullable** (do not drop yet).
- Org assigns priority via existing `confirmed_urgency` / `priority_confirmed` (per D2). Until then, sort by `expires_at`, then `created_at`.
- Grep list: `urgency`, `confirmed_urgency`, `priority_confirmed`, `effective_urgency`, `badge-urgent`, `urgencyDot`, "Critical", "Suggested". Update docs (README, Chapter I FRs, flow diagrams).

Acceptance:
- [ ] Form, validation, views cleaned
- [ ] Nullable migration written
- [ ] No remaining requester-facing urgency UI (grep clean or justified)
- [ ] Sorting fallback works
- [ ] Docs updated

### 6. Dashboard color palette
Current state: brand `#A6322F`, dark `#7E2624`, light `#F6E4E3`, page `#FAF3F1`; sidebar `#1C1C1E` (hover `#2A2A2D`); other crimsons in use: `#C0392B`, `#A6322F`, `#7A231D`, `#8E2A23`. Sidebar styles are duplicated in `layouts/sidebar.blade.php`, `orgSidebar`, `adminSidebar`, and the static `lifelink-static/assets/css/style.css`.
- Inventory every hex in views/CSS/Sass; propose a CSS-variable token set; apply to all three sidebar layouts and page headers. Sass `$primary` stays the single source.
- Sidebar options (D4): **A) deep maroon with cream text (recommended)**, B) cream sidebar with crimson active pill, C) deep teal. Minimum contrast 4.5:1 for text.
- Status colors (success/warning/info) stay but must not be the only signal.

Acceptance:
- [ ] Hex inventory report
- [ ] Token set defined once; hardcoded hex replaced
- [ ] All three sidebars consistent
- [ ] Contrast checked

### 7. Verified donor UI
- Remove "Become a Donor" / verify link from the sidebar (D5).
- Profile verification card by `verification_status`: none → "Verify as a donor" (existing `donors.create`); pending → under review; rejected → note + resubmit (build if missing); approved → badge + date.
- Reusable badge component (text, not color alone) on profile header, sidebar user card, org donor-search results, admin lists.
- Badge is for prioritization only; never gate participation.

Acceptance:
- [ ] Sidebar link removed in all donor layouts
- [ ] Profile card covers all four states
- [ ] `<x-verified-badge>` used in the four places
- [ ] Resubmit flow works

### 8. Priority for donors and their relatives [NEEDS DECISION D3]
Policy caution: in 2018 PRC chair Gordon asked hospitals to stop requiring patients to replace blood (RA 7719); PRC South Cotabato (2024) dropped its donor-card requirement. **Never delay or block a clinically urgent request.**
If built: clinical tier set by blood bank → needed-by date → config-flagged donor tie-breaker **only within the same tier** (default OFF) → request age.
Relatives: optional `linked_donor_id` + `relationship`, requires org confirmation.

Acceptance (only after D3):
- [ ] Ordering function with tests proving clinical tier always wins
- [ ] Config flag default off
- [ ] Relative link + org confirmation
- [ ] Policy note in docs

### 9. Blood supply movements and replacement / family donation
Source check:
- Replacement donors are real (secondary source), but the **PRC National Blood Service page says nothing about replacement or credits**.
- The pasted claim ("PRC keeps donor credits for donor/family; replacement goes to general inventory without deducting credits; hospitals ask families to replace bags") cites US pages that cannot support it. **Treat "credits" as unverified.**
- Movement types: `voluntary_donation`, `replacement_donation`, `transfer_in`, `dispatch`, `transfer_out`, `expired`, `discarded`, `adjustment`.
- Replacement tracked via `drive_donations.replacement_for_request_id` or a `donation_purpose` enum; shown as "Replacement: 1 of 2 units". Optional; **never blocks dispatch**.
- Separate `donor_credits` ledger only if D3 says yes. Open question: does a replacement donation earn credit?
- Depends on D1.

Acceptance:
- [ ] Verify whether `stock_movements` exists and which writes use it
- [ ] Movement type enum + writes on every stock change
- [ ] Replacement link + progress display
- [ ] Dispatch not blocked by replacement status
- [ ] Credits only if D3

---

## 4. Suggested order
1. Answer D1, D2, D3, D4, D5, D7.
2. Item 5 (urgency) and item 7 (verified UI) — small, independent.
3. Item 6 (palette).
4. `fulfilled_at` → item 4 (thresholds) → item 1 (forecasting).
5. Item 3 (units) → item 2 (expiry) → item 9 (movements) — all gated on D1.
6. Item 8 last, only if D3 = yes.

## 5. Docs to update
README, `TODO*.md`, Chapter I (FRs, Limitations, objectives), ERD, flow diagrams (`bloodlink-*-flow.md`), Zoo/Claude rules file.

## 6. Sources (verify before citing)
- PRC National Blood Service page (no replacement/credit language).
- Inquirer 2018: PRC chair Gordon asks hospitals to stop requiring replacement.
- PIA 2024: PRC South Cotabato drops donor-card requirement.
- Canadian Blood Services (ADRD, days of supply).
- Study-guide shelf-life/volume figures (non-Philippine).
- Secondary source on replacement donors.
- Philippine threshold cutoffs: **not found** — ask adviser/PRC.