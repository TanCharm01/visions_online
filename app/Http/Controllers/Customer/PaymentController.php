<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Customer/PaymentController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the payment page, the store() action and the Stripe return handler.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the decision to use Stripe Checkout with card and Cash App
 *     Pay, and the repeat-payment and expired-hold cases found in testing. I also reviewed,
 *     tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Customer;

use App\Booking\SlotUnavailable;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\PayBookingRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\PaymentFailed;
use App\Payments\PaymentService;
use App\Payments\StripeCheckoutGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /** Checkout step 2: deposit or full, then card or Cash App Pay. */
    public function create(Booking $booking, PaymentService $payments): View|RedirectResponse
    {
        Gate::authorize('view', $booking);

        if (! $booking->isAwaitingPayment()) {
            return redirect()->route('bookings.show', $booking);
        }
        if ($booking->expires_at?->isPast()) {
            return $this->holdEnded($booking);
        }

        $booking->load(['stylist', 'addons']);

        return view('payments.create', [
            'booking' => $booking,
            'deposit' => $payments->deposit($booking),
            'gateway' => $payments->gateway()->name(),
            'methods' => array_intersect_key(Payment::METHODS, array_flip(config('visions.payments.methods'))),
        ]);
    }

    public function store(PayBookingRequest $request, Booking $booking, PaymentService $payments): RedirectResponse
    {
        if (! $booking->isAwaitingPayment()) {
            return $this->notAwaitingPayment($booking);
        }

        try {
            $start = $payments->begin($booking, $request->input('option'), $request->input('method'), $request->safe()->only(['card_number', 'cashtag']));
        } catch (SlotUnavailable) {
            return $this->notAwaitingPayment($booking->fresh());
        } catch (PaymentFailed $e) {
            return back()->withInput($request->only(['option', 'method']))->with('payment_error', $e->getMessage());
        }

        if ($start->redirectUrl) {
            return redirect()->away($start->redirectUrl); // Stripe's hosted payment page
        }

        return redirect()->route('bookings.show', $booking)->with('status', 'Payment received. Your request is with the stylist.');
    }

    /** Back from Stripe Checkout: check the session with Stripe before trusting it. */
    public function stripeReturn(Request $request, StripeCheckoutGateway $stripe, PaymentService $payments): RedirectResponse
    {
        $payment = Payment::where('gateway', 'stripe')
            ->where('reference', (string) $request->query('session_id'))
            ->with('booking')
            ->firstOrFail();
        Gate::authorize('view', $payment->booking);

        if (! $payment->isSuccessful()) {
            try {
                $paid = $stripe->confirm($payment);
            } catch (PaymentFailed $e) {
                return redirect()->route('payments.create', $payment->booking)->with('payment_error', $e->getMessage());
            }

            if (! $paid) {
                return redirect()->route('payments.create', $payment->booking)
                    ->with('payment_error', 'The payment was not completed. You can try again.');
            }

            $payments->markPaid($payment, ['confirmed_by' => 'return']);
        }

        return redirect()->route('bookings.show', $payment->booking)->with('status', 'Payment received. Your request is with the stylist.');
    }

    /** Paid already (a second click, or Back then Pay again), or the hold has gone. */
    private function notAwaitingPayment(Booking $booking): RedirectResponse
    {
        if ($booking->payment_status !== PaymentStatus::Unpaid) {
            return redirect()->route('bookings.show', $booking)->with('status', 'This booking is already paid. Nothing more was charged.');
        }

        return $this->holdEnded($booking);
    }

    private function holdEnded(Booking $booking): RedirectResponse
    {
        return redirect()->route('stylists.show', ['stylist' => $booking->stylist, 'tab' => 'availability'])
            ->with('status', 'Your hold on that time ended before payment. Please pick a time again.');
    }
}
