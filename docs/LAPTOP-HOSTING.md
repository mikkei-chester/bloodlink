# Running BloodLink from your laptop (free, no card)

This puts the copy of BloodLink on your laptop on the internet, with HTTPS, through a free
Cloudflare "quick tunnel". You need no account, no card and no domain.

**What it is good for:** the panel defense, letting classmates or a partner blood bank try it.
**What it is not good for:** real donors. The site is up only while your laptop is on, awake,
online and running the script. The address changes every time you start it. When you can get a
server, use [DEPLOYMENT.md](DEPLOYMENT.md) instead; nothing here has to be undone.

## What happens when you run it

`composer public` starts four things together and stops them together:

| Part | What it does |
|---|---|
| Cloudflare tunnel | Gives you an `https://<random-words>.trycloudflare.com` address that reaches your laptop |
| Web server | PHP's built-in server, listening on your laptop only (`127.0.0.1`) |
| Queue worker | Sends emails and handles stock alerts |
| Scheduler | Runs the hourly jobs (expiring bags, closing old requests, reminders) |

For these four only (your `.env` is not changed), it turns off debug error pages, sets the site
address to the tunnel address, trusts the tunnel for visitors' IP addresses (so each visitor has
their own login rate limit), and marks the sign-in cookie as HTTPS-only. It also keeps the laptop
from sleeping while it runs.

## One-time setup

1. **Install cloudflared** (already done on this laptop on 2026-11-11):
   ```
   winget install --id Cloudflare.cloudflared
   ```
   Then close and reopen VS Code or the terminal so it can find `cloudflared`.
2. **Optional, real email.** Without this, emails (password resets, notifications) are written to
   `storage/logs/laravel.log` instead of being sent. To send them from your Gmail:
   1. Turn on 2-Step Verification in your Google account (myaccount.google.com > Security).
   2. Open myaccount.google.com/apppasswords, create one called "BloodLink", and copy the 16 letters.
   3. Copy `.env.public.example` to `.env.public` and put in your Gmail address and those letters.
      `.env.public` is ignored by git, so the password never reaches GitHub.

## Each time

1. Start **MySQL** in the XAMPP Control Panel. (Apache is not needed.)
2. Stop `composer dev` / `npm run dev` / `php artisan serve` if they are running.
3. In the terminal, in the project folder:
   ```
   composer public
   ```
   After the build it prints the address, for example:
   ```
     BloodLink is online at:
        https://quiet-river-1234.trycloudflare.com
   ```
4. Open that address on your phone (mobile data, not Wi-Fi) to check it really is reachable from outside.
5. Keep the window open. **Ctrl+C** stops everything and the address stops working.

`composer public -- -SkipBuild` starts faster when you have not changed any CSS or JavaScript
since the last build.

## Before you share the address

- **Who can sign in.** Visitors see your local database: the accounts, requests and documents in
  it. If you ran `DemoSeeder`, the demo accounts (`...@bloodlink.demo`, password `password`) work
  for anyone who knows them, which is handy for the panel and the reason not to share the address
  widely.
- **Admin.** Your admin account is reachable from the internet now. Make sure its password is strong.
- **Real data.** Do not let real donors register on a laptop-hosted copy: there are no backups
  and no Data Privacy Act paperwork yet (see the "Before real donors" section of
  [DEPLOYMENT.md](DEPLOYMENT.md)).

## If something goes wrong

| What you see | What to do |
|---|---|
| "cloudflared is not installed" | Install it (above) and open a new terminal |
| "Cannot reach the database" | Start MySQL in XAMPP |
| "Port 8000 is already in use" | Stop `composer dev` or `php artisan serve`, or run `composer public -- -Port 8010` |
| The page has no styling | Run without `-SkipBuild` so the CSS is rebuilt |
| Signing in just reloads the login page | Use the `https://...trycloudflare.com` address, not `localhost`: the cookie only works over HTTPS |
| Links in emails do not open | They point at the address from when they were sent; it changed when you restarted |
| The site is slow with several visitors | PHP's built-in server handles one request at a time on Windows; fine for a demo |
| It stops by itself | The message says which part stopped; look in `storage\logs\` (`tunnel.log`, `web.log`, `worker.log`, `scheduler.log`, `laravel.log`) |

Cloudflare's quick tunnels are meant for testing and come with no uptime promise. For a fixed
address (one that does not change), you need a free Cloudflare account plus a domain, or a server.
