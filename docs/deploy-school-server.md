# Deploying Visions to the school server

The school server runs PHP 8.3.6 with Apache and MySQL, and is reached by FTP only
(no SSH). The site lives at:

    http://169.239.251.102:442/~tanatswa.mhiribidi/visions

Because nothing can be run on the server, everything is built on your PC by
`scripts/build-school-package.ps1`, and FTP only copies finished files.
`composer.json` pins `config.platform.php` to 8.3.6, so the installed packages
match the server.

## 1. Fill in the school settings (once)

```powershell
Copy-Item deploy\school.env.example deploy\school.env
```

Open `deploy\school.env` and fill in:

* `DB_USERNAME` / `DB_PASSWORD`: your school MySQL login (`DB_DATABASE` is
  already `ecommerce_2026a_tanatswa_mhiribidi`). `DB_PREFIX=v_` makes every
  Visions table start with `v_` (`v_users`, `v_bookings`, ...), so they can
  never clash with your earlier assignment's tables.
* `DEMO_PASSWORD`: the password for every demo customer and stylist.
* `ADMIN_PASSWORD`: the admin password (`admin@visions.test`) for the report.
* Stripe keys, and `PAYMENT_GATEWAY=stripe`, when you want real test payments.

`deploy\school.env` is ignored by git, so the passwords never reach GitHub.
Leave `APP_KEY` empty: the script generates one the first time and saves it.

## 2. Build the package

Start MySQL in the XAMPP panel, then run:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\build-school-package.ps1
```

It writes `deploy\out\`:

| Item | What it is | Where it goes |
| --- | --- | --- |
| `visions_app\` | Laravel app, production packages, your settings in `.env.server` | home folder, **next to** `public_html` |
| `public_html\visions\` | `index.php`, `.htaccess`, CSS/JS/fonts | inside `public_html` |
| `visions-live.sql` | the 20 `v_` tables plus demo data, with your passwords | phpMyAdmin Import |
| `UPLOAD-STEPS.txt` | the steps below | |

## 3. Upload with FileZilla

1. In FileZilla turn on **Server > Force showing hidden files**, so `.env.server` and
   `.htaccess` are uploaded.
2. Upload `visions_app` into your home folder (the folder that contains
   `public_html`). Keeping it outside `public_html` means `.env.server` can never be
   downloaded. If your FTP login only shows `public_html`, upload it there
   instead: it contains a `.htaccess` that blocks web access, but tell me so I
   can change the paths in `index.php`.
3. Upload `public_html\visions` into `public_html`.
4. Right-click `visions_app/storage` and `visions_app/bootstrap/cache` >
   **File permissions** > `777`, "Recurse into subdirectories", "Apply to all
   files and directories". The web server runs as a different user from your
   FTP account, so 775 is not enough: every page is then a plain HTTP 500.
5. In phpMyAdmin select `ecommerce_2026a_tanatswa_mhiribidi`, then **Import** >
   `visions-live.sql`.
6. Open the site URL.

The import only drops and recreates `v_` tables; nothing else in the database
is touched. Importing it again **replaces** all Visions data (bookings,
payments, users). For code-only updates, upload the changed folders and skip
the import.

## Notes

* **Scheduler:** there is no cron without SSH. That is fine: unpaid holds are
  released whenever availability is checked.
* **Uploaded photos:** nothing uploads files yet. When stylist photo uploads
  arrive, they will need a storage folder inside `public_html/visions` (no
  symlinks over FTP).
* **Stripe:** payments are confirmed when Stripe sends the customer back to
  the site, so they work without a webhook. For the webhook, add an endpoint at
  `.../visions/webhooks/stripe` in the Stripe dashboard (test mode) and put its
  secret in `STRIPE_WEBHOOK_SECRET`, then rebuild and upload `visions_app/.env.server`.
* **Settings file name:** on 12 Dec the server started blanking `visions_app/.env`
  (and `app/Payments/StripeGateway.php`) a few minutes after each upload, while new
  file names stayed intact. So the settings live in `.env.server`, which
  `bootstrap/app.php` reads when it exists, and the Stripe class is now
  `StripeCheckoutGateway`. Use only SFTP (port 422): failed FTP uploads leave empty files.
* **Errors:** with `APP_DEBUG=false` the site shows a plain error page; the
  details are in `visions_app/storage/logs/laravel.log` (download it by FTP).
