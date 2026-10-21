# ROADMAP: forecasting, low-stock automation, ML service

Branch: `feat/forecasting-automation` (from `feat/deploy-hardening`, 2026-10-22).

Three goals, in phases:

1. Statistical forecasting and predictive indicators.
2. A Redis-backed low-stock alert pipeline.
3. An optional Python machine-learning service, evaluated on a labelled dataset.

## Ground rules (apply to every phase)

- Laravel makes every decision. Forecasts and model output are advisory: they are never used to rank, delay or refuse a blood request.
- Rule-based fallbacks stay: `config/blood.php` thresholds (`App\Support\StockStatus`) and the three-period average (`App\Support\DemandForecast`) work with Redis and the ML service both down.
- Donor privacy (RA 10173: consent, minimization): organizations never see donor contact details; the system sends the messages. Only totals, never personal data, leave Laravel.
- Synthetic or public data is labelled as such in code, UI and docs, and is never shown as real Philippine demand.
- Unsourced figures are tagged [NEEDS DECISION] or [NEEDS RESEARCH].
- New migrations only. Claude writes migrations and never runs `migrate`, `migrate:fresh`, `rollback`, `db:wipe` or anything that deletes data.
- A box is ticked only after `php artisan route:list`, `view:cache`, `migrate:status`, the tests and a manual check. Anything not verified is said.
- Work goes in batches of 3-5 tasks, each approved first, committed on the branch, and logged below.

## Open decisions

| ID | Decision | Needed for | Status |
|----|----------|-----------|--------|
| F1 | Organizations currently see donor emails (donor search, drive and stock donor pickers) and phone (check-in page). Remove them, finding walk-ins by name and check-in code instead? | Privacy rule, before Phase 2 | [NEEDS DECISION] |
| F2 | Who the automatic low-stock alert tells: organization staff only (recommended), or donors as well? | Phase 2 | [NEEDS DECISION] |
| F3 | Redis on Windows: Memurai, WSL or Docker. | Phase 2 gate | [NEEDS DECISION] |
| F4 | What the ML model predicts: bags requested per blood type per period (recommended, totals only) or donor return (personal data, needs a consent review). | Phase 3 | [NEEDS DECISION] |
| F5 | Dataset for Phase 3. No real Philippine demand data is available; any public dataset must be named and labelled. | Phase 3 | [NEEDS RESEARCH] |
| F6 | Minimum of 3 past periods before the forecast error is shown. | Phase 1 | Working value, not sourced |

## Phase 0: review (no edits)

Gate: none.

- [x] Reviewed `CLAUDE.md`, `plans/revisions/bloodlink-revisions.md`, `TODOaudit.md`, `DemandForecast`, `StockStatus`, `DonorAlerts`, cache/queue config (2026-10-22). `bloodlink-revisions-review.md` was not found; the nearest file is `plans/revisions/bloodlink-revisions.md`.

## Phase 1: forecasting and predictive indicators

Gate: Phase 0 reported and approved (2026-10-22).

- [x] Demo data flagged on the demand panel (org and admin dashboards) and the stock outlook
- [x] Forecast accuracy: past-period test of the three-period average against "same as last period"
- [x] Next-month outlook per blood type on the stock page (expected requests vs bags on hand), marked advisory
- [x] Tests in `BloodLinkWorkflowTest`
- [ ] Projected days to stockout per type from current daily use (`StockStatus`), shown as a date
- [ ] Optional: a seasonal or smoothing method compared on the same past-period test, kept only if it beats the three-period average [NEEDS DECISION]
- [ ] Docs: `CLAUDE.md` forecast paragraph, `/terms` or `/privacy` only if what is collected changes (it does not so far)

## Phase 2: Redis low-stock alert pipeline

Gate: Phase 1 complete, F1-F3 answered, Redis running locally.

- [ ] `predis/predis` installed; `REDIS_CLIENT=predis`; `failover` cache and queue (Redis first, database second)
- [ ] One trigger after every stock write (intake, drive donation, request donation, dispatch, discard, `bloodlink:expire-units`), run after commit
- [ ] Low-stock check uses `StockStatus` (config thresholds); de-duplicated with a cooldown lock so one dip sends one alert
- [ ] Notification through `AlsoSentByEmail` and `ShouldQueue`; audit entry
- [ ] Works with Redis stopped (falls back to the database), tested

## Phase 3: optional Python ML service

Gate: Phase 2 complete, F4-F5 answered.

- [ ] Python service in its own folder with pinned dependencies; receives totals only
- [ ] Evaluated on the labelled dataset with the same past-period test as Phase 1, compared against the three-period average
- [ ] Laravel calls it with a short timeout and falls back to `DemandForecast` when it is down or slower
- [ ] Output labelled as a model estimate and as advisory wherever shown
- [ ] Dataset source, licence and "not Philippine demand" label in code, UI and docs

## Progress log

- **2026-10-22, Phase 0:** review done, no edits. Baseline: 120 routes, views compile, 117/118 tests pass (the failing one is `SecurityTest::test_disguised_and_oversized_uploads_are_refused`: PHP cannot read its temp upload in `D:\Temp`, likely the known `upload_tmp_dir` issue, unconfirmed). One migration pending on the development database (`2026_10_17_000001_add_terms_accepted_at_to_users_table`).
- **2026-10-22, Phase 1 batch 1:** demo-data notice, forecast accuracy test, next-month outlook on the stock page, tests. No migration. See the commit for verification.
