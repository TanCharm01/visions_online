<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/StripeWebhookController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the webhook endpoint that verifies the signature and marks payments
 *     as paid.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the requirement that payment is confirmed by the server and
 *     never trusted from the browser, and the Stripe test-mode set-up. I also reviewed, tested
 *     and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\PaymentService;
use App\Payments\StripeCheckoutGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Stripe calls this when a Checkout Session finishes, even if the customer closes the
 * tab before coming back. The signature must check out; the amount and our payment id
 * are checked again before anything is marked paid.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeCheckoutGateway $stripe, PaymentService $payments): Response
    {
        $event = $stripe->verifyWebhook($request->getContent(), $request->header('Stripe-Signature'));
        if (! $event) {
            return response('Invalid signature', 400);
        }

        $session = $event['data']['object'] ?? [];
        $payment = Payment::where('gateway', 'stripe')->where('reference', $session['id'] ?? '')->first();
        if (! $payment) {
            return response('Ignored', 200); // not one of ours (or another event type)
        }

        match ($event['type'] ?? '') {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $stripe->sessionPays($session, $payment)
                ? $payments->markPaid($payment, ['confirmed_by' => 'webhook', 'event' => $event['id'] ?? null])
                : null,
            'checkout.session.expired', 'checkout.session.async_payment_failed' => $payments->markFailed($payment, ['event' => $event['type']]),
            default => null,
        };

        return response('OK', 200);
    }
}
