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

Register a normal account in the browser, then promote it from the terminal:

    php artisan bloodlink:make-admin you@example.com

After that, sign in on the Admin tab of the login page. Further admins can be promoted from the admin Users page.

### Demo data (optional)

For a demonstration, this adds a sample blood bank, donors, a requester, stock, drives and requests:

    php artisan db:seed --class=DemoSeeder

Every demo account ends in `@bloodlink.demo` and uses the password `password` (for example `bloodbank@bloodlink.demo` on the Organization tab, or `donor1@bloodlink.demo`). It does not create an admin; use `bloodlink:make-admin` for that. Do not use it on a real deployment.

### Expired blood units

Units past their expiry date are taken out of stock by:

    php artisan bloodlink:expire-units

It is scheduled to run daily. For the schedule to fire on its own, keep `php artisan schedule:work` running (or have the system run `php artisan schedule:run` every minute); otherwise run the command by hand.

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