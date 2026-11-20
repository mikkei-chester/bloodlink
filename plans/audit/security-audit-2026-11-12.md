# BloodLink security follow-up, 2026-11-12

A focused review of what changed since `security-audit-2026-10-14.md`: staff accounts, password reset, bag trace and donor look-back, drive check-in, `composer public` (laptop hosting through Cloudflare or Tailscale), the `deploy/` scripts, and dependencies. It was guided by Cloudflare's `security-audit` skill in its guidance mode (one reviewer, source reading only), not the skill's full multi-agent run, so it is not complete coverage.

Every change made is listed under "Changes and how to undo them", with the exact command to reverse it.

## Findings

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | High (laptop) | The development MySQL is reachable from the networks the laptop joins, and two accounts there have full rights over every database | Fixed: the two accounts are limited to their own databases (change C) |
| 2 | Medium | Seven published flaws in Symfony 8.1.8 packages used by Laravel | Fixed by updating |
| 3 | Low | Published flaws in front-end build tools (vite, shell-quote, source-map-js) | Fixed by updating |
| 4 | Informational | `composer public` uses PHP's built-in server, which answers one request at a time | Left; fine for a demo, the VPS setup does not have it |
| 5 | Checked 2026-11-20, fine | Whether Tailscale Funnel passes the visitor's real IP, which the rate limits rely on | See "Checked on 2026-11-20" |
| — | Withdrawn | Donor look-back shows any member's name by ID | Not a flaw: donor search already shows names to organization staff, and the zero-bag answer is useful |

### 1. MySQL open to the network

- MySQL listens on every interface (`::` port 3306), not only on this laptop.
- Windows Firewall has inbound "Allow" rules named "mysqld" (and "Apache HTTP Server") for `D:\xampp\...` on the **Public** profile.
- The laptop is on two Public networks: the home Wi-Fi and Radmin VPN.
- `team@%` and `team_user@%` (any host) had `ALL PRIVILEGES ON *.* WITH GRANT OPTION`. That covers the `bloodlink` database (donor details, password hashes, `users.role`) and the `FILE` right, which can read any file MySQL can open, for example BloodLink's `.env`.
- `root` and `pma` have no password but only work from this laptop (`localhost`, `127.0.0.1`, `::1`).

The tunnel does not expose MySQL; the risk is anyone on the same Wi-Fi or Radmin network who has or guesses one of those two passwords. Password strength was not tested.

### 2. Symfony packages

`composer audit` reported seven advisories in `symfony/routing`, `symfony/http-foundation`, `symfony/http-kernel` and `symfony/mime` 8.1.8, including CVE-2026-118516 (host placeholders in compiled routes; BloodLink has no domain routes, so not reachable) and CVE-2026-118514 (HEAD requests bypassing method-based access rules), plus a trusted-proxy flaw. All are fixed in 8.1.11.

### 3. npm build tools

`npm audit` reported 2 critical and 2 high in development packages. `npm audit --omit=dev` was already clean, so nothing reached visitors.

## Checked and found sound

- Every organization action that takes a record from the address (requests, bags, drives, drive donations, request responses, staff) checks it belongs to the signed-in organization.
- Removing staff deletes their sessions (sessions are in the database, so this works), replaces their remember token and blocks sign-in; managers cannot change their own access or another organization's staff.
- Password reset ends every session of the account, writes an audit entry and is limited to 6 a minute. Staff invitations use the same expiring reset link.
- Every new search and write route has a rate limit. Check-in codes are 10 random characters.
- `composer public` sets debug off, secure cookies and HTTPS links on its own processes only; the web server listens on 127.0.0.1; `.env`, `.env.public` and `.env.production` are ignored by git.
- `deploy/nginx/bloodlink.conf` sends HSTS and blocks dotfiles.

## Changes and how to undo them

### A. Composer packages (in git)

19 packages, all within 8.1 / 3.x / 1.43:

| Package | Before | After |
|---|---|---|
| symfony/routing | 8.1.8 | 8.1.11 |
| symfony/http-foundation | 8.1.8 | 8.1.11 |
| symfony/http-kernel | 8.1.8 | 8.1.11 |
| symfony/console, finder, translation | 8.1.8 / 8.1.8 / 8.1.5 | 8.1.11 |
| symfony/mime, mailer, process, string, var-dumper | 8.1.7 | 8.1.10 |
| symfony/error-handler | 8.1.8 | 8.1.10 |
| symfony/css-selector | 8.1.6 | 8.1.10 |
| symfony/clock, uid | 8.1.0 / 8.1.8 | 8.1.9 |
| symfony/deprecation-contracts, event-dispatcher-contracts, service-contracts, translation-contracts | 3.7.x | 3.8.1 |
| symfony/polyfill-mbstring, polyfill-intl-grapheme | 1.43.0 | 1.43.3 |

Commands run: `composer update symfony/routing --with-dependencies`, then `composer update "symfony/*" --with-dependencies`. Only `composer.lock` changed.

