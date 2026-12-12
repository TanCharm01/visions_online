<?php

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
