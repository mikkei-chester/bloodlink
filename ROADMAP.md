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
| F1 | Organizations currently see donor emails (donor search, drive and stock donor pickers) and phone (check-in page). Remove them, finding walk-ins by name and check-in code instead? | Privacy rule, before Phase 2 | Decided 2026-10-22: removed. Search by name or exact email; results show name, city, donor card |
| F2 | Who the automatic low-stock alert tells: organization staff only (recommended), or donors as well? | Phase 2 | Decided 2026-10-22: staff of the organization, plus administrators for out of stock (`blood.stock_alerts.notify_admins`, a working choice). Donors only when staff press "Call donors" |
| F3 | Redis on Windows: Memurai, WSL or Docker. None is installed (checked 2026-10-22: no Docker, no Memurai, WSL has no distribution). Recommended: Memurai Developer, a native Windows service like XAMPP's MySQL; its licence limits for development use are [NEEDS RESEARCH]. | Phase 2 batch 2 | Recommended, waiting on install |
| F4 | What the ML model predicts: bags requested per blood type per period (recommended, totals only) or donor return (personal data, needs a consent review). | Phase 3 | Decided 2026-10-22 (owner left it to Claude): bags per blood type per month, totals only |
| F5 | Dataset for Phase 3. No real Philippine demand data is available; any public dataset must be named and labelled. | Phase 3 | Decided 2026-10-22: labelled synthetic data plus BloodLink's own export. A public dataset is still [NEEDS RESEARCH] |
| F6 | Minimum of 3 past periods before the forecast error is shown. | Phase 1 | Working value, not sourced |

## Phase 0: review (no edits)

Gate: none.

- [x] Reviewed `CLAUDE.md`, `plans/revisions/bloodlink-revisions.md`, `TODOaudit.md`, `DemandForecast`, `StockStatus`, `DonorAlerts`, cache/queue config (2026-10-22). `bloodlink-revisions-review.md` was not found; the nearest file is `plans/revisions/bloodlink-revisions.md`.

## Phase 1: forecasting and predictive indicators

Batch 2 deferred on 2026-10-22 when the owner moved to Phase 2.

Gate: Phase 0 reported and approved (2026-10-22).

- [x] Demo data flagged on the demand panel (org and admin dashboards) and the stock outlook
- [x] Forecast accuracy: past-period test of the three-period average against "same as last period"
- [x] Next-month outlook per blood type on the stock page (expected requests vs bags on hand), marked advisory
- [x] Tests in `BloodLinkWorkflowTest`
- [ ] Projected days to stockout per type from current daily use (`StockStatus`), shown as a date
- [ ] Optional: a seasonal or smoothing method compared on the same past-period test, kept only if it beats the three-period average [NEEDS DECISION]
- [ ] Docs: `CLAUDE.md` forecast paragraph, `/terms` or `/privacy` only if what is collected changes (it does not so far)

## Phase 2: Redis low-stock alert pipeline

Gate: F1-F3 answered, Redis running locally. Started 2026-10-22 on the owner's go-ahead with Phase 1 batch 2 deferred and Redis not yet installed; batch 1 needs no Redis (it runs on the database queue and cache).

- [x] F1: organizations no longer see donor email or phone (search, donor pickers, check-in, donor responses); `/privacy` updated
- [x] One trigger after every stock write: `BloodStock::booted()` queues `CheckStockLevel` after commit when `units_available` changes
- [x] Low-stock check uses `StockStatus` (config thresholds); one open alert per type in `stock_alerts`, told again only when worse, closed when normal; cache lock per type
- [x] `LowStockAlert` through `AlsoSentByEmail` and `ShouldQueue`; audit entries; open alerts on the org stock page and admin dashboard
- [ ] Migration `2026_10_22_000001_create_stock_alerts_table` run on the development database (owner runs `php artisan migrate`)
- [x] `predis/predis` 3.7 installed; `.env.example` uses `REDIS_CLIENT=predis`; failover queue (Redis, then database) and lock stores (`redis,database`) for the alert pipeline only, opt-in by `.env`
- [x] Works with Redis stopped (falls back to the database queue and lock), tested against a closed port
- [x] Daily `bloodlink:check-stock` catches types that drift low without a stock change
- [ ] Verified with Redis actually running: jobs land in Redis, the Redis worker runs them, the lock is taken in Redis (blocked: no Redis server installed)

Design change (2026-10-22): the app-wide cache is **not** moved onto the failover store. Measured with Redis down on this Windows machine: about 2 s per cache call with the default timeout and about 0.3 s even at a 0.1 s timeout, because the failover store retries Redis on every call. Rate limits use the cache on every form, so the whole site would slow down. Redis carries only the alert pipeline.

## Phase 3: optional Python ML service

Gate: F4-F5 answered. Started 2026-10-22 on the owner's go-ahead, with Phase 2's Redis-up check left for the owner to test.

- [x] `ml/` with pinned dependencies (`requirements.txt`); reads totals only
- [x] `bloodlink:export-demand`: monthly bags per blood type, demo share separate, no personal data, audit entry
- [x] Labelled synthetic dataset (`ml/synthetic.py`, `source` column, docs)
- [x] Evaluated with a rolling-origin test against the three-period average, last month and same month last year (`ml/RESULTS.md`)
- [ ] Re-run on real BloodLink data once there are at least 16 complete months (two years preferred)
- [ ] Laravel integration: **not recommended for now.** The model did not reliably beat the three-period average on six synthetic datasets. Revisit only if it wins on real data, and then show it as an advisory model estimate next to the average, with a short timeout and `DemandForecast` as the fallback [NEEDS DECISION]

## Progress log

- **2026-10-22, Phase 0:** review done, no edits. Baseline: 120 routes, views compile, 117/118 tests pass (the failing one is `SecurityTest::test_disguised_and_oversized_uploads_are_refused`: PHP cannot read its temp upload in `D:\Temp`, likely the known `upload_tmp_dir` issue, unconfirmed). One migration pending on the development database (`2026_10_17_000001_add_terms_accepted_at_to_users_table`).
- **2026-10-22, Phase 1 batch 1:** demo-data notice, forecast accuracy test, next-month outlook on the stock page, tests. No migration. See the commit for verification.
- **2026-10-22, Phase 2 batch 1:** donor contact details hidden from organizations (F1); automatic stock alerts (`stock_alerts`, `StockAlerts`, `CheckStockLevel`, `LowStockAlert`) with panels on the org stock page and admin dashboard. New migration `2026_10_22_000001_create_stock_alerts_table`, not run. No Redis yet: runs on the database queue and cache.
- **2026-10-22, Phase 2 batch 2:** predis, Redis-first queue and lock for stock alerts with database fallback, `StockAlerts::withLock` (Laravel's failover cache does not cover locks), `bloodlink:check-stock` daily, README Redis setup for Windows. Redis itself still not installed, so the Redis-up path is unverified.
- **2026-10-22, Phase 3 batch 1:** `ml/` experiment (synthetic generator, rolling-origin evaluation, results), `bloodlink:export-demand`. Finding: the gradient-boosting model ties the three-period average (wins on totals in 3 of 6 synthetic runs, loses in 3). Recommendation: keep the average; no app integration yet.
