<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Providers/AppServiceProvider.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the custom boot() set-up added to the default provider: password
 *     defaults, security-log event listeners and the forced root URL/HTTPS for the server.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the password policy (10+ characters, mixed case, number,
 *     symbol), which login events are logged, and the production URL settings for the school
 *     server. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Payments\StripeCheckoutGateway;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PAYMENT_GATEWAY picks the provider: simulated (demo) or stripe.
        $this->app->bind(PaymentGateway::class, fn ($app) => match (config('visions.payments.gateway')) {
            'stripe' => $app->make(StripeCheckoutGateway::class),
            default => $app->make(SimulatedGateway::class),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every new password (sign-up, reset, change): 10+ characters with upper- and
        // lowercase letters, a number and a symbol. Shown to people by <x-password-rules>.
        // Capped at 64 because bcrypt ignores anything past 72 bytes.
        Password::defaults(fn () => Password::min(10)->max(64)->letters()->mixedCase()->numbers()->symbols());

        // Security log: sign-ins, failures, lockouts and account events (never passwords).
        Event::listen(Login::class, fn (Login $e) => SecurityLog::record('login', 'success', ['user_id' => $e->user->getAuthIdentifier(), 'remember' => $e->remember]));
        Event::listen(Failed::class, fn (Failed $e) => SecurityLog::record('login', 'failure', ['email' => $e->credentials['email'] ?? null, 'known_account' => $e->user !== null]));
        Event::listen(Lockout::class, fn (Lockout $e) => SecurityLog::record('login_locked_out', 'failure', ['email' => $e->request->input('email')]));
        Event::listen(Logout::class, fn (Logout $e) => SecurityLog::record('logout', 'success', ['user_id' => $e->user?->getAuthIdentifier()]));
        Event::listen(Registered::class, fn (Registered $e) => SecurityLog::record('registered', 'success', ['user_id' => $e->user->getAuthIdentifier()]));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => SecurityLog::record('password_reset', 'success', ['user_id' => $e->user->getAuthIdentifier()]));

        // Records addressed by number: anything else is a 404, not a database error on Postgres.
        Route::patterns(array_fill_keys(['service', 'photo', 'application'], '[0-9]{1,18}'));

        // Live, every link (password reset emails included) is built from APP_URL, never
        // from the Host header a request sends, so a forged Host can't poison reset links.
        if ($this->app->isProduction() && filled(config('app.url'))) {
            URL::forceRootUrl(config('app.url'));
            if (str_starts_with(config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}
