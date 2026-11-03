# ROADMAP: forecasting, low-stock automation, ML service

Branch: `feat/forecasting-automation` (from `feat/deploy-hardening`, 2026-10-22); merged into `main` on 2026-10-27 with the refactor and dashboard UX branches, and pushed.

## Resume here (updated 2026-10-27)

**State:** all three phases are built, the owner's manual test passed (2026-10-23, see the log below), and the work is merged into `main` (with the staff Notifications page). All 148 tests pass. What is left is step 3, asking officials; steps 1, 2 and 4 are done or skipped.

**Next steps, in order:**

1. **Redis: skipped for now (decided 2026-10-23).** Alerts run on the database queue and cache, the default that the tests cover. Memurai would not install: MSI 1603, "SFXCA: Failed to create temp directory. Error code 5". This happened 4 times, from this session and from the owner's own window, with `TEMP` on `D:\Temp` and again on `C:`, so the temp folder was not the cause; Controlled folder access is off. The real cause is unknown. If Redis is wanted later (for example, the adviser asks to see it): try a portable Redis for Windows build (no installer) or WSL with official Redis, then add `REDIS_CLIENT=predis`, `STOCK_ALERTS_QUEUE=failover` and `STOCK_ALERTS_LOCK_STORES=redis,database` to `.env` and run `php artisan config:clear`.
2. **Manual test** (passed 2026-10-23, apart from Redis), with `composer dev` running and alert emails read from `storage/logs/laravel.log`:
   - **Stock alerts:** record 6 O+, then dispatch down to 4 (Low, email), 3 (no new email), 1 (Critical, "getting worse"), and 0 (Out of stock, admin email and admin dashboard). Intake about 30 bags closes it. After any dispatch, the status follows days of supply, not bag count.
   - **Admin "to spare":** with a second verified organization that has O+ and a map location, `/admin` lists it under the alert.
   - **Stockout estimate:** "O+ may run out around ..." shows on the stock page while O+ is low or critical.
   - **Donor privacy:** donor search shows no email; a partial email finds nothing; the full email finds the member; the check-in page shows no phone.
   - **Daily re-check:** `php artisan bloodlink:check-stock`.
   - **Redis:** only if Redis is set up later. Run `redis-cli monitor` while dispatching (expect `queues:default`), then stop Redis and dispatch again (it should still work through the database).
3. **Ask officials** (Q1 below):
   - their low and critical levels per blood type;
   - restock lead time;
   - any DOH or PRC policy document;
   - monthly bags issued per blood type for 2-3 years, totals only, for the `ml/` experiment.
4. ~~**Push and open the pull request** to `main` once testing passes.~~ Done 2026-10-27: merged into `main` locally by fast-forward and pushed.

**Not done, by choice:**
- The ML model is not wired into the app; it only ties the 3-month average (`ml/RESULTS.md`).
- No public demand dataset was found.
- The smoothing comparison was dropped.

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
| F3 | Redis on Windows: Memurai, WSL or Docker. None is installed (checked 2026-10-22: no Docker, no Memurai, WSL has no distribution). Recommended: Memurai Developer, a native Windows service like XAMPP's MySQL; its licence limits for development use are [NEEDS RESEARCH]. | Phase 2 batch 2 | Skipped 2026-10-23: Memurai install failed 4 times (cause unknown); Redis stays optional |
| F4 | What the ML model predicts: bags requested per blood type per period (recommended, totals only) or donor return (personal data, needs a consent review). | Phase 3 | Decided 2026-10-22 (owner left it to Claude): bags per blood type per month, totals only |
| F5 | Dataset for Phase 3. No real Philippine demand data is available; any public dataset must be named and labelled. | Phase 3 | Decided 2026-10-22: labelled synthetic data plus BloodLink's own export. A public dataset is still [NEEDS RESEARCH] |
| F6 | Minimum of 3 past periods before the forecast error is shown. | Phase 1 | Working value, not sourced |

## Questions for the owner and adviser

None of these block the work; each is a working value in the code that someone should confirm or change.

