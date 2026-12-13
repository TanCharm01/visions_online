<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: routes/web.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the route definitions and middleware groups.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the site map and access rules (which role reaches which
 *     area, and the throttles on sensitive routes). I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

use App\Http\Controllers\Admin;
use App\Http\Controllers\BecomeStylistController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\Studio;
use App\Http\Controllers\StylistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketplace
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/stylists', [StylistController::class, 'index'])->name('stylists.index');
Route::get('/stylists/{stylist:slug}', [StylistController::class, 'show'])->name('stylists.show');
Route::get('/become-a-stylist', [BecomeStylistController::class, 'show'])->name('become');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::post('/become-a-stylist', [BecomeStylistController::class, 'store'])->middleware(['auth', 'role:customer', 'throttle:5,1'])->name('become.store');

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('throttle:5,1')->name('account.destroy');

    Route::get('/book/{stylist:slug}', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/book/{stylist:slug}', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/review', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('bookings.review');

    Route::get('/bookings/{booking}/pay', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/bookings/{booking}/pay', [PaymentController::class, 'store'])->middleware('throttle:10,1')->name('payments.store');
    Route::get('/payments/stripe/return', [PaymentController::class, 'stripeReturn'])->name('payments.stripe.return');
});

/*
|--------------------------------------------------------------------------
| Stylist dashboard (/studio)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:stylist', 'audit'])->prefix('studio')->name('studio.')->group(function () {
    Route::get('/', Studio\OverviewController::class)->name('overview');
    Route::view('/security', 'security', ['area' => 'studio'])->name('security');
    Route::get('/bookings', [Studio\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [Studio\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/accept', [Studio\BookingController::class, 'accept'])->name('bookings.accept');
    Route::post('/bookings/{booking}/decline', [Studio\BookingController::class, 'decline'])->name('bookings.decline');
    Route::post('/bookings/{booking}/complete', [Studio\BookingController::class, 'complete'])->name('bookings.complete');
    Route::post('/bookings/{booking}/cancel', [Studio\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/earnings', Studio\EarningsController::class)->name('earnings');
    Route::get('/services', [Studio\ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/new', [Studio\ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [Studio\ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [Studio\ServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [Studio\ServiceController::class, 'update'])->name('services.update');
    Route::post('/services/{service}/toggle', [Studio\ServiceController::class, 'toggle'])->name('services.toggle');
    Route::delete('/services/{service}', [Studio\ServiceController::class, 'destroy'])->name('services.destroy');
    Route::get('/portfolio', [Studio\PortfolioController::class, 'index'])->name('portfolio');
    Route::post('/portfolio', [Studio\PortfolioController::class, 'store'])->name('portfolio.store');
    Route::delete('/portfolio/{photo}', [Studio\PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    Route::get('/profile', [Studio\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [Studio\ProfileController::class, 'update'])->name('profile.update');
    Route::view('/availability', 'studio.availability')->name('availability');
});

/*
|--------------------------------------------------------------------------
| Platform admin (/admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin', 'admin.idle', 'audit'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\OverviewController::class)->name('overview');
    Route::view('/security', 'security', ['area' => 'admin'])->name('security');
    Route::get('/applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{application}/approve', [Admin\ApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [Admin\ApplicationController::class, 'reject'])->name('applications.reject');
    Route::get('/providers', [Admin\ProviderController::class, 'index'])->name('providers.index');
    Route::patch('/providers/{stylist}', [Admin\ProviderController::class, 'update'])->name('providers.update');
    Route::post('/providers/{stylist}/toggle', [Admin\ProviderController::class, 'toggle'])->name('providers.toggle');
    Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::patch('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::get('/payouts', [Admin\PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{stylist}', [Admin\PayoutController::class, 'store'])->name('payouts.store');
});

/*
|--------------------------------------------------------------------------
| Payment provider callbacks (signature-checked, no CSRF token)
|--------------------------------------------------------------------------
*/
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

require __DIR__.'/auth.php';
