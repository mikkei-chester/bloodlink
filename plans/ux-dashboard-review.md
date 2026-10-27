# UX review: dashboards and shared layout (2026-10-25)

A code review of the three dashboards (`member/dashboard`, `organization/dashboard`, `admin/dashboard`), the three signed-in layouts (`components/layouts/member|organization|admin`) and the shared style partial (`organization/partials/ui`). It was done from the code, not from the rendered pages. Check each visual item in the browser before and after changing it.

Rules carried over from earlier decisions:
- Keep the assigned reference designs: member = Gentelella, organization = Apex, admin = Admindek layout with brand colours.
- Never invent deltas, sparklines or trends. Show a comparison only when the data exists.
- Request statuses keep their four colours: `#B87A00`, `#2C6BA6`, `#2F7B4C`, `#8A5FA8`.
- The forecast, outlook and alerts stay advisory. They never reorder requests.

Severity: **Critical** blocks a task · **High** frequent friction · **Medium** noticeable · **Low** polish. Effort: S (under an hour), M (a few hours), L (a day or more).

## 1. Shared across every signed-in page

| # | Issue | Principle | Sev | Effort | Fix |
|---|---|---|---|---|---|
| X1 | Below 768px all three layouts hide the sidebar (`.sidebar { display: none }`) and show nothing in its place. On a phone, no menu, no Log out, no Account Settings. | Nielsen 3 (control and freedom), Jakob's Law | Critical | M | Top bar on small screens: menu button, brand, bell. The menu opens the same sidebar as a Bootstrap offcanvas. |
| X2 | The sidebar account menu (`#sidebarFooter`) is a `div` with a click handler. It can't be reached by keyboard and has no `aria-expanded`, so keyboard users can't get to Profile or Account Settings. | WCAG Operable | High | S | Make the trigger a `<button aria-expanded aria-controls>`. Keep the existing Escape handler. |
| X3 | Notifications behave differently in each portal. Members get a bell only on the dashboard. Organizations and admins get a sidebar page with an unread badge. Member bell items all go to Activity Log, not to the request they concern. | Consistency (Nielsen 4), Visibility of status | High | M | One bell in the layout for every portal (shares the X1 top bar). Each item links to what it's about (a request event → My Requests). Members need a composer for the count, like `OrgSidebarComposer`. |
| X4 | KPI tiles look identical, but some are links and some aren't: member "Donor level" and "You can donate", org "Collected this week", admin "Open requests" and "Units in stock". | Similarity, Signifiers | Medium | S | Link every tile to its list, or mark linked tiles with a small arrow. |
| X5 | Dashboard CSS types greys and tints directly (`#F5F2EF`, `#F7F4F1`, `#F4EFEB`, `#F1EDE9`), and the member city banner and activity icons use inline hex. High contrast never reaches them: dividers, bar tracks and hovers stay faint. | WCAG Perceivable; CLAUDE.md token rule | Medium | M | Add `--bl-divider`, `--bl-surface-2` and `--bl-track` to `app.scss`, with high-contrast values, and replace the literals. The city banner becomes `.ob-alert-warning`. |
| X6 | The same components exist twice: org `od-bar-*`/`od-stack`/`od-legend`/`od-item` and admin `da-*` (already drifting: 10px vs 9px bars). The status colour list is typed in 4 views (both dashboards, `demand-forecast`, `member/requests/mine`). | Consistency | Medium | M | Move the bars, stack and legend into `ob-*` and add one `partials.request-status-bar`. Keep the palette in one PHP place (a Support class or config). |
| X7 | Empty states differ. Member pages show an icon, title and hint (`mb-empty`). Org and admin show one muted line, mostly without a next step. | Paradox of the active user | Low | S | One empty-state partial with an optional action button, used on all three dashboards. |
| X8 | Relative times ("1 week ago", "3d") with no exact date anywhere. | Recognition over recall | Low | S | Put the exact `toDisplay()` date in `title` on every relative time. |
| X9 | Each layout ships unused legacy CSS (`.page-header`, `.stat-card`, `.list-item`, `.badge-*`, `.section-title`). No signed-in page uses it. | Minimalist design | Low | S | Delete it from the three layouts. |