### B. npm packages (in git)

`npm audit fix` (without `--force`): vite 8.2.2 → 8.3.8, rolldown 1.2.5 → 1.2.19, shell-quote 1.9.0 → 1.12.0, source-map-js 1.2.1 → 1.2.2, plus their sub-packages. Only `package-lock.json` changed.

**Undo A and B together:** both lock files are in one commit on branch `chore/security-updates-2026-11-12`. Either do not merge that branch, or after merging run `git revert <that commit>`, then `composer install` and `npm install` to put the old versions back on disk.

**Verified after the change:** `composer audit` and `npm audit` report nothing; all 179 tests pass (1,481 assertions); `npm run build` succeeds.

### C. MySQL rights (not in git; done on this laptop's XAMPP)

Before (this morning), for both `team@%` and `team_user@%`: `GRANT ALL PRIVILEGES ON *.* ... WITH GRANT OPTION`, plus `team\_%`.* for `team` and `jeric\_%`.* for `team_user`.

Run, with the owner's approval:

```sql
REVOKE ALL PRIVILEGES, GRANT OPTION FROM `team`@`%`;        -- clears every level, global and per-database
REVOKE ALL PRIVILEGES, GRANT OPTION FROM `team_user`@`%`;
-- then, for both accounts, the databases that existed apart from BloodLink and the system ones:
GRANT ALL PRIVILEGES ON `banking_system`.* TO `team`@`%`;   -- and it211, jdbctesting, pdo_demo, personnel, school_db, test
GRANT ALL PRIVILEGES ON `team\_%`.* TO `team`@`%`;          -- restored as it was
GRANT ALL PRIVILEGES ON `jeric\_%`.* TO `team_user`@`%`;    -- restored as it was
FLUSH PRIVILEGES;
```

After (checked with `SHOW GRANTS`): each account has `USAGE ON *.*` (may connect, no global rights) and `ALL PRIVILEGES` on `banking_system`, `it211`, `jdbctesting`, `pdo_demo`, `personnel`, `school_db`, `test` and its original `team\_%` / `jeric\_%` pattern. They can no longer reach `bloodlink`, `bloodlink_test`, `mysql` or `phpmyadmin`, read files on the laptop (`FILE`), create other databases outside their patterns, or grant rights to anyone. Passwords were not touched. BloodLink itself connects as `root` from the laptop and is unaffected.

If a classmate's project stops working, it most likely uses a database created later or one not in the list above: grant that one database (`GRANT ALL PRIVILEGES ON \`name\`.* TO \`team\`@\`%\`;`) rather than restoring the global rights.

**Undo C (back to how it was this morning):**

```sql
GRANT ALL PRIVILEGES ON *.* TO `team`@`%` WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON *.* TO `team_user`@`%` WITH GRANT OPTION;
FLUSH PRIVILEGES;
```

The per-database grants can stay after that (they are covered by the global ones), or be removed with `REVOKE ALL PRIVILEGES ON \`banking_system\`.* FROM \`team\`@\`%\`;` and so on for each database and account.

Simpler alternative if nobody else connects to this MySQL: add `bind-address=127.0.0.1` under `[mysqld]` in `D:\xampp\mysql\bin\my.ini` and restart MySQL. Undo by deleting that line and restarting.

### D. Tools installed for Claude Code (outside the project)

| Installed | Where | Undo |
|---|---|---|
| Cloudflare `security-audit` skill (github.com/cloudflare/security-audit-skill, commit `c1c8a8c`) | `C:\Users\my pc\.claude\skills\security-audit` | Delete that folder |
| Anthropic `claude-security` plugin 0.12.0 (installed first, by mistake for the skill above) | user-level plugin | `claude plugin uninstall claude-security` |

The skill was read before installing: Markdown plus two Node validator scripts that only use `fs`, `path` and `util`.

## Still to check

- **The two team account passwords** were not tested for strength. If the global rights stay, change them to long random ones.
- The firewall rules "mysqld" and "Apache HTTP Server" on the Public profile were left as they are, because classmates may use them over Radmin VPN.

## Checked on 2026-11-20

- **Tailscale Funnel passes the visitor's real IP, and it cannot be faked.** With `composer public` running at `https://bloodlink.tail143257.ts.net`, the `sessions` table recorded:
  - a phone on mobile data (Wi-Fi off) as its public address `110.54.206.30`, not a Tailscale `100.x` address;
  - a request sent through the public ingress (`103.84.155.153`) with a forged `X-Forwarded-For: 1.2.3.4` as the sender's real public IP, not `1.2.3.4`.

  So each visitor gets their own rate limit, and `TRUSTED_PROXIES=*` is safe here because the web server listens only on 127.0.0.1. Nothing was changed.
  Note for repeating the test: from the laptop itself the address resolves to its own tailnet IP (`100.110.122.80`) and skips Funnel, so test from a phone off Wi-Fi, or with `curl --resolve` to the public IP that `nslookup <address> 8.8.8.8` returns.
