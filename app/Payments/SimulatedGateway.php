<?php

namespace App\Payments;

use App\Models\Booking;
use App\Models\Payment;

/**
 * Demo payments: no money moves. The payment form is still validated (see
 * PayBookingRequest) so the flow looks real, but card numbers are never stored,
 * logged or flashed back to the form; only the last four digits are kept.
 */
class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function start(Booking $booking, Payment $payment, array $details = []): PaymentStart
    {
        $payload = ['simulated' => true, 'method' => $payment->method];

        if ($payment->method === 'card') {
            $payload['card_last4'] = substr(preg_replace('/\D/', '', (string) ($details['card_number'] ?? '')), -4);
        } else {
            $payload['cashtag'] = $details['cashtag'] ?? null;
        }

        return new PaymentStart(paid: true, payload: $payload);
    }

    public function confirm(Payment $payment): bool
    {
        return $payment->isSuccessful();
    }
}
