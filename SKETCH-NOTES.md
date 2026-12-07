# Arusuvai Star Restaurant LLC

Laravel 10 site with a MySQL database (`arusuvai_db`). Login and register use email + password.
Plans & prices live in the `plans` table (Admin → Plans & Prices). Menu, contacts and the sample
subscription shown on the customer pages still come from `config/arusuvai.php`.

## Setup
    # 1. create an empty database arusuvai_db in phpMyAdmin
    # 2. set ADMIN_EMAIL / ADMIN_PASSWORD in .env
    php artisan migrate --seed   # creates tables, the 3 meal plans and the admin login
    php artisan serve            # or http://localhost/arusuvai-sketch/public on XAMPP

Admin logs in at /login with ADMIN_EMAIL / ADMIN_PASSWORD and lands on /admin.
Customers register at /register; /account needs a login, /admin needs users.is_admin = 1.

## Pages
Public: `/`, `/menu`, `/book-now` (3-step wizard + Stripe), `/meal-change`, `/login`, `/register`
Customer: `/account`, `/account/subscription`, `/account/notifications`, `/account/profile`
Admin: `/admin`, `/admin/subscribers`, `/admin/plans` (plans & prices CRUD), `/admin/menu`, `/admin/payments`, `/admin/marketing`, `/admin/notifications`

Plans edited in Admin → Plans & Prices are saved in the `plans` table.

## Stripe
Add to `.env` (test keys from dashboard.stripe.com → Developers → API keys):

    STRIPE_KEY=pk_test_...
    STRIPE_SECRET=sk_test_...
    STRIPE_VERIFY_SSL=true   # set false only on local XAMPP if you get "cURL error 60"

Then `php artisan config:clear`. Without STRIPE_SECRET the checkout runs in demo mode.
Test card: 4242 4242 4242 4242, any future date, any CVC.
Price is always recalculated on the server (PaymentController). Coupons: WELCOME10, BDAY20.

## Languages
English, Tamil, Malayalam, Hindi via `lang/ta.json`, `lang/ml.json`, `lang/hi.json`
(switch: `/lang/{en|ta|ml|hi}`). Any string not in the file falls back to English.

## Deploy (cPanel)
Upload the project, point the domain to `public/`, create the MySQL database and user in cPanel,
fill `.env` (DB_*, APP_URL, STRIPE_*, ADMIN_*), then run `php artisan migrate --seed --force`.
