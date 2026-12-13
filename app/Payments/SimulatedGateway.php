<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Payments/SimulatedGateway.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the gateway interface, value object and simulated gateway.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the design that lets the site switch between a simulated
 *     gateway and Stripe through PAYMENT_GATEWAY. I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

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
