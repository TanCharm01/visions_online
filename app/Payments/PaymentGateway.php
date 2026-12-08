<?php

namespace App\Payments;

use App\Models\Booking;
use App\Models\Payment;

/**
 * A way of taking a payment. The rest of the app only talks to this interface, so the
 * provider is a config switch (PAYMENT_GATEWAY): "simulated" for demos, "stripe" for
 * Stripe Checkout. Adding PayPal or Paystack later means one more class.
 */
interface PaymentGateway
{
    public function name(): string;

    /**
     * Begin paying $payment->amount for the booking.
     *
     * @param  array<string, mixed>  $details  checked input from the payment form (never stored raw)
     */
    public function start(Booking $booking, Payment $payment, array $details = []): PaymentStart;

    /** Ask the provider whether this payment has been paid in full. */
    public function confirm(Payment $payment): bool;
}