| # | Question | Where it lives | Current value |
|---|----------|----------------|---------------|
| Q1 | Stock status cutoffs. **Sourced 2026-11-03** (owner asked to apply the research): critical under 2 days (Canadian Blood Services RED), low 2 to 3 days inclusive (CBS AMBER; America's Blood Centers calls 2 days low), oversupply over 9 days (above Ontario's 6-9 day hospital optimum). Was: low under 4, oversupply over 7, a CBS label with no source written down. Unit floors 2 / 5 / 10 are still unsourced. Sources and URLs in `config/blood.php`. None is Philippine; still ask the adviser or PRC. | `config/blood.php` `stock` | Foreign-sourced; Philippine confirmation pending |
| Q2 | Administrators are emailed only when a type is out of stock. Should critical also reach them? | `blood.stock_alerts.notify_admins` | `['out_of_stock']`; Claude recommends keeping it (admins see every open alert on the dashboard anyway). Kept 2026-10-22 (owner's go-ahead on Claude's recommendation). Instead, each admin alert now lists the nearest facilities with that type to spare |
| Q3 | Forecast error is shown only after 3 past periods can be tested. | `DemandForecast::MIN_BACKTESTS` | 3, kept (owner left it to Claude) |
| Q4 | Memurai Developer licence limits for development use, if Memurai is the Redis choice. | README | Checked 2026-10-22: Developer licence allows design, development, testing and demos, forbids production, no expiry; may send usage data to Memurai; auto-updates cannot be switched off. Owner said yes. Install failed 4 times (MSI 1603, "Failed to create temp directory. Error code 5"), also after moving TEMP to `C:`. Redis skipped for now |
| Q5 | A public blood-demand dataset for the ML experiment (named, licensed, labelled as not Philippine). | `ml/` | Searched 2026-10-22: no open monthly demand-by-type dataset found (Korea's data.go.kr has one year of monthly donations only; NHSBT and Korea HIRA data need a request). Best source: aggregated monthly totals from a local blood bank |
| Q6 | Whether the ML model is ever shown in the app. Only if it beats the three-period average on real data. | `ml/RESULTS.md` | No (owner, 2026-10-22) |
| Q7 | The stockout date assumes bags keep going out at the last 30 days' rate and none come in. Is that framing clear enough for staff, or should it be hidden until there is more history? | stock page | Owner found it unclear. Reworded 2026-10-22 and shown only for types already low or critical |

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
- [x] Projected stockout date per type at the recent dispatch rate (`StockStatus` `runs_out`), on the stock page, marked advisory
- [x] Test that forecasts, outlooks, stockout dates and stock alerts never change the order of requests (member and organization lists)
- [x] Docs: `CLAUDE.md` forecast and stock-alert paragraphs. `/privacy` needed no change for Phase 1 (nothing new is collected)
- [-] Smoothing method comparison: dropped 2026-10-22. Phase 3 showed even a gradient-boosting model only ties the three-period average, so a further method is not worth the time now

## Phase 2: Redis low-stock alert pipeline

Gate: F1-F3 answered, Redis running locally. Started 2026-10-22 on the owner's go-ahead with Phase 1 batch 2 deferred and Redis not yet installed; batch 1 needs no Redis (it runs on the database queue and cache).

- [x] F1: organizations no longer see donor email or phone (search, donor pickers, check-in, donor responses); `/privacy` updated
- [x] One trigger after every stock write: `BloodStock::booted()` queues `CheckStockLevel` after commit when `units_available` changes
- [x] Low-stock check uses `StockStatus` (config thresholds); one open alert per type in `stock_alerts`, told again only when worse, closed when normal; cache lock per type
- [x] `LowStockAlert` through `AlsoSentByEmail` and `ShouldQueue`; audit entries; open alerts on the org stock page and admin dashboard
- [x] Migration `2026_10_22_000001_create_stock_alerts_table` run on the development database (owner, 2026-10-22)
- [x] `predis/predis` 3.7 installed; `.env.example` uses `REDIS_CLIENT=predis`; failover queue (Redis, then database) and lock stores (`redis,database`) for the alert pipeline only, opt-in by `.env`
- [x] Works with Redis stopped (falls back to the database queue and lock), tested against a closed port
- [x] Daily `bloodlink:check-stock` catches types that drift low without a stock change
- [ ] Verified with Redis actually running: jobs land in Redis, the Redis worker runs them, the lock is taken in Redis (deferred 2026-10-23: Redis skipped for now; the database fallback is tested)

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
- **2026-10-22, Phase 1 batch 2:** projected stockout date on the stock page; test that advisory figures never reorder requests; questions table for the owner and adviser. Smoothing comparison dropped (see Phase 3 result).
- **2026-10-22, answers to Q1-Q7:** stockout line reworded and limited to low or critical types; licence and dataset research recorded in the questions table; Memurai not installed yet.
- **2026-10-22, admin alerts and Memurai:** each open alert on the admin dashboard lists the nearest verified facilities with that type to spare. Memurai install attempted twice with winget and failed on the temp folder; handed to the owner.
- **2026-10-23, Redis skipped:** Memurai failed to install twice more (owner's window, then after moving TEMP to `C:` and restarting). The owner chose to skip Redis for now; alerts run on the database. Resume from step 2 (manual test).
- **2026-10-23, fixes from manual testing:** Record intake fills in the expiry from a "Collected on" date (today + shelf life by default) and refuses bags already expired; clearer sources (walk-in, registered member, transfer), with the walk-in name saved; audit entries made by BloodLink itself show "System" (new migration `2026_10_23_000001_add_by_system_to_audit_logs_table`, not run). Manual test so far: stock alerts open, show on the stock page and admin dashboard, close on restock, and the daily re-check catches old low stock.
- **2026-10-23, manual test passed (owner):** stock alerts (open, escalate, close, daily re-check), admin dashboard alerts, "System" audit label, intake form, donor privacy. Finding: 6 of 7 members have no city because they registered before city was required, so city-matched donor alerts miss them; the member dashboard now asks them to add one. Branch pushed for a pull request.
- **2026-10-23, Notifications page and test fix:** organization and admin accounts got a Notifications page with an unread sidebar badge; the upload security test failed because Windows Defender flagged its sample as Trojan:PHP/WebShell and blocked reading it, so the sample is now harmless PHP. Full suite green.
