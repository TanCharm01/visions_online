<?php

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
