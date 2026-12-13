<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Payments/StripeCheckoutGateway.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Stripe Checkout API calls, session checks and webhook signature
 *     verification.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the choice of Stripe with card and Cash App Pay, the test-
 *     key set-up and the payment-method fix after testing. I also reviewed, tested and
 *     debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Payments;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout through Stripe's REST API (no SDK needed).
 *
 * 1. start(): create a Checkout Session for the amount due and send the customer to
 *    Stripe's hosted page. Card details are typed on Stripe's page, never on ours (PCI).
 * 2. The customer comes back to /payments/stripe/return; confirm() asks Stripe for the
 *    session and checks status, amount, currency and our payment id before marking it paid.
 * 3. Stripe also calls /webhooks/stripe (checkout.session.completed and friends). The
 *    signature is checked with the webhook secret, so a forged call cannot mark a booking paid.
 */
class StripeCheckoutGateway implements PaymentGateway
{
    /** Stripe Checkout Sessions must stay open at least 30 minutes. */
    public const SESSION_MINUTES = 31;

    public function name(): string
    {
        return 'stripe';
    }

    public function start(Booking $booking, Payment $payment, array $details = []): PaymentStart
    {
        $session = $this->call(fn () => $this->http()->asForm()->post('/checkout/sessions', [
            'mode' => 'payment',
            'allowed_payment_method_types' => [$payment->method === 'cashapp' ? 'cashapp' : 'card'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->currency),
                    'unit_amount' => $payment->amount,
                    'product_data' => [
                        'name' => $booking->service_name.' with '.$booking->stylist->business_name,
                        'description' => ($booking->payment_option === 'full' ? 'Paid in full' : 'Booking deposit')
                            .' · '.$booking->starts_at->format('D j M Y, g:i a').' · '.$booking->reference,
                    ],
                ],
            ]],
            'customer_email' => $booking->contact_email,
            'client_reference_id' => $booking->reference,
            'metadata' => ['booking' => $booking->reference, 'payment' => (string) $payment->id],
            'payment_intent_data' => ['metadata' => ['booking' => $booking->reference, 'payment' => (string) $payment->id]],
            'success_url' => route('payments.stripe.return').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payments.create', $booking),
            'expires_at' => Date::now()->addMinutes(self::SESSION_MINUTES)->getTimestamp(),
        ]));

        return new PaymentStart(
            paid: false,
            redirectUrl: $session['url'],
            reference: $session['id'],
            payload: $this->safe($session),
            holdMinutes: self::SESSION_MINUTES + 2,
        );
    }

    public function confirm(Payment $payment): bool
    {
        $session = $this->call(fn () => $this->http()->get('/checkout/sessions/'.urlencode($payment->reference)));

        return $this->sessionPays($session, $payment);
    }

    /** A Checkout Session pays this payment: paid, right amount and currency, and it is ours. */
    public function sessionPays(array $session, Payment $payment): bool
    {
        return ($session['id'] ?? null) === $payment->reference
            && ($session['payment_status'] ?? null) === 'paid'
            && (int) ($session['amount_total'] ?? -1) === $payment->amount
            && strtolower($session['currency'] ?? '') === strtolower($payment->currency)
            && (string) ($session['metadata']['payment'] ?? '') === (string) $payment->id;
    }

    /**
     * Check a webhook's Stripe-Signature header and return the event, or null if forged or stale.
     * Stripe signs "{timestamp}.{raw body}" with HMAC-SHA256 using the endpoint's secret.
     */
    public function verifyWebhook(string $payload, ?string $header, int $toleranceSeconds = 300): ?array
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '' || ! $header) {
            return null;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || abs(Date::now()->getTimestamp() - $timestamp) > $toleranceSeconds) {
            return null;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return json_decode($payload, true) ?: null;
            }
        }

        return null;
    }

    private function http(): PendingRequest
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            throw new PaymentFailed('Card payments are not set up yet. Please try again later.');
        }

        return Http::baseUrl(config('services.stripe.api'))
            ->withBasicAuth($secret, '')
            ->acceptJson()
            ->timeout(15)
            ->retry(2, 300, throw: false);
    }

    private function call(callable $request): array
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new PaymentFailed('We could not reach the payment provider. Please try again.');
        }

        if ($response->failed()) {
            // Log Stripe's error message only (it never contains card data).
            Log::warning('Stripe request failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new PaymentFailed('The payment provider could not start the payment. Please try again.');
        }

        return $response->json();
    }

    /** Keep only what is useful later; Stripe's session has no card numbers but is long. */
    private function safe(array $session): array
    {
        return array_intersect_key($session, array_flip(['id', 'status', 'payment_status', 'amount_total', 'currency', 'payment_intent', 'expires_at']));
    }
}
