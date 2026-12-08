<?php

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Payments\StripeGateway;
use Illuminate\Support\ServiceProvider;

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
        //
    }
}