## 2. Member dashboard (`member/dashboard`)

| # | Issue | Principle | Sev | Effort | Fix |
|---|---|---|---|---|---|
| M1 | When drives exist, the page asks the browser for location on load. A permission prompt appears before the member has done anything, on every visit until answered. | User control, Flow | High | S | A "Show me on the map" button that asks on click. Coordinates still stay in the browser, so `/privacy` is unchanged. |
| M2 | Drive list rows are `div onclick` (inline handler): not focusable, not keyboard-operable, and against the "scripts in `@push`" rule. | WCAG Operable | Medium | S | Make the row a `<button>` that focuses the map, keep "Details and sign-up" as its own link, and move the handler into the pushed script. |
| M3 | A member without a donor card sees two tiles about donating that say nothing for them ("Donations 0", "Donor level: New Donor, 0 of 6") next to "Become a donor". | Hick's Law, Cognitive load | Medium | S | Without a card: three tiles (Donations folded into the Become a donor tile). Donor level appears once there is a card. |
| M4 | A requester's main question ("where is my request?") is answered only on My Requests. The tile shows counts. | Visibility of status, Zeigarnik | Medium | M | When a request is open, a slim strip above the tiles: type, blood bank, current step from `RequestProgress`, since when, link. |
| M5 | The header's "Find a drive" repeats the sidebar item and the panel's "See all drives". | Hick's Law | Low | S | Keep "Request blood" as the one header action. |

## 3. Organization dashboard (`organization/dashboard`)

| # | Issue | Principle | Sev | Effort | Fix |
|---|---|---|---|---|---|
| O1 | The dashboard doesn't say what needs doing now. "Latest blood requests" shows the 4 newest of any status, fulfilled and expired included. Open stock alerts and bags expiring soon exist (stock page) but aren't here. | Pareto, Serial position | High | L | A "Needs your attention" panel first: requests awaiting priority (oldest first, suggested priority, Review button), open stock alerts (with Call donors), bags expiring within `blood.expiring_soon_days`. Hidden when empty. |
| O2 | **Data mismatch:** the "Upcoming drives" KPI counts cancelled drives (`DashboardController` has no status filter on that count). The list below excludes them, so the two can disagree. | Consistency | High | S | Use the same `whereIn('status', ['upcoming','ongoing'])` as the list. Add a test. |
| O3 | The "Awaiting priority" tile opens the unfiltered request list, though the list already supports `?status=open&urgency=unset`. | Least effort | Medium | S | Link with that filter. |
| O4 | "Collected this week" counts drive donations only. Walk-in intake and request donations (`INTAKE` movements) are left out, so a busy blood bank can show 0. | Match the real world | Medium | S | Sum `INTAKE` movements over 7 days, or rename the tile to say it's drives only. |
| O5 | The full demand-forecast panel sits mid-page and pushes drives and movements below the fold. It's advisory and read occasionally. | Progressive disclosure | Medium | M | Dashboard shows a one-line summary (next month expected vs on hand, per type at risk) with "Open forecast". The full panel moves to Reports. The admin dashboard uses the same partial: decide both together. |
| O6 | Movement rows show the enum ("Intake", "Dispatch", "Adjust") with no source or request, and the +/− numbers aren't distinguished. | Match the real world | Low | S | "Received", "Issued to request", "Discarded", "Corrected", plus the reference, and the sign as text with colour. |
| O7 | The "Units in stock" caption says "of 8" as typed text. In the requests table only the name is clickable. | Fitts's Law | Low | S | Use `count($bloodTypes)`. Make the whole row a link. |

## 4. Admin dashboard (`admin/dashboard`)

