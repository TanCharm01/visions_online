# AI Declaration (CS442 Task 1.4)

**Project:** Visions Online, a booking marketplace for Visions Braid Bar (Laravel 13, Livewire 4, Stripe)
**AI tool used:** Claude Code (Anthropic)

## Overall project split

| | Share |
|---|---|
| **AI-Assisted** | **60%** |
| **Independent Work** | **40%** |

### What the AI did
Claude Code generated most of the code itself (PHP classes, Blade markup, migrations, tests and
configuration) from my prompts, my HTML prototype and my written plan (`PLAN.md`).

**Why AI was used:** to speed up the full-stack Laravel build so that one student could deliver a
complete, working marketplace for a real client within the course timeline.

**Implications:** the first AI drafts covered the expected path but missed real-world edge cases:
tampered and non-scalar form input, double clicks and duplicate requests, repeat payments, weak
password rules, unguarded file uploads, and settings that only worked on localhost and not on the
school server. Every change was reviewed, run against the Pest test suite (277 tests) and tested by
hand. The gaps I found were fixed in the security-hardening and stress-test commits.

### What I did independently
- **Business model and rules:** services, pricing, deposits, house-call fees, commission,
  payment holds, cancellation policy and payouts, based on the real client (US market, USD, Oxon Hill, MD).
- **UI/UX design and brand assets:** the HTML prototype that every screen follows, the brand
  colours and fonts, and the real style photos.
- **Architecture and specifications:** the schema, slice build order and decisions D1–D11 in `PLAN.md`;
  roles; and the choice of payment gateway (Stripe card and Cash App Pay).
- **Security requirements:** my own security checklist review, including the password policy,
  session and cookie scoping, security headers, audit logging and upload limits.
- **Testing and debugging:** manual stress-testing (tampered inputs, repeat payments, weak passwords,
  upload guards, phone layouts) and deployment to the school server (FTP package, table prefix, permissions).

**Why I handled these myself:** they decide whether the site matches how the client really works,
and whether real customers' money, accounts and data are safe in production.

### How the overall figure relates to the file headers
Each custom file carries its own header with its split: 65–75% AI for code-heavy files, and 55–65%
AI for files shaped by my business rules, seed data, security hardening and stress-test fixes. The
average across the file headers is about 65% AI. The overall project figure of **60% / 40%** also
counts work that leaves no code file behind: the prototype design, `PLAN.md`, the brand assets,
the deployment, the security review and the manual testing.

Unmodified Laravel framework files carry a short header that reads **0% AI / 100% Laravel Framework**, because no AI-generated or independent changes were made to them: `app/Http/Controllers/Controller.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/View/Components/AppLayout.php`, `app/View/Components/GuestLayout.php`, `artisan`, `bootstrap/providers.php`, `config/auth.php`, `config/cache.php`, `config/mail.php`, `config/queue.php`, `database/migrations/0001_01_01_000001_create_cache_table.php`, `database/migrations/0001_01_01_000002_create_jobs_table.php`, `public/.htaccess`, `public/index.php`, `tests/Feature/Auth/PasswordConfirmationTest.php`, `tests/Pest.php`, `tests/TestCase.php`.
Files that started as Laravel/Breeze scaffolding and were then changed say so in their header; their
split covers only the custom changes.

Files that cannot hold comments are covered by this declaration instead: `composer.json`,
`package.json` and their lock files (dependency lists; Composer and npm generate the lock files),
the style photos and favicon, `.gitignore`/`.editorconfig`/`.gitattributes`, and `.env.example`. The
documentation files (`README.md`, `PLAN.md`, `docs/`) are written records of the project rather than
application code. The `prototype/` folder is my HTML design prototype, the source the screens were built from.

## Summary by area

