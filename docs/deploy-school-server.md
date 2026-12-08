# Deploying Visions to the school server

This guide assumes a typical school server: Linux with Apache, MySQL or MariaDB,
and a personal web folder such as `~/public_html`. Composer, Node and cron may
not be available. Adjust the paths to match your account.

## 0. Check the server first

Run these on the server (SSH), or ask the admin:

```sh
php -v                    # must be 8.3 or newer (the school server has 8.3.6)
php -m | grep -i -E "pdo_mysql|mbstring|openssl|tokenizer|xml|ctype|fileinfo|bcmath|curl"
composer -V               # optional: without it, upload vendor/ from your PC
```

If PHP is older than 8.3, the app cannot run there. Ask for a newer PHP
version or use another host.

## 1. Build on your PC

Windows has no `zip` command, so the last line uses PowerShell's `Compress-Archive`:

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
Compress-Archive -Path app, bootstrap, config, database, public, resources, routes, storage, vendor, artisan, composer.json, composer.lock -DestinationPath visions-deploy.zip
```

Afterwards, run `composer install` again so the dev tools (tests, Pint) come back.

## 2. Lay it out on the server

Keep the app **outside** the web folder, so `.env` and the source code can never
be downloaded. Put only the contents of `public/` in the web folder:

```
~/visions_app/            <- everything from the zip
~/public_html/visions/    <- copy of ~/visions_app/public/*  (including .htaccess)
```

Then edit `~/public_html/visions/index.php` so its three paths point at the app.
Replace `__DIR__.'/../` with `__DIR__.'/../../visions_app/` in each line:

```php
if (file_exists($maintenance = __DIR__.'/../../visions_app/storage/framework/maintenance.php')) {
require __DIR__.'/../../visions_app/vendor/autoload.php';
$app = require_once __DIR__.'/../../visions_app/bootstrap/app.php';
```

Make the writable folders writable:

```sh
chmod -R 775 ~/visions_app/storage ~/visions_app/bootstrap/cache
```

## 3. Database and `.env`

Create an empty MySQL database (phpMyAdmin or ask the admin), then create
`~/visions_app/.env` from `.env.example` with at least:

```dotenv
APP_NAME="Visions Braid Bar"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<server>/~<you>/visions     # the exact public URL, no trailing slash
APP_TIMEZONE=America/New_York

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<your database>
DB_USERNAME=<your db user>
DB_PASSWORD=<your db password>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log

DEMO_PASSWORD=<choose one>     # all demo customers and stylists
ADMIN_PASSWORD=<choose one>    # admin@visions.test, goes in the report

PAYMENT_GATEWAY=stripe          # or "simulated"
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

## 4. Install

With SSH:

```sh
cd ~/visions_app
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link        # if symlinks are blocked, see note below
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Without SSH, you can import `database/sql/visions.sql` in phpMyAdmin instead of
running migrate/seed, then generate the key on your PC
(`php artisan key:generate --show`) and paste it into `APP_KEY`. Note that the
SQL dump uses the local demo password ("password"), not `DEMO_PASSWORD`.

**storage:link blocked?** Copy `~/visions_app/storage/app/public` to
`~/public_html/visions/storage` instead. Uploaded photos then need copying
again after uploads.

## 5. Scheduled job (optional)

Unpaid bookings release their time slot lazily whenever availability is
checked, so the site works without cron. If cron is available, add:

```
* * * * * cd ~/visions_app && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Stripe

* In the Stripe dashboard (Test mode), add a webhook endpoint at
  `APP_URL/webhooks/stripe` for `checkout.session.completed`,
  `checkout.session.async_payment_succeeded`,
  `checkout.session.async_payment_failed` and `checkout.session.expired`.
  Paste its signing secret into `STRIPE_WEBHOOK_SECRET`, then run
  `php artisan config:cache` again.
* Payments are also confirmed when Stripe sends the customer back to the
  site, so a blocked webhook does not stop the demo.
* If the server is not reachable from the internet, Stripe cannot reach
  the webhook. Use the return confirmation only.

## 7. Updating later

Rebuild on your PC (step 1), upload the changed folders to `~/visions_app`,
copy `public/build` to `~/public_html/visions/build`, then run:

```sh
php artisan migrate --force && php artisan optimize
```
