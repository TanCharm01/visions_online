<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Payments/PaymentService.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated PaymentService: begin(), beginLocked(), markPaid(), markFailed() and
 *     the deposit calculation.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the deposit and payment rules, and the repeat-payment and
 *     race-condition cases I found in stress testing. I also reviewed, tested and debugged
 *     this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Payments;

use App\Booking\BookingService;
use App\Booking\SlotUnavailable;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\BookingRequested;
use App\Notifications\PaymentReceived;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * The payment step of a booking: choose deposit or full, start the payment with the
 * configured gateway, and mark the booking paid exactly once, however many times the
 * return page and the webhook report the same payment.
 */
class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private BookingService $bookings,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }

    /**
     * @param  'deposit'|'full'  $option
     * @param  array<string, mixed>  $details  checked payment form input
     *
     * @throws SlotUnavailable when the hold has run out and the time was released
     * @throws PaymentFailed
     */
    public function begin(Booking $booking, string $option, string $method, array $details = []): PaymentStart
    {
        // One payment attempt per booking at a time: a double click or two open tabs
        // can't both charge. The second waits briefly, then sees the booking is paid.
        $lock = Cache::lock('pay-booking-'.$booking->id, 60);
        try {
            $lock->block(15);
        } catch (LockTimeoutException) {
            throw new PaymentFailed('A payment for this booking is already being processed. Please wait a moment and check your booking.');
        }

        try {
            return $this->beginLocked($booking, $option, $method, $details);
        } finally {
            $lock->release();
        }
    }

    private function beginLocked(Booking $booking, string $option, string $method, array $details): PaymentStart
    {
        $this->bookings->releaseExpiredHolds($booking->stylist);
        $booking->refresh();
        if (! $booking->isAwaitingPayment()) {
            throw new SlotUnavailable('Your hold on this time has ended. Please pick a time again.');
        }

        $due = $option === 'full' ? $booking->total : $this->deposit($booking);

        $payment = DB::transaction(function () use ($booking, $option, $method, $due) {
            $booking->forceFill(['payment_option' => $option, 'amount_due_now' => $due])->save();

            $payment = new Payment;
            $payment->forceFill([
                'booking_id' => $booking->id,
                'gateway' => $this->gateway->name(),
                'method' => $method,
                'reference' => 'PAY-'.Str::upper(Str::random(12)),
                'amount' => $due,
                'currency' => config('visions.currency.code'),
                'status' => Payment::PENDING,
            ])->save();

            return $payment;
        });

        try {
            $start = $this->gateway->start($booking, $payment, $details);
        } catch (PaymentFailed $e) {
            $payment->forceFill(['status' => Payment::FAILED, 'gateway_payload' => ['error' => $e->getMessage()]])->save();
            \App\Support\SecurityLog::record('payment_failed', 'failure', ['payment_id' => $payment->id, 'booking_id' => $booking->id, 'gateway' => $payment->gateway, 'reason' => $e->getMessage()]);
            throw $e;
        }

        $payment->forceFill([
            'reference' => $start->reference ?? $payment->reference,
            'gateway_payload' => $start->payload,
        ])->save();

        // Keep the time held while the customer is on the provider's page.
        if ($start->holdMinutes) {
            $booking->forceFill(['expires_at' => Date::now()->addMinutes($start->holdMinutes)])->save();
        }

        if ($start->paid) {
            $this->markPaid($payment);
        }

        return $start;
    }

    /** Record a successful payment. Safe to call more than once for the same payment. */
    public function markPaid(Payment $payment, array $payload = []): Booking
    {
        $notify = false;

        $booking = DB::transaction(function () use ($payment, $payload, &$notify) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();

            if ($payment->isSuccessful()) {
                return $booking; // already recorded (return page and webhook both report it)
            }

            $payment->forceFill([
                'status' => Payment::SUCCESS,
                'paid_at' => Date::now(),
                'gateway_payload' => array_merge($payment->gateway_payload ?? [], $payload),
            ])->save();

            $paid = $booking->amount_paid + $payment->amount;
            $booking->forceFill([
                'amount_paid' => $paid,
                'payment_status' => $paid >= $booking->total ? PaymentStatus::PaidInFull : PaymentStatus::DepositPaid,
                'expires_at' => null,
            ]);

            // Paid after the hold ran out: take the time back if it is still free.
            if ($booking->status === BookingStatus::Cancelled && $booking->slots()->doesntExist()) {
                $this->reclaim($booking);
            }

            $booking->save();
            $notify = $booking->status === BookingStatus::Pending;

            return $booking;
        });

        if ($notify) {
            $booking->load('stylist.user');
            $booking->stylist->user?->notify(new BookingRequested($booking));
            Notification::route('mail', $booking->contact_email)->notify(new PaymentReceived($booking, $payment->fresh()));
        }

        return $booking;
    }

    public function markFailed(Payment $payment, array $payload = []): void
    {
        \App\Support\SecurityLog::record('payment_failed', 'failure', ['payment_id' => $payment->id, 'booking_id' => $payment->booking_id, 'gateway' => $payment->gateway, 'reason' => $payload['event'] ?? null]);

        if ($payment->status === Payment::PENDING) {
            $payment->forceFill([
                'status' => Payment::FAILED,
                'gateway_payload' => array_merge($payment->gateway_payload ?? [], $payload),
            ])->save();
        }
    }

    public function deposit(Booking $booking): int
    {
        return (int) round($booking->total * (int) config('visions.pricing.deposit_percent') / 100);
    }

    private function reclaim(Booking $booking): void
    {
        try {
            DB::transaction(function () use ($booking) {
                $this->bookings->claimSlots($booking);
            });
            $booking->forceFill(['status' => BookingStatus::Pending, 'cancel_reason' => null, 'cancelled_at' => null]);
        } catch (UniqueConstraintViolationException) {
            // Someone else booked the time meanwhile. The money is recorded; the admin refunds it.
            $booking->forceFill(['cancel_reason' => 'Paid after the hold ended and the time was taken. Refund due.']);
        }
    }
}
