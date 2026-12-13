<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/PriceCalculator.php
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the arithmetic in integer cents and the value object that returns the
 *     totals.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the pricing model: length options, add-ons, the house-call
 *     fee, the deposit due now and the platform commission, all from the client's real prices.
 *     I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Booking;

use App\Enums\BookingMode;
use App\Support\Money;

/**
 * Prices a quote exactly as the prototype does:
 *
 *   subtotal        = service + length surcharge + add-ons
 *   booking fee     = booking_fee_percent of the subtotal
 *   total           = subtotal + travel fee (house calls) + booking fee
 *   deposit         = deposit_percent of the total
 *   commission      = stylist's commission rate of the subtotal
 *   stylist earns   = subtotal - commission + travel fee
 */
class PriceCalculator
{
    public function price(Quote $quote): PriceBreakdown
    {
        $lengthPrice = (int) $quote->lengthOption()['price'];
        $addonsPrice = (int) $quote->addons->sum('price');
        $subtotal = $quote->service->price + $lengthPrice + $addonsPrice;

        $travel = $quote->mode === BookingMode::HouseCall ? (int) $quote->stylist->travel_fee : 0;
        $bookingFee = Money::percent($subtotal, (int) config('visions.pricing.booking_fee_percent'));
        $total = $subtotal + $travel + $bookingFee;

        $rate = (float) $quote->stylist->commission_rate;
        $commission = Money::percent($subtotal, $rate);

        return new PriceBreakdown(
            servicePrice: $quote->service->price,
            lengthPrice: $lengthPrice,
            addonsPrice: $addonsPrice,
            subtotal: $subtotal,
            travelFee: $travel,
            bookingFee: $bookingFee,
            total: $total,
            deposit: Money::percent($total, (int) config('visions.pricing.deposit_percent')),
            commissionRate: $rate,
            commission: $commission,
            stylistEarnings: $subtotal - $commission + $travel,
        );
    }
}
