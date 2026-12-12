<?php

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Payments\StripeGateway;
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
            'stripe' => $app->make(StripeGateway::class),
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
    }
}
