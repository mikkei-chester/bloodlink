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

## Project Structure Notes
- Uses Blade templates (not Vue/React) with Bootstrap for styling
- Brand colors are overridden via Sass variables in `resources/css/app.scss` before Bootstrap's import
- Core models: `User`, `DonorProfile`, `Organization`, `BloodRequest`, `BloodStock`, `BloodUnit`, `StockMovement`, `DonationDrive`, `DriveDonation`, `AuditLog`, `Donation`, `Response`

## Team
- [MIKE CHESTER DUMAIL]
- [JERIC SEMILLANO]