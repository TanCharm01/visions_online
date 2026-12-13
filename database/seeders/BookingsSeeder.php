<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: database/seeders/BookingsSeeder.php
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the seeder code that inserts the records.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the seed data: stylists, services, prices, hours, reviews
 *     and demo accounts based on the real client, and the demo passwords taken from .env. I
 *     also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace Database\Seeders;

use App\Booking\BookingService;
use App\Booking\PriceCalculator;
use App\Booking\Quote;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Stylist;
use App\Models\User;
use App\Models\WeeklyHour;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * The prototype's sample bookings, dated relative to today: Ama Mensah's pending,
 * confirmed and completed bookings, and a few more requests for Naa's dashboard.
 * Future bookings claim their time, so the calendars show them as taken.
 */
class BookingsSeeder extends Seeder
{
    /** [ref, customer, stylist, service, mode, address, days from today, time, status, payment] */
    private const BOOKINGS = [
        ['VBB-21418', 'ama', 'naa', 'Knotless Braids', 'studio', null, 9, '10:00', 'pending', 'deposit_paid'],
        ['VBB-21402', 'ama', 'kukua', 'Passion Twists', 'house_call', ['4810 Palmer Road', 'Oxon Hill'], 14, '10:00', 'confirmed', 'deposit_paid'],
        ['VBB-20988', 'ama', 'esi', 'Fulani Braids', 'studio', null, -40, '10:00', 'completed', 'paid_in_full'],
        ['VBB-21431', 'selina', 'naa', 'Boho Braids', 'house_call', ['220 Waterfront Street', 'National Harbor'], 3, '09:00', 'pending', 'deposit_paid'],
        ['VBB-21425', 'mavis', 'naa', 'Box Braids', 'studio', null, 5, '11:00', 'confirmed', 'paid_in_full'],
        ['VBB-21390', 'akosua', 'naa', 'Passion Twists', 'studio', null, -6, '10:00', 'completed', 'paid_in_full'],
        ['VBB-21377', 'adwoa', 'naa', 'Knotless Braids', 'studio', null, -12, '09:00', 'completed', 'paid_in_full'],
    ];

    public function run(PriceCalculator $prices, BookingService $service): void
    {
        Booking::whereIn('reference', array_column(self::BOOKINGS, 0))->delete();

        foreach (self::BOOKINGS as [$ref, $customer, $handle, $serviceName, $mode, $address, $days, $time, $status, $payment]) {
            $customer = User::where('email', "{$customer}@visions.test")->firstOrFail();
            $stylist = Stylist::whereHas('user', fn ($q) => $q->where('email', "{$handle}@visions.test"))
                ->with(['activeServices.addons', 'weeklyHours'])->firstOrFail();
            $svc = $stylist->activeServices->firstWhere('name', $serviceName) ?? $stylist->activeServices->first();

            [$date, $time] = $this->workingSlot($stylist, CarbonImmutable::today()->addDays($days), $time, $days > 0);

            $quote = Quote::fromInput($stylist, [
                'service' => $svc->id, 'length' => 'mid-back', 'mode' => $mode,
                'date' => $date->toDateString(), 'time' => $time,
            ]);
            $price = $prices->price($quote);
            $option = $payment === 'paid_in_full' ? 'full' : 'deposit';
            $paid = $price->dueNow($option);

            $booking = new Booking;
            $booking->forceFill([
                'reference' => $ref,
                'customer_id' => $customer->id,
                'stylist_id' => $stylist->id,
                'service_id' => $svc->id,
                'service_name' => $svc->name,
                'length_key' => 'mid-back',
                'length_label' => 'Mid-back',
                'starts_at' => $quote->startsAt,
                'ends_at' => $quote->endsAt(),
                'duration_min' => $quote->minutes(),
                'mode' => $mode,
                'address_line' => $address[0] ?? null,
                'address_area' => $address[1] ?? null,
                'contact_name' => $customer->name,
                'contact_email' => $customer->email,
                'contact_phone' => $customer->phone,
                'subtotal' => $price->subtotal,
                'travel_fee' => $price->travelFee,
                'booking_fee' => $price->bookingFee,
                'total' => $price->total,
                'commission_rate' => $price->commissionRate,
                'commission_amount' => $price->commission,
                'stylist_earnings' => $price->stylistEarnings,
                'payment_option' => $option,
                'amount_due_now' => $paid,
                'amount_paid' => $paid,
                'payment_status' => PaymentStatus::from($payment),
                'status' => BookingStatus::from($status),
                'confirmed_at' => $status !== 'pending' ? $quote->startsAt->subDays(2) : null,
                'completed_at' => $status === 'completed' ? $quote->endsAt() : null,
                'created_at' => min(CarbonImmutable::now(), $quote->startsAt->subDays(5)),
            ])->save();

            if ($days > 0) {
                $service->claimSlots($booking);
            }
        }
    }

    /** Move to the nearest working day (forwards for future bookings) and inside working hours. */
    private function workingSlot(Stylist $stylist, CarbonImmutable $day, string $time, bool $forwards): array
    {
        for ($i = 0; $i < 7 && ! $stylist->weeklyHours->firstWhere('weekday', $day->dayOfWeek); $i++) {
            $day = $forwards ? $day->addDay() : $day->subDay();
        }

        $hours = $stylist->weeklyHours->firstWhere('weekday', $day->dayOfWeek);
        if ($hours && WeeklyHour::toMinutes($time) < $hours->startMinutes()) {
            $time = substr($hours->start_time, 0, 5);
        }

        return [$day, $time];
    }
}
