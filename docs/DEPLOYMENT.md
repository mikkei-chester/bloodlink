# Deploying BloodLink to a VPS

This guide puts BloodLink on one Ubuntu 24.04 server with HTTPS, a queue worker, the scheduler and nightly backups. It assumes you have never done this before. Follow the steps in order.

What you end up with:

- nginx serving the site over HTTPS (Let's Encrypt), PHP 8.3-FPM, MySQL 8 with its own user.
- Supervisor keeping `php artisan queue:work` running (emails and stock alerts).
- cron running `php artisan schedule:run` every minute (the hourly jobs) and a backup every night.
- A firewall, fail2ban, automatic security updates, swap, SSH key login, and a `deploy` user that is not root.

The files used here are all in `deploy/`:

| File | What it is |
|---|---|
| `deploy/provision.sh` | One-time server setup, run as root. Safe to run again. |
| `deploy/deploy.sh` | Releases new code. Run as the `deploy` user every time you update. |
| `deploy/backup.sh` | Nightly database + uploads backup (installed as `/usr/local/sbin/bloodlink-backup`). |
| `deploy/nginx/bloodlink.conf` | The nginx site. |
| `deploy/supervisor/bloodlink-worker.conf` | The queue worker. |
| `deploy/cron/bloodlink` | The scheduler and backup timings. |
| `.env.production.example` | Production settings; becomes `.env` on the server. |

In the commands below, `203.0.113.10` stands for your server's IP address. Replace it every time.

---

## 0. Before you start

1. **Commit and push the deployment files.** The server clones your repository, so `deploy/` and `.env.production.example` must be on the `main` branch on GitHub:

   ```
   git add deploy .env.production.example docs/DEPLOYMENT.md
   git commit -m "Add deployment scripts"
   git push origin main
   ```

2. **Make sure `main` builds and the tests pass** on your computer (`composer test`, `npm run build`). The server runs whatever is on `main`.

---

## 1. Create the server

**DigitalOcean** (the GitHub Student Developer Pack gives you free credit: sign up at education.github.com/pack, then claim the DigitalOcean offer):

1. Create > Droplets.
2. Region: **Singapore** (closest to the Philippines).
3. Image: **Ubuntu 24.04 (LTS) x64**.
4. Size: Basic, Regular, **1 GB RAM / 1 CPU** is enough for a demo; **2 GB** is more comfortable. The setup adds 2 GB of swap either way.
5. Authentication: **SSH Key** (see step 2; add the key here). Do not choose password.
6. Create. Copy the IP address it shows.

**Hetzner** works the same way (Cloud > Add Server > Ubuntu 24.04 > CX22, location Singapore if offered, add your SSH key).

## 2. Make an SSH key (on your Windows computer)

In PowerShell:

```
ssh-keygen -t ed25519 -C "you@example.com"
```

Press Enter for the default location, and set a passphrase. Then print the public key and paste it into the droplet form:

```
Get-Content $HOME\.ssh\id_ed25519.pub
```

Check you can log in:

```
ssh root@203.0.113.10
```

(Type `yes` the first time.) If you forgot to add the key when creating the droplet, add it from the provider's control panel, or recreate the droplet; it takes a minute.

## 3. Pick the address

Let's Encrypt needs a hostname, not a bare IP. Pick one:

- **No domain, no sign-up: sslip.io.** Write your IP with dashes and add `.sslip.io`: `203.0.113.10` becomes `203-0-113-10.sslip.io`. It already points at your server. Nothing to set up.
- **DuckDNS** (free, a nicer name): sign in at duckdns.org, create `yourname.duckdns.org`, put your server IP in "current ip", click update.
- **Your own domain:** at your DNS provider add an `A` record for `@` (or `bloodlink`) pointing to the IP. Wait until `nslookup yourdomain` shows the IP.

Use that hostname as `DOMAIN` below. (Email cannot be sent *from* sslip.io or DuckDNS addresses; see step 6.)

## 4. Run the setup script

Log in as root and get the code:

```
ssh root@203.0.113.10
apt-get update && apt-get install -y git
git clone https://github.com/mikkei-chester/bloodlink.git /root/bloodlink-setup
```

Run the setup, giving it your hostname and an email for Let's Encrypt:

```
DOMAIN=203-0-113-10.sslip.io CERTBOT_EMAIL=you@example.com bash /root/bloodlink-setup/deploy/provision.sh
```

It takes 5-10 minutes. Other settings (`APP_DIR`, `DEPLOY_USER`, `REPO_URL`, `DB_PASSWORD`, `SWAP_SIZE`) are at the top of the script and can be passed the same way.

At the end it prints:

- **The MySQL password** it generated. It is shown once; it is also already in the app's `.env` and in `/root/.bloodlink-db-password` (readable by root only). Store it in your password manager.
- **A deploy key.** Only needed if your GitHub repository is **private**: add it on GitHub under the repository's Settings > Deploy keys (read-only), then run the script again with `REPO_URL=git@github.com:mikkei-chester/bloodlink.git` added in front.

If certbot failed (usually the hostname does not point at the server yet), fix the DNS and run it alone later:

```
certbot --nginx --redirect -m you@example.com -d 203-0-113-10.sslip.io
```

From now on, **log in as `deploy`**, not root:

```
ssh deploy@203.0.113.10
```

The script turns off password login and root password login. Your key still works for both `deploy` and `root`. Use `deploy` for deploys and artisan commands; the `deploy` user has no password and may only use sudo to restart the queue worker and reload PHP, so for system tasks (backups by hand, apt, logs under /var/log) log in as `root`. Keep your private key safe; without it you cannot get in (the provider's web console is the fallback).

## 5. Check the settings in `.env`

The script created `/var/www/bloodlink/.env` from `.env.production.example` with `APP_URL` and the database filled in. Open it:

```
nano /var/www/bloodlink/.env
```

Check:

- `APP_ENV=production`, `APP_DEBUG=false`. **Never** set `APP_DEBUG=true` on this server: error pages would show the database password and the app key.
- `APP_URL=https://your-hostname` (with `https`, no trailing slash). Links in emails use it.
- `SESSION_SECURE_COOKIE=true`. Because of this you can only sign in over HTTPS. If sign-in "does nothing" or you get "Page expired", HTTPS is not working yet.
- Leave `APP_KEY` empty; the first deploy fills it.
- Leave `STOCK_ALERTS_QUEUE` empty (no Redis on this server).
- Leave `APP_DISPLAY_TIMEZONE=Asia/Manila`. The app stores every date in UTC and shows them in Manila time; the server clock stays on UTC. Do not change `timezone` in `config/app.php`.

Save with Ctrl+O, Enter, Ctrl+X.

## 6. Set up email

Password resets, organization approvals, stock alerts and donor messages are all sent by email, so set this up before real use. Any SMTP provider works. Free tiers that suit a capstone:

- **Brevo**: about 300 emails a day free. SMTP host `smtp-relay.brevo.com`, port 587, login and SMTP key from Brevo's "SMTP & API" page.
- **Resend**: SMTP host `smtp.resend.com`, port 587, username `resend`, password your API key.
- **Mailgun**: has a limited free tier; check its current terms.
- **Gmail** with an App Password, for a small demo only (README, "Email").

Put the values in the `MAIL_*` lines of `.env`.

Deliverability: providers make you verify the address you send from. Use a domain you own and add the **SPF** and **DKIM** DNS records the provider shows you (plus a DMARC record), or your mail lands in spam or is refused. sslip.io and DuckDNS names cannot hold those records, so either send from a domain you own, or use the provider's test/sandbox sending while you have no domain.

After any `.env` change: `cd /var/www/bloodlink && php artisan config:cache` (a deploy does this too).

## 7. First deploy

As `deploy`:

```
bash /var/www/bloodlink/deploy/deploy.sh
```

On the first run it installs the PHP packages, generates `APP_KEY`, builds the CSS and JavaScript, creates all the tables (`php artisan migrate --force`), caches the configuration and starts the queue worker. The build can take a few minutes on a 1 GB server.

Open `https://your-hostname` in a browser. You should see the BloodLink home page with a padlock.

## 8. Create the administrator

There is no admin account until you make one. BloodLink ships without a default admin on purpose: a password that is the same on every install is not a secret.

1. On the server:

   ```
   cd /var/www/bloodlink
   php artisan bloodlink:create-admin
   ```

   It asks for your name, email and a new password (8+ characters with upper and lower case and a number). The password is not shown or saved in the shell history.

2. Sign in on the normal login page. There is no public admin link; your account sends you to the admin side.

If you already registered a member account (without a donor card or organization), `php artisan bloodlink:make-admin you@example.com` makes that one an administrator instead. If you move an existing installation by restoring its database, its admin accounts come with it.

Organizations then register themselves and you approve them from the admin dashboard.

**Do not run the demo seeders** (`DemoSeeder`, `DemandHistoryDemoSeeder`) on this server unless the server is only ever a demo. They create accounts with the password `password` and fake requests and stock mixed in with real data, and there is no undo.

## 9. Check that everything runs

1. **Admin dashboard > System health card.** It shows four checks:
   - *Hourly jobs*: says "Have not run yet" until the first hourly run (at minute 5 past the hour, Manila time). After that it shows when they last ran. A red banner at the top of the dashboard means no run for 2 hours: cron is not working.
   - *Emails and stock alerts*: "Nothing waiting" is good. Red means jobs have waited over 10 minutes: the worker is not running.
   - *Failed background work*: usually an email the mail server refused. See `php artisan queue:failed`.
   - *Email delivery*: should say "Sent through smtp".
2. Health endpoint: `curl -I https://your-hostname/up` should answer `200`.
3. The worker: `sudo supervisorctl status 'bloodlink-worker:*'` should show `bloodlink-worker:bloodlink-worker_00 RUNNING`.
4. The schedule: `cd /var/www/bloodlink && php artisan schedule:list` lists the six `bloodlink:*` jobs.
5. Email: use "Forgot password" with your own address and check it arrives.
6. Security headers: `curl -sI https://your-hostname | grep -iE 'strict-transport|x-frame|x-content|referrer'` shows all four.

## 10. Updating the site

On your computer, commit and push to `main`. Then:

```
ssh deploy@203.0.113.10
bash /var/www/bloodlink/deploy/deploy.sh
```

The script puts the site in maintenance mode, pulls, installs, builds, runs new migrations, rebuilds the caches, restarts the worker and brings the site back. If anything fails it brings the site back up and stops with an error; read the output. Uploaded files (`storage/app/private`) are not in git and are never touched by a deploy.

`git pull --ff-only` refuses to run if someone edited files directly on the server. Do not edit code on the server; change it on your computer and deploy.

When PHP-FPM is down or too slow, nginx serves `public/unavailable.html` (`error_page 502 503 504` in the nginx site) so a visitor sees a BloodLink page, not nginx's grey one. `provision.sh` does not overwrite a site file that certbot has already edited, so on a server set up before this was added, put the `error_page` line and the `location = /unavailable.html` block from `deploy/nginx/bloodlink.conf` into `/etc/nginx/sites-available/bloodlink` by hand, then `nginx -t && systemctl reload nginx`. To try it, `systemctl stop php8.3-fpm`, open the site, and start it again.

If you changed `deploy/backup.sh`, `deploy/cron/bloodlink`, the nginx or the Supervisor file, the deploy does not install those; run the setup again as root (`bash /var/www/bloodlink/deploy/provision.sh` with the same `DOMAIN=...`). It keeps your `.env`, database and certificate.

**Building the assets on your computer instead** (if the server is too slow or runs out of memory during `npm run build`):

```
npm ci
npm run build
scp -r public/build deploy@203.0.113.10:/var/www/bloodlink/public/
```

then on the server `SKIP_BUILD=1 bash /var/www/bloodlink/deploy/deploy.sh`.

## 11. Backups

Every night at 02:30 Manila time `/usr/local/sbin/bloodlink-backup` writes three files to `/var/backups/bloodlink/` and deletes ones older than 14 days:

- `bloodlink-db-<time>.sql.gz`: the whole database (`mysqldump --single-transaction`, so the site keeps running).
- `bloodlink-files-<time>.tar.gz`: `storage/app/private` (ID cards, donor cards, licences, request documents, profile pictures).
- `bloodlink-env-<time>`: a copy of `.env` (holds `APP_KEY` and the passwords).

The database and the files go together: rows point at files, and files mean nothing without the rows. Always restore both from the same time.

As root (`ssh root@203.0.113.10`), run one now and look:

```
/usr/local/sbin/bloodlink-backup
ls -lh /var/backups/bloodlink
tail /var/log/bloodlink-backup.log
```

**Keep a copy off the server.** A backup on the same disk is gone if the server is. The end of `deploy/backup.sh` has commented lines for `rclone` (Backblaze B2, Google Drive, Cloudflare R2) or `scp` to another machine. At the very least, download one now and then:

```
scp root@203.0.113.10:/var/backups/bloodlink/bloodlink-db-*.sql.gz .
```

These files contain personal data. Store them as carefully as the server.

### Test a restore (do this once, now)

A backup you have never restored is a guess. This restores into a separate, throwaway database, so the live site is not touched:

```
# As root: ssh root@203.0.113.10
cd /var/backups/bloodlink
LATEST=$(ls -t bloodlink-db-*.sql.gz | head -1); echo "$LATEST"
mysql -e "CREATE DATABASE bloodlink_restore_check"
gunzip -c "$LATEST" | mysql bloodlink_restore_check
mysql -e "SELECT COUNT(*) AS users FROM bloodlink_restore_check.users; SELECT COUNT(*) AS units FROM bloodlink_restore_check.blood_units;"
mysql -e "SELECT COUNT(*) AS users FROM bloodlink.users; SELECT COUNT(*) AS units FROM bloodlink.blood_units;"
mysql -e "DROP DATABASE bloodlink_restore_check"
tar -tzf "$(ls -t bloodlink-files-*.tar.gz | head -1)" | head
exit
```

The counts should match (or be close, if people used the site since the backup), and the tar listing should show `private/...` files.

### Restore from a backup (for real)

Only when the live data is lost or broken. This **replaces** the current database and uploads with the backup's.

```
# As root: ssh root@203.0.113.10
APP=/var/www/bloodlink
cd /var/backups/bloodlink
ls -lt | head          # pick the time to restore, e.g. 20261110-183000
T=20261110-183000

cd $APP && sudo -u deploy php artisan down && cd /var/backups/bloodlink

# 1. Database (the dump drops and recreates every table)
gunzip -c bloodlink-db-$T.sql.gz | mysql bloodlink

# 2. Uploads: keep the current folder aside, then unpack
mv $APP/storage/app/private $APP/storage/app/private.before-restore-$(date +%s)
tar -xzf bloodlink-files-$T.tar.gz -C $APP/storage/app
chown -R www-data:www-data $APP/storage/app/private
setfacl -R -m u:www-data:rwX,u:deploy:rwX $APP/storage/app/private
setfacl -dR -m u:www-data:rwX,u:deploy:rwX $APP/storage/app/private
chmod -R o-rwx $APP/storage/app/private

# 3. Only on a NEW server, or if .env was lost: put the old .env back (same APP_KEY)
# cp bloodlink-env-$T $APP/.env && chown deploy:www-data $APP/.env && chmod 640 $APP/.env

cd $APP
sudo -u deploy php artisan migrate --force     # if the code is newer than the backup
sudo -u deploy php artisan config:cache
sudo -u deploy php artisan queue:restart
sudo -u deploy php artisan up
php artisan bloodlink:reconcile-stock          # report only: checks stock counters match the bags
exit
```

Once the site looks right, delete the `private.before-restore-*` folder.

**Moving to a new server:** run `provision.sh` on the new one, copy the three backup files over, restore as above including step 3 (the old `.env`, then fix `APP_URL` and `DB_PASSWORD` in it to the new server's values), then run `deploy.sh`.

## 12. Logs

| What | Where |
|---|---|
| App errors | `/var/www/bloodlink/storage/logs/laravel-YYYY-MM-DD.log` (one per day, 14 kept) |
| Queue worker | `/var/www/bloodlink/storage/logs/worker.log` |
| Failed jobs | `cd /var/www/bloodlink && php artisan queue:failed` (retry: `php artisan queue:retry all`) |
| Web server | `/var/log/nginx/error.log`, `/var/log/nginx/access.log` (as root) |
| PHP-FPM | `journalctl -u php8.3-fpm --since today` (as root) |
| Backups | `/var/log/bloodlink-backup.log` |
| Blocked SSH attempts | `fail2ban-client status sshd` (as root) |

Follow the app log live: `tail -f /var/www/bloodlink/storage/logs/laravel-$(date -u +%F).log`. (`php artisan pail` is a development tool and is not installed on the server.)

## 13. When something goes wrong

- **"500 Server Error"**: read the latest `laravel-*.log`. Never turn on `APP_DEBUG` to see the error.
- **"419 Page Expired" or sign-in does nothing**: you are on `http://`, or `APP_URL` does not match the address in the browser. HTTPS must work because of `SESSION_SECURE_COOKIE=true`.
- **"413 Request Entity Too Large"** on upload: the file is over 8 MB. The app accepts up to 5 MB anyway.
- **Changed `.env` but nothing changed**: run `php artisan config:cache`.
- **"Permission denied" on `storage/`**: run the setup script again as root; it resets ownership and permissions.
- **The site is stuck on "Be right back"** (maintenance mode after a failed deploy): `cd /var/www/bloodlink && php artisan up`.
- **Out of memory during a deploy**: check `free -h` shows swap; or build the assets on your computer (step 10).

## 14. Before real donors

A demo on this setup is fine. Before real people put their ID cards and blood types on it, go through the pre-deployment checklist in [`plans/audit/security-audit-2026-10-14.md`](../plans/audit/security-audit-2026-10-14.md) ("Before deploying" and "If the server is breached"). In short:

- `APP_DEBUG=false`, HTTPS only, a database user with a strong password (all done by this guide; check them anyway).
- Change the password of every account created during development or testing, the administrator first. Do not copy your development database to the server.
- No demo seeders. If you ran one for a demo, start from a fresh database before going live.
- Email works, and sends from a domain with SPF and DKIM.
- Backups run nightly, a copy leaves the server, and you have done the restore test above.
- Update `/terms` and `/privacy` to name who runs the service and how to contact them.
- Under the Philippine Data Privacy Act, a breach of sensitive personal information must be reported to the National Privacy Commission within 72 hours. Know who would do that.
- Keep the server patched: security updates install themselves; also log in as root now and then, run `apt update && apt upgrade`, and `reboot` when `/var/run/reboot-required` exists.

## Quick reference

```
# Root, once:
DOMAIN=203-0-113-10.sslip.io CERTBOT_EMAIL=you@example.com bash /root/bloodlink-setup/deploy/provision.sh

# Deploy user, first time:
nano /var/www/bloodlink/.env                     # MAIL_* settings
bash /var/www/bloodlink/deploy/deploy.sh
cd /var/www/bloodlink && php artisan bloodlink:create-admin   # first administrator

# Every update:
bash /var/www/bloodlink/deploy/deploy.sh

# Checks:
sudo supervisorctl status 'bloodlink-worker:*'
php artisan schedule:list
php artisan queue:failed
/usr/local/sbin/bloodlink-backup              # as root
```
