# Running BloodLink from your laptop (free, no card)

This puts the copy of BloodLink on your laptop on the internet, with HTTPS, through a free
tunnel. You need no card and no domain. There are two tunnels, and `composer public` picks one:

| Tunnel | Address | Needs |
|---|---|---|
| **Tailscale Funnel** (used when Tailscale is installed and signed in) | **Permanent**, e.g. `https://bloodlink.tail1234.ts.net` | A free Tailscale account (sign in with Google) |
| Cloudflare quick tunnel (used otherwise) | Random, changes every start, e.g. `https://quiet-river-1234.trycloudflare.com` | Nothing |

To force one: `composer public -- -Tunnel cloudflare` or `-Tunnel tailscale`.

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
2. **Optional, a permanent address (Tailscale Funnel).** Once:
   1. Install Tailscale: `winget install --id Tailscale.Tailscale` (or tailscale.com/download).
   2. Open Tailscale from the Start menu and sign in (a Google account works). The free personal
      plan is enough.
   3. Give the laptop a good name, because it becomes the address: open
      login.tailscale.com/admin/machines, click `...` next to this laptop, *Edit machine name*,
      and type `bloodlink`. Optional: on the *DNS* page you can rename the `tailXXXX` part.
   4. Switch Funnel on: in a terminal run `tailscale funnel 8000`. It prints a link; open it and
      allow HTTPS and Funnel. Then press Ctrl+C. (If you skip this, `composer public` stops and
      shows the same link.)

   From then on `composer public` uses this address every time. The first visit after a start can
   take a few seconds while Tailscale fetches the certificate.
3. **Optional, real email.** Without this, emails (password resets, notifications) are written to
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

## Start it when you sign in

So a restart or a power cut does not leave the site down, Windows can start `composer public`
for you. Run this once, in the folder the site should run from (for example `bloodlink-live`):

```
powershell -ExecutionPolicy Bypass -File deploy\laptop\autostart.ps1 -Install
```

From then on, a minute after you sign in to Windows, a minimized **BloodLink** window opens. It
waits for MySQL and Tailscale, then runs `composer public`, and starts it again after 30 seconds
if it stops by itself (up to 5 times in a row). MySQL and Tailscale are Windows services, so they
are already running by then.

- **Stop it:** open the BloodLink window from the taskbar and press **Ctrl+C**. Do not close the
  window with the X: that skips the clean-up and leaves port 8000 taken until you sign out.
- **Start it now** without signing out: `Start-ScheduledTask -TaskName 'BloodLink public site'`
- **Is it on?** `... autostart.ps1 -Status`. **Turn it off:** `... autostart.ps1 -Uninstall`
- **Log:** `storage\logs\autostart.log`.
- It needs you to sign in. Turn off sleep when the lid closes (Settings > System > Power) if the
  laptop stays shut; the script keeps Windows awake, but not with the lid closed by default.
- It runs the folder it was installed from. After `git pull` there, restart it so the new code
  and the rebuilt CSS are used.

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
| "Tailscale is installed but not signed in" | Open Tailscale from the Start menu and sign in, or use `-Tunnel cloudflare` |
| "Funnel is not switched on" | Open the link it shows, allow it, run again |
| "Cannot reach the database" | Start MySQL in XAMPP |
| "Port 8000 is already in use" | Stop `composer dev` or `php artisan serve`, or run `composer public -- -Port 8010` |
| The page has no styling | Run without `-SkipBuild` so the CSS is rebuilt |
| Signing in just reloads the login page | Use the `https://...trycloudflare.com` address, not `localhost`: the cookie only works over HTTPS |
| Links in emails do not open | With the Cloudflare tunnel they point at the address from when they were sent, which changed on restart. Tailscale's address does not change |
| The site is slow with several visitors | PHP's built-in server handles one request at a time on Windows; fine for a demo |
| Auto-start did nothing after signing in | `autostart.ps1 -Status`, then `storage\logs\autostart.log`. "Port 8000 is already in use" means another copy is running |
| It stops by itself | The message says which part stopped; look in `storage\logs\` (`tunnel.log`, `web.log`, `worker.log`, `scheduler.log`, `laravel.log`) |

Both tunnels are free services with no uptime promise. For your own name (`bloodlink.xyz`) you
need to buy a domain, and then either a Cloudflare named tunnel or a server ([DEPLOYMENT.md](DEPLOYMENT.md)).
