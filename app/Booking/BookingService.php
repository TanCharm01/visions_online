<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/BookingService.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated BookingService: create(), claimSlots() using the booking_slots unique
 *     lock, cancel(), releaseExpiredHolds() and newReference().
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the double-booking rule, the unpaid payment-hold window, the
 *     reference format, and the duplicate-request cases I found in stress testing. I also
 *     reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Booking;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Stylist;
use App\Models\User;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Creates and cancels bookings, and holds or frees the stylist's time.
 *
 * Double-booking is stopped by the database, not by a check-then-insert race:
 * a booking inserts one booking_slots row per 30-minute block it covers, inside the
 * same transaction as the booking. UNIQUE(stylist_id, slot_at) makes a second booking
 * that touches any of those blocks fail, and the whole transaction rolls back.
 */
class BookingService
{
    public function __construct(
        private SlotGenerator $slots,
        private PriceCalculator $prices,
    ) {}

    /**
     * @param  array{contact_name: string, contact_email: string, contact_phone: string, address_line?: ?string, address_area?: ?string, access_notes?: ?string, payment_option?: string}  $details
     *
     * @throws SlotUnavailable
     */
    public function create(User $customer, Quote $quote, array $details): Booking
    {
        if (! $quote->startsAt) {
            throw new InvalidArgumentException('A booking needs a start time.');
        }

        try {
            return DB::transaction(function () use ($customer, $quote, $details) {
                $stylist = $quote->stylist;
                $this->releaseExpiredHolds($stylist);

                // Working day, not blocked, inside the window, whole service fits, and no overlap.
                $stylist->load(['weeklyHours', 'blockedDates']);
                $open = $this->slots->startTimes($stylist, $quote->startsAt, $quote->minutes());
                if (! in_array($quote->startsAt->format('H:i'), $open, true)) {
                    throw new SlotUnavailable;
                }

                $price = $this->prices->price($quote);
                $option = ($details['payment_option'] ?? 'deposit') === 'full' ? 'full' : 'deposit';
                $length = $quote->lengthOption();

                $booking = new Booking;
                $booking->forceFill([
                    'reference' => $this->newReference(),
                    'customer_id' => $customer->id,
                    'stylist_id' => $stylist->id,
                    'service_id' => $quote->service->id,
                    'service_name' => $quote->service->name,
                    'length_key' => $quote->length,
                    'length_label' => $length['label'],
                    'starts_at' => $quote->startsAt,
                    'ends_at' => $quote->endsAt(),
                    'duration_min' => $quote->minutes(),
                    'mode' => $quote->mode,
                    'address_line' => $quote->mode->value === 'house_call' ? ($details['address_line'] ?? null) : null,
                    'address_area' => $quote->mode->value === 'house_call' ? ($details['address_area'] ?? null) : null,
                    'access_notes' => $quote->mode->value === 'house_call' ? ($details['access_notes'] ?? null) : null,
                    'contact_name' => $details['contact_name'],
                    'contact_email' => $details['contact_email'],
                    'contact_phone' => $details['contact_phone'],
                    'subtotal' => $price->subtotal,
                    'travel_fee' => $price->travelFee,
                    'booking_fee' => $price->bookingFee,
                    'total' => $price->total,
                    'commission_rate' => $price->commissionRate,
                    'commission_amount' => $price->commission,
                    'stylist_earnings' => $price->stylistEarnings,
                    'payment_option' => $option,
                    'amount_due_now' => $price->dueNow($option),
                    'amount_paid' => 0,
                    'payment_status' => PaymentStatus::Unpaid,
                    'status' => BookingStatus::Pending,
                    'expires_at' => Date::now()->addMinutes((int) config('visions.booking.payment_hold_minutes')),
                ])->save();

                foreach ($quote->addons as $addon) {
                    $booking->addons()->create(['name' => $addon->name, 'price' => $addon->price]);
                }

                $this->claimSlots($booking);

                return $booking;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Another booking claimed one of the blocks between our check and our insert.
            if (str_contains($e->getMessage(), 'booking_slots')) {
                throw new SlotUnavailable;
            }
            throw $e;
        }
    }

    /** Insert one row per 30-minute block the booking covers. */
    public function claimSlots(Booking $booking): void
    {
        $block = (int) config('visions.booking.slot_block_minutes');
        $start = CarbonImmutable::parse($booking->starts_at);
        // Round the start down to a block boundary so every overlap shares a block.
        $from = $start->setTime($start->hour, intdiv($start->minute, $block) * $block);
        $end = CarbonImmutable::parse($booking->ends_at);

        $rows = [];
        for ($t = $from; $t->lt($end); $t = $t->addMinutes($block)) {
            $rows[] = ['booking_id' => $booking->id, 'stylist_id' => $booking->stylist_id, 'slot_at' => $t->format('Y-m-d H:i:s')];
        }

        DB::table('booking_slots')->insert($rows);
    }

    /** Cancel (or decline) a booking and free its time. */
    public function cancel(Booking $booking, string $reason, BookingStatus $as = BookingStatus::Cancelled): void
    {
        DB::transaction(function () use ($booking, $reason, $as) {
            $booking->forceFill([
                'status' => $as,
                'cancel_reason' => $reason,
                'cancelled_at' => Date::now(),
                'expires_at' => null,
            ])->save();

            $booking->slots()->delete();
        });
    }

    /** Unpaid bookings past their payment window give their time back. */
    public function releaseExpiredHolds(?Stylist $stylist = null): int
    {
        $expired = Booking::query()->expiredHolds()
            ->when($stylist, fn ($q) => $q->where('stylist_id', $stylist->id))
            ->get();

        foreach ($expired as $booking) {
            $this->cancel($booking, 'Payment was not completed in time.');
        }

        return $expired->count();
    }

    /** Unambiguous letters and digits (no 0/O, 1/I/L, U), so a reference is easy to read out. */
    public const REFERENCE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * "VBB-7K3QX9MD": 8 random characters, about 650 billion possibilities. The reference
     * is also the booking's address (/bookings/VBB-…), so it must not be guessable;
     * ownership is still checked on every request.
     */
    private function newReference(): string
    {
        $alphabet = self::REFERENCE_ALPHABET;
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $ref = config('visions.booking.reference_prefix').$code;
        } while (Booking::where('reference', $ref)->exists());

        return $ref;
    }
}
