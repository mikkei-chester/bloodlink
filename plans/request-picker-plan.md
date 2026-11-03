# Plan: pick requests and facilities instead of typing numbers

Written 2026-10-28. **All three phases done 2026-11-03** (branch `feat/request-picker`, on top of `feat/stock-count-correction`). `/privacy` needed no change: the request search shows only requests the organization can already open, and facility names and cities are already public in the nearby-facilities lists. Phase 2 note: the facility name is required for a transfer in both directions (it was optional before), since a transfer nobody can trace is the problem being fixed. Covers `TODOaudit.md` lines 55 and 59 and `TODO.md` lines 76 and 82.

## What is wrong today

1. **Log dispatch on the stock page takes a typed request number** (`request_id`, `StockController::recordDispatch`). The only check is that the request belongs to the organization. It accepts:
   - a request that is already **fulfilled** or **expired**;
   - a request for a **different blood type** from the bags issued;
   - any number of bags, whatever the request asked for.

   It then marks the bags `dispatched_request_id` but **leaves the request open**. The request can still be dispatched again from its own page, so the same patient's request can take bags twice, and the requester is never told. It also skips the confirmed-priority rule the request page enforces.
2. **Transfer numbers are typed numbers too.** Record intake's "Transfer reference number" is `type="number"` and stored as `transfer #123`, with nothing saying which facility it was. Log dispatch with reason "Transfer" has no field for where the bags went at all.
3. **No search endpoint exists for requests or facilities.** Only donor search (`organization.donors.search`) has one.

## Decisions

| # | Question | Recommendation | Why |
|---|---|---|---|
| D1 | How does the stock page issue bags for a request? | **One path.** The picker in Log dispatch finds the request and opens its page, where the existing Dispatch button (priority check, whole request, requester told) does the work. Log dispatch itself keeps only orders with no BloodLink request, discards and transfers. | Two ways to issue a request's bags is the cause of problem 1. Copying the request logic into the stock page would keep two paths that can drift apart. |
| D2 | How are transfers recorded? | **Facility picker with a free-text fallback, no migration.** Staff pick a verified BloodLink facility, or type the name of one outside BloodLink. The movement's `reference` becomes "Transfer from Davao Regional Blood Center" or "Transfer to ...". | The reference stays readable in the movements list and CSV. A `transfer_organization_id` column would only pay off if transfers were ever reported per facility, and nothing asks for that. |
| D3 | What can the request search see? | **This organization's requests only**, matched by `#id`, hospital or blood type. It returns number, type, bags, hospital, status, whether priority is confirmed, and the need-by date. **No requester name.** | It is the same scope as the request list, and it keeps the picker safe to show at a counter. |

## Phases (one approval each)

### Phase 1: request search and the single dispatch path
1. Add `GET organization.requests.search` (`BloodRequestController::search`, `throttle:60,1`). Results are this organization's requests, open and awaiting stock first, then the latest fulfilled and expired ones labelled as closed. Ten results at most.
2. Log dispatch: replace the "Blood request ID" field with "Is this for a BloodLink request?" plus a picker. Choosing a request shows its summary and an "Open request to dispatch" link to `organization.requests.show`. The modal no longer posts `request_id`.
3. `recordDispatch` stops accepting `request_id`, so a crafted form gets a validation error instead of half a dispatch. Old movements that say `req:#N` stay as they are.
4. Tests: search scope (no other organization's requests, no requester name); `recordDispatch` refuses `request_id`; the request page dispatch is unchanged.

### Phase 2: facility picker for transfers
1. Add `GET organization.facilities.search` (verified organizations except your own, name and city only, `throttle:60,1`).
2. Record intake's Transfer source and Log dispatch's Transfer reason each get the picker and a "Not on BloodLink" text box. Validation becomes `transfer_from` or `transfer_to` (string, max 120) instead of the integer `reference_id`.
3. Movements read "Transfer from X" or "Transfer to X". The audit entry names the facility.
4. Tests: unverified and own organization are not offered; the free-text name is stored; the old numeric `reference_id` for transfers is gone.

### Phase 3: docs
- `CLAUDE.md`: the Record intake bullet and one line on the single dispatch path.
- `TODOaudit.md` lines 55 and 59, `TODO.md` lines 76 and 82: mark as done.
- `/privacy`: no change, since nothing new is collected or shown.

## Not in scope
- A drive picker on Record intake (`TODO.md` line 73). Drive donations are logged from the drive's page on purpose.
- Partial dispatch of a request (fewer bags than asked). The request page issues the whole request or holds it.
- Moving another organization's stock. Administrators and staff only suggest (`NearbyFacilities`).

## Checks before calling it done
`php artisan route:list --path=organization` (new names only, nothing renamed), `view:cache`, `npm run build`, `composer test`, then a browser pass of both pop-ups at phone width.