| Area | Files | AI-Assisted range | Average AI |
|---|---|---|---|
| Tests (Pest) | 29 | 60–70% | 65% |
| Controllers | 29 | 60–70% | 65% |
| Middleware & form requests | 9 | 60–70% | 61% |
| Livewire components | 5 | 65–70% | 69% |
| Models | 15 | 65–75% | 73% |
| Booking domain (`app/Booking`) | 8 | 55–75% | 66% |
| Payments (`app/Payments`) | 7 | 60–75% | 66% |
| Support helpers | 7 | 55–75% | 66% |
| Policies | 3 | 60% | 60% |
| Notifications | 6 | 60–70% | 67% |
| Enums | 5 | 75% | 75% |
| Other app services and providers | 7 | 60–75% | 65% |
| Blade views | 62 | 55–65% | 64% |
| CSS / JS (`resources/`) | 3 | 55–65% | 62% |
| Migrations | 6 | 70% | 70% |
| Seeders | 4 | 55% | 55% |
| Factories | 3 | 75% | 75% |
| SQL file | 1 | 55% | 55% |
| Config (custom lines only) | 7 | 55–60% | 59% |
| Routes | 3 | 60–70% | 63% |
| Bootstrap | 1 | 60% | 60% |
| Deploy script | 1 | 60% | 60% |
| GitHub CI and Dependabot | 2 | 70% | 70% |
| Public server files | 2 | 60% | 60% |
| Build config (Vite, Tailwind, PostCSS, PHPUnit) | 4 | 55–70% | 66% |
| Unmodified Laravel framework files | 17 | 0% AI / 100% Laravel Framework | – |
| **Total** | **246** | **55–75%** (custom files) | **≈65% (file headers); 60% overall project** |

## Per-file declarations

