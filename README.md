# BloodLink

A blood donation matching platform connecting donors with urgent blood requests, built as a capstone project aligned with **UN SDG 3: Good Health and Well-Being**.

## Tech Stack
- HTML, CSS, Bootstrap
- JavaScript
- PHP, Laravel
- MySQL

## Features (in progress)
- Donor registration & profiles (blood type, city, donor card verification)
- Post blood requests to a verified organization; donors browse open requests
- Organization verification workflow (admin-approved)
- Donor response system ("I can help"): the organization confirms donors and records their donations
- Donation drives with donation logging
- Blood stock tracked per unit (source, expiry, movements)
- Donation history and activity log for each user

## Local Setup

### Prerequisites
- PHP 8.3+
- Composer
- Node.js 18+ and npm
- MySQL (e.g. via XAMPP)
- Optional: Redis, for the stock-alert queue (see "Stock alerts and Redis" below). Everything works without it.

### Steps

1. **Clone the repo**

git clone https://github.com/mikkei-chester/bloodlink.git
cd bloodlink


2. **Install PHP dependencies**

composer install


3. **Install JS dependencies**

npm install


4. **Set up your environment file**
   - Copy `.env.example` to `.env`
   - Generate an app key:
 php artisan key:generate

5. **Set up the database**
   - Start MySQL (e.g. via XAMPP Control Panel)
   - Create a database named `bloodlink` (via phpMyAdmin or your preferred tool)
   - In `.env`, set:
 DB_CONNECTION=mysql
 DB_HOST=127.0.0.1
 DB_PORT=3306
 DB_DATABASE=bloodlink
 DB_USERNAME=root
 DB_PASSWORD=
     (adjust username/password to match your local MySQL setup)

6. **Run migrations**

php artisan migrate


7. **Build frontend assets**

npm run build

   (or `npm run dev` to keep it watching for changes while you work)

8. **Serve the app**

php artisan serve

   Visit `http://127.0.0.1:8000`

### Creating the first administrator

There is no default admin account, on purpose: a password that is the same on every install is not a secret. Create the first one from the terminal:

    php artisan bloodlink:create-admin

It asks for a name, email and password (8+ characters with upper and lower case and a number). To make an account that already exists an administrator instead (one without a donor card or organization):

    php artisan bloodlink:make-admin you@example.com

After that, sign in on the normal login page (there is no public Admin link; your account sends you to the admin side). Further admins can be promoted from the admin Users page.

### Demo data (optional)

For a demonstration, this adds a sample blood bank, donors, a requester, stock, drives and requests:

    php artisan db:seed --class=DemoSeeder

Every demo account ends in `@bloodlink.demo` and uses the password `password` (for example `bloodbank@bloodlink.demo` on the Organization tab, or `donor1@bloodlink.demo`). It does not create an admin; use `bloodlink:create-admin` for that. Do not use it on a real deployment.

### Expired blood units

Units past their expiry date are taken out of stock by:

    php artisan bloodlink:expire-units

It runs every hour with BloodLink's other scheduled jobs (each only does what is still due, so repeats are harmless). `composer dev` starts the scheduler for you; on a server, have the system run `php artisan schedule:run` every minute. You can also run the command by hand.

### Stock alerts and Redis

After any stock change, BloodLink checks that blood type in the background and opens an alert on the stock page (and, when a type runs out, on the admin dashboard) if it is low, critical or out of stock. Staff are emailed; donors are only told when staff press "Call donors". `php artisan bloodlink:check-stock` re-checks every type hourly, for types that drift low without a stock change.

The checks run on the queue, so keep a worker running (`composer dev` starts one). Without Redis they use the database queue. To put them on Redis:

1. Install a Redis server on Windows. Two options:
   - **Memurai Developer** (memurai.com): a Redis-compatible Windows service, closest to how XAMPP runs MySQL. Check its licence terms for development use before relying on it.
   - **WSL**: `wsl --install -d Ubuntu`, restart, then inside Ubuntu `sudo apt install redis-server` and `sudo service redis-server start`. WSL 2 forwards `127.0.0.1:6379` to Windows.
2. Check it answers: `memurai-cli ping` or, in WSL, `redis-cli ping` should print `PONG`.
3. In `.env`:

        REDIS_CLIENT=predis
        STOCK_ALERTS_QUEUE=failover
        STOCK_ALERTS_LOCK_STORES=redis,database

4. `php artisan config:clear`, then restart `composer dev`. It now also runs a Redis worker.

If Redis stops, new checks fall back to the database queue and lock after a short timeout (`REDIS_TIMEOUT`, 0.5 s). Only this pipeline uses Redis: sessions, rate limits and the cache stay on the database, so a Redis outage never slows down or breaks the rest of the site.

### Email (password reset and notifications)

Out of the box `MAIL_MAILER=log`: no email leaves your computer. Every email, including the password reset link, is written to `storage/logs/laravel.log` instead, so look there to open a reset link while developing.

To send real email, pick one and put its lines in your own `.env` (never commit them):

- **Mailtrap** (safe for testing: every email lands in a Mailtrap inbox, nobody else receives it). From your Mailtrap inbox's SMTP settings:
  ```
  MAIL_MAILER=smtp
  MAIL_HOST=sandbox.smtp.mailtrap.io
  MAIL_PORT=2525
  MAIL_USERNAME=your-mailtrap-username
  MAIL_PASSWORD=your-mailtrap-password
  MAIL_FROM_ADDRESS="noreply@bloodlink.test"
  MAIL_FROM_NAME="BloodLink"
  ```
- **Gmail** (real delivery, for a demo). Turn on 2-Step Verification on the Google account, create an App Password, then:
  ```
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_SCHEME=null
  MAIL_USERNAME=your.address@gmail.com
  MAIL_PASSWORD=the-16-letter-app-password
  MAIL_FROM_ADDRESS="your.address@gmail.com"
  MAIL_FROM_NAME="BloodLink"
  ```

Run `php artisan config:clear` after changing `.env`. The reset email is sent straight away; every other email goes through the queue, which `composer dev` runs. Links in emails use `APP_URL`, so set it to the address people will open (for a demo on other devices, your computer's network address, not `localhost`).

### Running the tests

Tests run against a separate MySQL database so they never touch your data.

1. Create an empty database named `bloodlink_test` (phpMyAdmin, or `CREATE DATABASE bloodlink_test;`).
2. Run:

    composer test

The tests rebuild `bloodlink_test` from the migrations on every run. They refuse to start if the configured database name does not end in `_test`.

## Project Structure Notes
- Uses Blade templates (not Vue/React) with Bootstrap for styling
- Brand colors are overridden via Sass variables in `resources/css/app.scss` before Bootstrap's import
- Core models: `User`, `DonorProfile`, `Organization`, `BloodRequest`, `BloodStock`, `BloodUnit`, `StockMovement`, `DonationDrive`, `DriveDonation`, `AuditLog`, `Donation`, `Response`

## Team
- [MIKE CHESTER DUMAIL]
- [JERIC SEMILLANO]