| # | Issue | Principle | Sev | Effort | Fix |
|---|---|---|---|---|---|
| A1 | The review queue, the admin's main job (the subheading says so), is the last panel, below every chart. | Serial position, Pareto | High | S | Move "Waiting for review" right under the tiles. When empty, show one line. |
| A2 | Queue items aren't links. The admin opens the list page and finds the item again. | Least effort | Medium | S | Each item links to its row on the filtered list (`?status=pending`, anchor on the id) or its document. |
| A3 | The "Waiting for review" tile goes to whichever list is longer, so the same tile leads to different pages on different days. | Predictability | Medium | S | Link to the queue panel on the page (`#reviewQueue`). |
| A4 | Three header buttons. "Export requests", a rare task, gets the same weight, and the primary is "Donor cards" even when organizations are waiting. | Hick's Law, Von Restorff | Medium | S | One primary: "Review queue (N)". Move the export to the requests export area or a secondary menu. |
| A5 | Each stock alert lists its nearby facilities as one semicolon-separated sentence, with phone numbers as plain text. | Chunking, Fitts's Law | Medium | S | One facility per line, `tel:` links, distance and drive time as small chips. |
| A6 | Requests by status is a donut here and a stacked bar on the org dashboard. Same data, two forms. | Consistency | Low | S | Use the stacked bar on both (no Chart.js needed). Do it with X6. |
| A7 | The trend chart has no empty state. With no data it draws two flat lines at 0. | Visibility of status | Low | S | Show the empty-state partial when every month is 0. |

## 5. What else these changes touch

- **`organization/partials/ui.blade.php` (`.ob-*`)** is included by every organization page, and through `member.partials.ui` and `admin.partials.ui` by every member and admin page. `.ob-kpi` alone is used on 9 pages (stock, drive page, reports, admin organizations, donation history, profile and the three dashboards). X4, X5, X6 and X7 change all of them. Check those pages too.
- **The three layouts** carry X1, X2, X3 and X9, so every signed-in page changes. The sidebar badge counts come from `OrgSidebarComposer` and `AdminSidebarComposer`. A member bell needs a matching composer.
- **`organization/partials/demand-forecast`** is on both org and admin dashboards (O5). `test_forecasts_outlooks_and_stock_alerts_never_change_the_order_of_requests` must stay green. `ROADMAP.md` tracks this area.
- **Status colours** (X6, A6) also appear in `member/requests/mine` and the forecast chart. Keep the four values and their order.
- **Tests:** `BloodLinkWorkflowTest` reads dashboard view data (`assertViewHas('stats', ...)`). Renaming stats keys (O2, O4) means updating it. O1 needs new tests for what the attention panel lists.
- **Docs:** CLAUDE.md (portal table, member pages, notifications) after X1 and X3. `/privacy` only if M1 changes when location is read; the proposed fix doesn't.

## 6. Order of work

1. **Quick wins** (small, one or two files each): O2, O3, O7, A1, A3, A2, X8, X2, M2.
2. **Shared foundation:** X1 + X3 together (top bar with menu and bell), then X5, X6 + A6, X4, X7, X9.
3. **Dashboard content:** O1, M1, M3, M4, O4, A4, A5, O5.
4. **Polish:** O6, M5, A7.

Each step: change, run `composer test` and `npm run build`, check the page at phone width and desktop, commit.

## Progress

- [x] Phase 1 (2026-10-27, branch `feat/dashboard-ux-phase1`): O2, O3, O7, A1, A2, A3, X8 (dashboards only), X2, M2. Tests added for O2 and the dashboard shortcuts.
- [x] Phase 2 (2026-10-27, branch `feat/dashboard-ux-phase2`): X1 + X3, X5, X6 + A6, X4, X7, X9. X4 adds an arrow to tiles that open something instead of linking every tile, since some (admin open requests, units in stock) have no page to open.
- [x] Phase 3 (2026-10-27, branch `feat/dashboard-ux-phase3`): O1 (attention panel, plus held requests that now have enough stock), M1, M3, M4, O4, A4, A5, O5. O5 moved the forecast panel to the end of both dashboards instead of to Reports, which is only about drives; nothing is hidden or removed.
- [x] Phase 4 (2026-10-28, branch `feat/dashboard-ux-phase4`): O6 (also on the movement history page and its filter, through `StockMovement::LABELS`), M5, A7. The review is complete.