| File | AI-Assisted | Independent | Basis |
|---|---|---|---|
| `.github/dependabot.yml` | 70% | 30% | Code-heavy implementation |
| `.github/workflows/tests.yml` | 70% | 30% | Code-heavy implementation |
| `app/Auth/AccountDeletion.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Auth/UserSessions.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Booking/AdminBookingActions.php` | 70% | 30% | Code-heavy implementation |
| `app/Booking/BookingService.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Booking/InvalidBookingAction.php` | 75% | 25% | Code-heavy implementation |
| `app/Booking/PriceBreakdown.php` | 55% | 45% | Business rules / security / stress-tested |
| `app/Booking/PriceCalculator.php` | 55% | 45% | Business rules / security / stress-tested |
| `app/Booking/Quote.php` | 70% | 30% | Code-heavy implementation |
| `app/Booking/SlotUnavailable.php` | 75% | 25% | Code-heavy implementation |
| `app/Booking/StylistBookingActions.php` | 70% | 30% | Code-heavy implementation |
| `app/Enums/ApplicationStatus.php` | 75% | 25% | Code-heavy implementation |
| `app/Enums/BookingMode.php` | 75% | 25% | Code-heavy implementation |
| `app/Enums/BookingStatus.php` | 75% | 25% | Code-heavy implementation |
| `app/Enums/PaymentStatus.php` | 75% | 25% | Code-heavy implementation |
| `app/Enums/Role.php` | 75% | 25% | Code-heavy implementation |
| `app/Http/Controllers/Admin/ApplicationController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Admin/BookingController.php` | 65% | 35% | Business rules / security / stress-tested |
| `app/Http/Controllers/Admin/OverviewController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Admin/PayoutController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Admin/ProviderController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/EmailVerificationPromptController.php` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/NewPasswordController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/OtherSessionsController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Auth/PasswordController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/Auth/VerifyEmailController.php` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `app/Http/Controllers/BecomeStylistController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Controller.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `app/Http/Controllers/Customer/AccountController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Customer/BookingController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Customer/PaymentController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Customer/ReviewController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/HomeController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/StripeWebhookController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Studio/BookingController.php` | 65% | 35% | Business rules / security / stress-tested |
| `app/Http/Controllers/Studio/EarningsController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Studio/OverviewController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Studio/PortfolioController.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Controllers/Studio/ProfileController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/Studio/ServiceController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Controllers/StylistController.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Middleware/AdminIdleTimeout.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Middleware/AuditChanges.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Middleware/EnsureUserHasRole.php` | 70% | 30% | Code-heavy implementation |
| `app/Http/Middleware/ScalarQueryString.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Middleware/SecurityHeaders.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Requests/Auth/LoginRequest.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `app/Http/Requests/Customer/PayBookingRequest.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Requests/Customer/StoreBookingRequest.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Requests/Customer/UpdateProfileRequest.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Http/Requests/Studio/ServiceRequest.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Livewire/AvailabilityCalendar.php` | 70% | 30% | Code-heavy implementation |
| `app/Livewire/BookingCard.php` | 65% | 35% | Business rules / security / stress-tested |
| `app/Livewire/Concerns/PagesThroughMonths.php` | 70% | 30% | Code-heavy implementation |
| `app/Livewire/FindStylists.php` | 70% | 30% | Code-heavy implementation |
| `app/Livewire/Studio/AvailabilityEditor.php` | 70% | 30% | Code-heavy implementation |
| `app/Models/ApplicationPhoto.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/BlockedDate.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/Booking.php` | 70% | 30% | Code-heavy implementation |
| `app/Models/BookingAddon.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/BookingSlot.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/Payment.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/Payout.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/PortfolioPhoto.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/Review.php` | 65% | 35% | Business rules / security / stress-tested |
| `app/Models/Service.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/ServiceAddon.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/Stylist.php` | 70% | 30% | Code-heavy implementation |
| `app/Models/StylistApplication.php` | 75% | 25% | Code-heavy implementation |
| `app/Models/User.php` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `app/Models/WeeklyHour.php` | 75% | 25% | Code-heavy implementation |
| `app/Notifications/AccountSecurityNotice.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Notifications/ApplicationDecided.php` | 70% | 30% | Code-heavy implementation |
| `app/Notifications/BookingRequested.php` | 70% | 30% | Code-heavy implementation |
| `app/Notifications/BookingStatusChanged.php` | 70% | 30% | Code-heavy implementation |
| `app/Notifications/ClientCancelled.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Notifications/PaymentReceived.php` | 70% | 30% | Code-heavy implementation |
| `app/Payments/PaymentFailed.php` | 75% | 25% | Code-heavy implementation |
| `app/Payments/PaymentGateway.php` | 70% | 30% | Code-heavy implementation |
| `app/Payments/PaymentService.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Payments/PaymentStart.php` | 70% | 30% | Code-heavy implementation |
| `app/Payments/PayoutService.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Payments/SimulatedGateway.php` | 70% | 30% | Code-heavy implementation |
| `app/Payments/StripeCheckoutGateway.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Policies/BookingPolicy.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Policies/PortfolioPhotoPolicy.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Policies/ServicePolicy.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Providers/AppServiceProvider.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `app/Services/SlotGenerator.php` | 70% | 30% | Code-heavy implementation |
| `app/Services/StylistDirectory.php` | 70% | 30% | Code-heavy implementation |
| `app/Stylists/StylistApplications.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Support/Art.php` | 55% | 45% | Business rules / security / stress-tested |
| `app/Support/CookiePath.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Support/Duration.php` | 75% | 25% | Code-heavy implementation |
| `app/Support/Money.php` | 75% | 25% | Code-heavy implementation |
| `app/Support/Phone.php` | 75% | 25% | Code-heavy implementation |
| `app/Support/PhotoUploads.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/Support/SecurityLog.php` | 60% | 40% | Business rules / security / stress-tested |
| `app/View/Components/AppLayout.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `app/View/Components/GuestLayout.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `app/helpers.php` | 75% | 25% | Code-heavy implementation |
| `artisan` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `bootstrap/app.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `bootstrap/providers.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `config/app.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/auth.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `config/cache.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `config/database.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/filesystems.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/logging.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/mail.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `config/queue.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `config/services.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/session.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `config/visions.php` | 55% | 45% | Business rules / security / stress-tested |
| `database/factories/ServiceFactory.php` | 75% | 25% | Code-heavy implementation |
| `database/factories/StylistFactory.php` | 75% | 25% | Code-heavy implementation |
| `database/factories/UserFactory.php` | 75% | 25% | Code-heavy implementation |
| `database/migrations/0001_01_01_000000_create_users_table.php` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `database/migrations/0001_01_01_000001_create_cache_table.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `database/migrations/0001_01_01_000002_create_jobs_table.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `database/migrations/2026_12_04_100000_create_stylist_tables.php` | 70% | 30% | Code-heavy implementation |
| `database/migrations/2026_12_08_100000_create_booking_tables.php` | 70% | 30% | Code-heavy implementation |
| `database/migrations/2026_12_09_100000_create_payments_table.php` | 70% | 30% | Code-heavy implementation |
| `database/migrations/2026_12_10_100000_create_payouts_table.php` | 70% | 30% | Code-heavy implementation |
| `database/migrations/2026_12_11_100000_create_stylist_applications_table.php` | 70% | 30% | Code-heavy implementation |
| `database/seeders/BookingsSeeder.php` | 55% | 45% | Business rules / security / stress-tested |
| `database/seeders/DatabaseSeeder.php` | 55% | 45% | Business rules / security / stress-tested |
| `database/seeders/DemoAccountsSeeder.php` | 55% | 45% | Business rules / security / stress-tested |
| `database/seeders/StylistsSeeder.php` | 55% | 45% | Business rules / security / stress-tested |
| `database/sql/visions.sql` | 55% | 45% | Business rules / security / stress-tested |
| `phpunit.xml` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `postcss.config.js` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
| `public/.htaccess` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `public/index.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `public/robots.txt` | 60% | 40% | Business rules / security / stress-tested |
| `public/uploads/.htaccess` | 60% | 40% | Business rules / security / stress-tested |
| `resources/css/app.css` | 65% | 35% | Code-heavy implementation |
| `resources/css/visions.css` | 55% | 45% | Business rules / security / stress-tested |
| `resources/js/app.js` | 65% | 35% | Code-heavy implementation |
| `resources/views/account/partials/booking-row.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/account/show.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/admin/applications.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/admin/bookings/index.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/admin/overview.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/admin/payouts.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/admin/providers.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/auth/confirm-password.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/auth/forgot-password.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/auth/login.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/auth/register.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/auth/reset-password.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/auth/verify-email.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/bookings/create.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/bookings/partials/booking-summary.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/bookings/partials/review.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/bookings/partials/summary.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/bookings/show.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/art.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/avatar.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/field-error.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/icon.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/layouts/auth.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/layouts/dashboard.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/layouts/store.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/logo.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/password-field.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/components/password-form.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/components/password-rules.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/components/stylist-card.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/components/toast.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/403.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/404.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/419.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/429.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/500.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/503.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/errors/layout.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/livewire/availability-calendar.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/livewire/booking-card.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/livewire/find-stylists.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/livewire/studio/availability-editor.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/pages/become.blade.php` | 55% | 45% | Business rules / security / stress-tested |
| `resources/views/pages/home.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/pages/privacy.blade.php` | 55% | 45% | Business rules / security / stress-tested |
| `resources/views/pages/terms.blade.php` | 55% | 45% | Business rules / security / stress-tested |
| `resources/views/partials/head.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/partials/svg-sprite.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/payments/create.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/security.blade.php` | 60% | 40% | Business rules / security / stress-tested |
| `resources/views/studio/availability.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/bookings/index.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/bookings/partials/actions.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/bookings/show.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/earnings.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/overview.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/portfolio.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/profile.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/services/form.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/studio/services/index.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/stylists/index.blade.php` | 65% | 35% | Code-heavy implementation |
| `resources/views/stylists/show.blade.php` | 65% | 35% | Code-heavy implementation |
| `routes/auth.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `routes/console.php` | 70% | 30% | Code-heavy implementation |
| `routes/web.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `scripts/build-school-package.ps1` | 60% | 40% | Business rules / security / stress-tested |
| `tailwind.config.js` | 55% | 45% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/AbuseTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/AccountSecurityTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/AdminTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/ArtPhotosTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/Auth/AuthenticationTest.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/Auth/EmailVerificationTest.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `tests/Feature/Auth/PasswordResetTest.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/Auth/PasswordUpdateTest.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/Auth/RegistrationTest.php` | 60% | 40% | Business rules / security / stress-tested (custom changes to Laravel scaffolding) |
| `tests/Feature/AvailabilityTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/BecomeStylistTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/BookingTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/DemoAccountsSeederTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/DurationTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/FindStylistsTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/HomeTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/MoneyTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/PaymentTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/PhotoUploadsTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/PrivacyTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/ReviewsTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/RolesTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/SecurityLogTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/SecurityTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/SiteIntegrityTest.php` | 60% | 40% | Business rules / security / stress-tested |
| `tests/Feature/SlotGeneratorTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/StudioBookingsTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/StudioProfileTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Feature/StylistPagesTest.php` | 70% | 30% | Code-heavy implementation |
| `tests/Pest.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `tests/TestCase.php` | 0% | 0% | Unmodified Laravel framework file (100% Laravel Framework) |
| `vite.config.js` | 70% | 30% | Code-heavy implementation (custom changes to Laravel scaffolding) |
