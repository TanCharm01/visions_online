# Visions Braid Bar Marketplace: Build Plan

Step 1 of the brief: routes, schema, models and build order, based on a full read of the prototype.

**Prototype source:** `Visions Braid Bar – Marketplace Prototype – ….html` (at the project root, not in a `prototype/` folder). It is a bundled React export. Decoded, it has 13 customer views, a 6-tab stylist dashboard and a 5-tab admin. When the project is scaffolded, I'll move it to `prototype/index.html`.

---

## 0. Before any code: blocker

| Item | Found | Needed |
|---|---|---|
| PHP | 8.0.30 (XAMPP) | **8.3+** (Laravel 13.45 requires `^8.3`) |
| Composer | 2.9.2 | OK |
| Node / npm | 26.12 / 11.20 | OK |
| SQLite | 3.46 + `pdo_sqlite` | OK for dev and tests |
| MySQL | XAMPP MariaDB | OK for a MySQL check before deployment |

**You need to install PHP 8.3 or 8.4.** The easiest option on Windows is **Laravel Herd** (free; bundles PHP and Composer) or the official `php.new` installer. XAMPP can stay where it is, but the new PHP has to come first on your PATH. Required extensions: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `intl`, and `gd` (for image resizing).

---

## 1. Stack decisions

| Area | Choice | Why |
|---|---|---|
| Framework | Laravel 13.x, PHP 8.3+ | Latest stable |
| Auth | **Breeze (Blade stack)**, restyled to the prototype | Supports Laravel 13. Simple and easy to explain in a course report. |
| Interactivity | **Livewire 4** for find-a-stylist filters, the profile tabs with calendar and booking card, and checkout. **Alpine** for small toggles (menu, modals, toasts). | The calendar and booking card need live server data: slots and prices. |
| Admin | **Plain Blade, not Filament** | The prototype's admin is a custom design: espresso sidebar, KPI cards, styled tables. Filament would look like Filament. The stylist dashboard uses the same shell, so it's built once and used twice. |
| CSS | Tailwind with brand tokens (`cream`, `espresso`, `coral`, `peach`, plus the prototype's secondary tones), fonts Cormorant Garamond, Jost and Pinyon Script, self-hosted with `@fontsource` | No calls to Google Fonts |
| Images | SVG "illustration" placeholders from the prototype as a Blade `<x-art>` component. Real uploads go to the `public` disk; the disk name comes from config, so S3 is a `.env` change. | Matches the prototype's placeholder look |
| Money | Integers in **cents**, formatted by one helper: `$1,050` | No rounding drift; consistent formatting |
| Mail | Queued notifications, `MAIL_MAILER=log`, `QUEUE_CONNECTION=database` | As requested |

---

## 2. Business rules config: `config/visions.php`

```php
'currency'            => 'GHS',
'deposit_percent'     => 30,     // illustrative
'booking_fee_percent' => 5,      // of service subtotal (service + length + add-ons), as in prototype
'default_commission'  => 15,     // % for new providers; admin edits per provider
'max_commission'      => 50,
'slot_interval_min'   => 60,     // see decision D3
'slot_block_min'      => 30,     // granularity of the double-booking lock
'booking_horizon_days'=> 90,     // calendar shows ~3 months ahead (prototype: current + 3 months)
'payment_hold_min'    => 15,     // unpaid booking releases its slot after this
'payment_gateway'     => env('PAYMENT_GATEWAY', 'simulated'), // simulated | paystack
'categories'          => ['Braids','Cornrows','Twists & Locs','Natural Hair','Updos & Styled'],
'areas'               => ['Osu','East Legon','Madina','Cantonments','Tema','Adum, Kumasi'],
'lengths'             => [shoulder +0/+0h, mid-back +100/+0.5h, waist +200/+1h, knee +350/+1.5h],
'momo_networks'       => [MTN MoMo, Telecel Cash, AirtelTigo],
'contact'             => ['email' => …, 'phone' => …],   // footer placeholders
```

**Pricing, exactly as the prototype computes it:**
- `subtotal = service price + length surcharge + add-ons`
- `booking_fee = 5% × subtotal`
- `total = subtotal + travel fee (house call only) + booking_fee`
- `deposit = 30% × total`, or the customer chooses **Pay in full** (the prototype offers both)
- `stylist earnings = subtotal × (1 − commission%) + travel fee`
- `platform revenue = commission + booking fee`

---

## 3. Database schema (migrations)

```
users              id, name, email (unique), phone, password, role [customer|stylist|admin],
                   saved_address (nullable), email_verified_at, remember_token, timestamps

stylists           id, user_id (unique FK), slug (unique), business_name, area, tagline, bio,
                   offers_studio (bool), offers_house_call (bool), travel_fee (int pesewas),
                   coverage_areas (text, comma list like prototype), commission_rate (decimal 5,2),
                   is_active (bool), avatar_colour, cover_art (art key),
                   rating_avg (decimal 2,1 cache), review_count (int cache), approved_at, timestamps

services           id, stylist_id FK, name, category, description, price (int), duration_min (int),
                   art_key, is_active (bool), sort, timestamps
service_addons     id, service_id FK, name, price (int), timestamps          ← see decision D2

portfolio_photos   id, stylist_id FK, path (nullable), art_key (nullable placeholder), sort, timestamps

weekly_hours       id, stylist_id FK, weekday (0–6), start_time, end_time   unique(stylist_id, weekday)
blocked_dates      id, stylist_id FK, date                                    unique(stylist_id, date)

bookings           id, reference (unique, "VBB-21418"), customer_id FK, stylist_id FK, service_id FK,
                   service_name, length_key, length_label        (snapshots),
                   starts_at, ends_at, duration_min,
                   mode [studio|house_call], address_line, address_area, access_notes,
                   contact_name, contact_email, contact_phone,
                   subtotal, travel_fee, booking_fee, total, commission_rate, commission_amount,
                   stylist_earnings, payment_option [deposit|full], amount_due_now, amount_paid,
                   payment_status [unpaid|deposit_paid|paid_in_full|refunded],
                   status [pending|confirmed|completed|cancelled|declined],   ← see decision D1
                   payout_id (nullable FK), confirmed_at, completed_at, cancelled_at, expires_at,
                   timestamps
booking_addons     id, booking_id FK, name, price                (snapshot)

booking_slots      id, booking_id FK (cascade), stylist_id, slot_at (datetime)
                   UNIQUE(stylist_id, slot_at)                   ← the double-booking guarantee

payments           id, booking_id FK, gateway [simulated|paystack], method [momo|card], network,
                   reference (unique), amount, currency, status [pending|success|failed],
                   gateway_payload (json), paid_at, timestamps

reviews            id, booking_id (unique FK), customer_id FK, stylist_id FK, rating (1–5), body, timestamps

stylist_applications  id, user_id FK, business_name, owner_name, email, phone, categories (json),
                   offers_studio, offers_house_call, area, bio,
                   status [pending|approved|rejected], reviewed_by (FK users), reviewed_at, timestamps
application_photos id, application_id FK, path

payouts            id, stylist_id FK, booking_count, gross, commission, amount (net),
                   paid_at, paid_by (FK users), note, timestamps

+ Laravel defaults: jobs, failed_jobs, cache, sessions, notifications
```

### How double-booking is enforced in the database
A booking from 10:00 to 16:30 claims thirteen 30-minute rows in `booking_slots`: 10:00, 10:30, …, 16:00. All of them are inserted **inside the same transaction** as the booking. If any block is already held by another booking for that stylist, the `UNIQUE(stylist_id, slot_at)` index makes the insert fail. The transaction then rolls back and the customer sees "That time was just taken, please pick another". This catches overlapping bookings, not only identical start times, and it behaves the same on SQLite and MySQL with no reliance on row locks. When a booking is cancelled, declined or expires unpaid, its slot rows are deleted, which frees the time. Blocked dates and weekly hours are checked in the same transaction before the insert.

**Tests:** same-slot conflict, partial-overlap conflict, slot freed after cancel, blocked date rejected, and outside-hours rejected.

---

## 4. Models and supporting classes

- **Models:** `User` (role helpers), `Stylist`, `Service`, `ServiceAddon`, `PortfolioPhoto`, `WeeklyHour`, `BlockedDate`, `Booking`, `BookingAddon`, `BookingSlot`, `Payment`, `Review`, `StylistApplication`, `ApplicationPhoto`, `Payout`
- **Enums:** `Role`, `BookingStatus`, `PaymentStatus`, `BookingMode`, `ApplicationStatus`
- **Services:**
  - `SlotGenerator` builds open start times for (stylist, date, duration)
  - `PriceCalculator` turns a quote into its breakdown
  - `BookingService` handles the create transaction and the slot claim
  - `PayoutCalculator`
- **Payments:**
  - `PaymentGateway` interface: `initiate(Booking, PaymentRequest): PaymentResult`, `verify(reference)`, `handleWebhook(Request)`
  - Implementations: `SimulatedGateway` and `PaystackGateway`
  - Bound in a service provider from `config('visions.payment_gateway')`
- **Policies:** `BookingPolicy` (customer owns it, stylist owns it, admin), `ServicePolicy`, `PortfolioPhotoPolicy`, `StylistPolicy`, `ReviewPolicy` (only the customer, only completed bookings, only once)
- **Middleware:** `role:customer|stylist|admin`. Every role area also checks ownership through a policy.
- **Notifications (queued, mail via log):**
  - BookingRequested: to the stylist
  - BookingConfirmed and BookingDeclined: to the customer
  - BookingCancelled
  - ApplicationApproved and ApplicationRejected
- **Scheduled job:** `ReleaseExpiredHolds` every minute (cancels unpaid bookings past `expires_at` and frees their slots)

---

## 5. Routes

**Public**

| Method | URI | What |
|---|---|---|
| GET | `/` | Home: hero search, top-rated, two ways, categories, how it works, testimonials |
| GET | `/stylists` | Find a stylist (Livewire filters: search, where, area, max price, sort, category; query-string synced) |
| GET | `/stylists/{stylist:slug}` | Profile: tabs Services, Portfolio, Availability, Reviews, About, plus sticky booking card |
| GET | `/become-a-stylist` | Benefits and application form |
| GET | `/login`, `/register`, `/forgot-password`, … | Breeze, restyled to the prototype's split auth layout |

**Customer** (auth + `role:customer`)

| Method | URI | What |
|---|---|---|
| GET | `/book/{stylist:slug}` | Checkout steps 1–2 (details and house-call address, then payment); quote carried from the booking card |
| POST | `/bookings` | Validate, claim slots, create a pending/unpaid booking, initiate payment |
| GET | `/bookings/{booking}/confirmation` | Ticket page |
| GET | `/payments/paystack/callback` | Verify, then redirect to confirmation |
| POST | `/webhooks/paystack` | Signature-checked; CSRF-exempt |
| GET | `/account?tab=upcoming\|previous\|profile` | Account |
| PATCH | `/account/profile` | Name, email, phone, saved address |
| POST | `/bookings/{booking}/cancel` | Modal confirm |
| POST | `/bookings/{booking}/review` | Completed bookings only |
| POST | `/become-a-stylist` | Submit application with photos (auth required, see D5) |

**Stylist** (auth + `role:stylist`, prefix `/studio`)

| Method | URI | What |
|---|---|---|
| GET | `/studio` | Overview: KPIs, new requests, upcoming |
| GET | `/studio/bookings` | Table |
| POST | `/studio/bookings/{b}/accept\|decline\|complete\|cancel` | Status transitions guarded by the policy |
| GET/POST/PUT/DELETE | `/studio/services[/{service}]` | CRUD in a modal; `PATCH …/toggle` for visibility; nested add-ons |
| GET/POST/DELETE | `/studio/portfolio[/{photo}]` | Multi-upload (JPG/PNG/WebP, ≤ 5 MB each) |
| GET | `/studio/availability` | Weekly days toggle with start time and last finish |
| PUT | `/studio/availability/hours` | Save weekly hours |
| POST | `/studio/availability/blocked/{date}` | Toggle a blocked date |
| GET/PUT | `/studio/profile` | Business name, area, tagline, bio, studio/house, travel fee, coverage |

**Admin** (auth + `role:admin`, prefix `/admin`)

| Method | URI | What |
|---|---|---|
| GET | `/admin` | KPIs, bookings value chart, top providers, recent bookings |
| GET | `/admin/applications` | List |
| POST | `/admin/applications/{a}/approve\|reject` | Approve creates the stylist page and upgrades the role |
| GET | `/admin/providers` | Table |
| PATCH | `/admin/providers/{stylist}` | Commission %, active toggle |
| GET | `/admin/bookings` | Table |
| PATCH | `/admin/bookings/{b}` | Booking status and payment status selects |
| GET | `/admin/payouts` | Per provider: completed and unpaid gross, commission, net |
| POST | `/admin/payouts/{stylist}` | Mark paid: creates a `Payout` and stamps those bookings |

---

## 6. Build order (vertical slices; tests and a commit after each)

1. **Scaffold.** Laravel 13, Breeze Blade, Livewire 4, Tailwind theme, `config/visions.php`, layouts (top bar, sticky header with mobile menu, footer, dashboard shell), `<x-logo>`, `<x-art>`, `money()` helper, `git init`, `.env.example`.
2. **Auth and roles.** Role column and enum, `role` middleware, register with phone, login redirect by role, styled auth pages, demo accounts. *Tests:* guests are redirected; each role is blocked from the others' areas.
3. **Stylists and services (read side).** Migrations, models and seeders for 6 stylists (Naa, Esi, Kukua, Yaa, Abena, Efia) with the prototype's services, prices, bios, areas, travel fees, hours, portfolio placeholders and reviews. Home, Find (filters and sorting), and the profile tabs except Availability.
4. **Availability and slots.** Weekly hours, blocked dates, `SlotGenerator`, calendar Livewire component (customer pick mode and stylist block mode), stylist availability page. *Tests:* slot generation and blocked days.
5. **Booking.** Booking card (service, length, add-ons, where, date and time, live breakdown), checkout step 1, `BookingService` with the slot lock, confirmation, account page with upcoming, previous and cancel. *Tests:* booking creation, pricing, **double-booking and overlap**, cancel frees the slot.
6. **Payments.** Interface, Simulated gateway (prototype's MoMo "approve on your phone" flow and card), Paystack gateway (initialize, then redirect or MoMo charge, verify, webhook), payments table, hold expiry job, notifications. *Tests:* simulated success, Paystack with `Http::fake`, webhook signature, expired hold releases the slot.
7. **Stylist dashboard.** Overview KPIs, bookings accept, decline and complete, services CRUD with add-ons, portfolio upload and delete, profile. *Tests:* accept and decline (with ownership: stylist A can't touch stylist B's bookings), service CRUD authorization.
8. **Reviews, Become a stylist, and Admin.** Review form, application flow, admin overview, applications approve and reject, providers commission and active, all bookings, payouts. *Tests:* admin approval, payout calculation, mark paid, review rules.
9. **Polish and docs.** Accessibility pass (labels, focus, ARIA on tabs, calendar and switches), mobile check in the browser, README (setup, demo logins, payment config, deployment for shared host and VPS).

---

## 7. Where my reading differs from the brief: decisions for you

Each item has a default I'll use unless you say otherwise.

| # | Topic | Prototype says | Brief says | My default |
|---|---|---|---|---|
| **D1** | Booking statuses | 5: Pending, Confirmed, Completed, Cancelled, **Declined** | 4 (no Declined) | **Keep Declined** as a fifth status so the customer and admin can tell "stylist said no" apart from "customer cancelled". The alternative is mapping decline to cancelled with a reason field. |
| **D2** | Lengths and add-ons | **Global** length tiers (Shoulder, Mid-back +100, Waist +200, Knee +350, each adding time) and **global** add-ons (Curly ends 60, Beads 40, Gold cuffs 30, Wash and blow-dry 80). The service editor has no add-on fields. | Stylist manages add-ons per service | **Add-ons per service**, managed by the stylist in the service modal (an added section), seeded with the prototype's four. **Lengths stay global in config**, since the prototype doesn't let stylists edit them. |
| **D3** | Slot steps | Fixed 2-hour steps | "Steps based on service duration" | Taken literally, a 6-hour knotless booking in a 9:00–18:00 day gets only one start (9:00). **Default: config `slot_interval_min = 60`**, and a start time is offered only if the whole service, length time included, fits before "last finish". Set `slot_interval_min` to `'duration'` for strict back-to-back steps. |
| **D4** | Deposit | Customer picks **30% deposit or pay in full** | "Deposit 30% at booking" | **Offer both, as the prototype does.** |
| **D5** | Guest vs account | Guest checkout with details prefilled. Become-a-provider needs no login. | Register, login, account with bookings | **Login required to book and to apply.** Bookings and reviews belong to an account, and approval upgrades that account to stylist. Checkout redirects to login or register and returns to the booking. |
| **D6** | Card entry with Paystack | Our own card form (dummy data) | Paystack test mode plus simulated | **Simulated mode:** the prototype's card form, validated and **never stored or logged**. **Paystack mode:** card payments go to Paystack's hosted checkout. We must not collect raw card numbers ourselves (PCI). MoMo uses Paystack's charge API with the network and number from our form. |
| **D7** | Demo wording | "Design prototype" top bar, "Demo provider", "Sample reviews", "[Illustrative]" tags, "[Platform contact email]" | A real, working platform | **Drop the prototype-only labels.** Keep "Simulated payment · no money is moved" only while the simulated gateway is active. Contact details and policy text come from config. |
| **D8** | Extras the prototype shows that the brief doesn't list | Customer **cancel booking**; admin **provider active toggle**; admin can **edit booking and payment status**; stylist **service visibility toggle**; account **Profile tab with saved address** | (not listed) | **Build them**, since the prototype is the source of truth. |
| **D9** | Leave a review | Not shown (past bookings only have "Book again") | Required | **Add a "Leave a review" button and modal** on previous bookings, styled like the prototype's modals. This is the one screen I'll design myself. |
| **D10** | Seeded ratings | Naa 4.9 (128 reviews), Abena 4.6 (203), … | Seeders with realistic data | Ratings are **computed from real review rows**, so seeded counts will be smaller (about 4–8 each). Averages will be close to the prototype's. |
| **D11** | Location | Areas are in Accra and Kumasi; currency GHS | Client salon in Oxon Hill, USA | **Changed on 2026-12-08: US market.** Customers are in the US and pay in **US dollars** (amounts in cents). Areas are around Oxon Hill, MD (Oxon Hill, National Harbor, Fort Washington, Temple Hills, Washington DC, Alexandria), the timezone is `America/New_York`, and phone numbers are US format. Seeded prices are illustrative DC-area prices the client can change. |

### Client decisions (flag only; defaults let me keep building)

- **Paystack account:** the client needs their own account (Ghana business) for live keys. Until then: `PAYMENT_GATEWAY=simulated`, with test keys if you have them.
- **Commission level:** default **15%**, editable per provider by the admin (prototype value).
- **Deposit 30% / booking fee 5%:** config defaults; the prototype marks them as illustrative.
- **Cancellation and refund policy:** the prototype says "to be confirmed by the platform owner". Cancelling marks the booking cancelled and frees the slot; refunds are recorded manually by the admin (payment status "Refunded"). No automatic refunds.
- **Hosting:** the README covers both shared hosting (cPanel, MySQL, cron for the scheduler and queue) and a VPS (Nginx, PHP-FPM, Supervisor). The client chooses.
- **Contact email and phone** for the footer.

---

## 8. Demo accounts (seeded; password `password` in local only, documented in README)

| Role | Email |
|---|---|
| Admin | `admin@visions.test` |
| Stylist | `naa@visions.test` (Naa Adjeley Braids); the other five stylists get similar logins |
| Customer | `ama@visions.test` (Ama Mensah, with upcoming, pending and completed bookings as in the prototype) |
| Applicant | two pending applications (Maame Plaits & Beauty, Adjoa Locs Lounge) |


---

## 9. Change of direction (2026-12-08): US market and Stripe

The client confirmed her customers are in the US and pay in dollars, and she prefers **Stripe**. This replaces Paystack in slice 6:

- **Stripe** (test mode for the demo, live keys later) handles card payments, plus wallet methods Stripe offers in the US.
- The brief asks for "mobile money and card payment or PayPal". In the US the mobile-money equivalent is a phone wallet, so the plan is to offer one through Stripe (for example Cash App Pay, Apple Pay or Google Pay) alongside cards. Confirm with the lecturer that this counts.
- The simulated gateway stays for offline demos.
