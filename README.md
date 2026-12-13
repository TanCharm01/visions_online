# Visions Braid Bar

An online booking marketplace for **Visions Braid Bar**, a braiding business based in
Oxon Hill, Maryland. Customers find a stylist, pick a style and a time,
and pay a deposit online. Stylists run their own calendar, services and prices. The business
approves stylists, watches bookings and pays stylists out after taking a commission.

Built by Tanatswa Charmaine Mhiribidi for CS442 E-Commerce at Ashesi University (2026).

**Live site:** http://169.239.251.102:442/~tanatswa.mhiribidi/visions

**AI declaration:** this project was built with help from an AI coding assistant (Claude Code).
The overall split, and every file's split, is in [AI_DECLARATION.md](AI_DECLARATION.md), and
each source file starts with its own AI declaration comment (CS442 Task 1.4).

## What it does

| Who | What they can do |
| --- | --- |
| Customers | Search and filter stylists, view profiles and reviews, book a salon visit or a house call, pay a deposit by card or Cash App Pay, cancel, leave a review after the appointment |
| Stylists | Apply to join, set services and prices, set weekly hours and days off, accept or cancel bookings, mark them complete, see earnings |
| Admin | Approve or reject applications, manage stylists and bookings, set commission, record payouts |

How the money works, using the default settings in `config/visions.php`:

* The customer pays a **30% deposit** plus a **5% booking fee** when booking; the rest is paid
  to the stylist at the appointment.
* Visions keeps the booking fee and a **15% commission** on the service price (each stylist's
  commission can be changed by the admin, up to 50%).
* A time slot is held for 15 minutes while the customer pays. Two customers can never book
  the same stylist at the same time: the database itself refuses it.

## Built with

* **PHP 8.3** and **Laravel 13**, with Laravel Breeze for sign-in
* **Livewire 4** and **Alpine.js 3** for the interactive pages (search, booking, calendar)
* **Tailwind CSS 3**, built with **Vite**
* **MySQL / MariaDB** on the live server, **SQLite** for local work and tests
* **Stripe Checkout** (test mode) for card and Cash App Pay, called through Laravel's HTTP
  client, with a signed webhook to confirm payments
* **Pest 4** for tests

## Where things are

| Folder | What is in it |
| --- | --- |
| `app/Booking` | Booking rules: prices, deposits, holds, cancellations |
| `app/Payments` | `PaymentGateway` interface, `StripeCheckoutGateway`, `SimulatedGateway`, payouts |
| `app/Services` | `SlotGenerator` (free times) and `StylistDirectory` (search and sorting) |
| `app/Livewire` | Interactive pages for customers, stylists and the admin |
| `app/Http` | Controllers, middleware and form checks, including the Stripe webhook |
| `app/Policies` | Who may see or change each booking, service and photo |
| `config/visions.php` | Business settings: deposit, fees, commission, slot times |
| `database/migrations` | Table definitions |
| `database/seeders` | Demo stylists, services, reviews, bookings and logins |
| `database/sql/visions.sql` | Ready-made MySQL dump of the database with demo data |
| `tests` | Feature and unit tests |
| `docs/deploy-school-server.md` | How the site is deployed to the school server |

## Running it on your computer

You need PHP 8.3 or newer, Composer, and Node.js 20 or newer.

```bash
git clone https://github.com/TanCharm01/visions_online.git
cd visions_online
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Then open http://localhost:8000.

On Windows PowerShell, use `Copy-Item .env.example .env` and
`New-Item database\database.sqlite` in place of `cp` and `touch`.

### Using MySQL instead of SQLite

Either import `database/sql/visions.sql` in phpMyAdmin (it creates a database called
`visions` with all the demo data), or create an empty database and run the migrations. Then
set these in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=visions
DB_USERNAME=root
DB_PASSWORD=
```

## Demo logins (local only)

When you run the seeders on your own computer, every demo account uses the password
`password`.

| Role | Email |
| --- | --- |
| Admin | `admin@visions.test` |
| Customer | `ama@visions.test` |
| Stylists | `naa@visions.test`, `esi@visions.test`, `kukua@visions.test`, `yaa@visions.test`, `abena@visions.test`, `efia@visions.test` |

The live site uses different passwords, set by `DEMO_PASSWORD` and `ADMIN_PASSWORD` in its
own settings file. They are not stored in this repository. The demo seeders also refuse to
run when `APP_ENV=production`.

To make yourself an admin on a fresh database, register normally and then run:

```bash
php artisan tinker --execute="App\Models\User::where('email','you@example.com')->update(['role'=>'admin']);"
```

## Payments

The payment provider is chosen with `PAYMENT_GATEWAY` in `.env`:

* `simulated`: a built-in demo checkout that needs no account. Use it for local work.
* `stripe`: real Stripe Checkout in test mode. Fill in `STRIPE_KEY` (`pk_test_...`),
  `STRIPE_SECRET` (`sk_test_...`) and `STRIPE_WEBHOOK_SECRET` (`whsec_...`).

For Stripe, add a webhook endpoint in the Stripe dashboard pointing at
`<your site>/webhooks/stripe` with these events:

* `checkout.session.completed`
* `checkout.session.async_payment_succeeded`
* `checkout.session.expired`
* `checkout.session.async_payment_failed`

Stripe test card: `4242 4242 4242 4242`, any future expiry date, any CVC.

A booking is only marked as paid after the site checks, on its own server, that Stripe
received the right amount in the right currency for that exact payment.

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database and fake Stripe's replies, so they need no
setup and never contact Stripe. They cover booking rules, double booking, payments and the
webhook, permissions between roles, uploads, and every page loading.

## Deployment

The live site runs on a shared school server (Apache, PHP 8.3, MariaDB) that can only be
reached by FTP. `scripts/build-school-package.ps1` builds a ready-to-upload copy of the site
on a PC, and `docs/deploy-school-server.md` explains each step. On that server every table
name starts with `v_`, so the site can share a database with other projects.

## Security in short

* Passwords are hashed with bcrypt; sign-in attempts are rate limited.
* Every form is protected against cross-site request forgery, and every page checks the
  user's role before showing or changing anything.
* Uploaded photos are checked, resized and saved as new image files.
* Stripe webhooks are rejected unless their signature matches.
* No passwords or keys are kept in this repository.
