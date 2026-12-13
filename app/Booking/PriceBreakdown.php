<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/PriceBreakdown.php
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

/** Every amount of a quote, in cents. */
final class PriceBreakdown
{
    public function __construct(
        public readonly int $servicePrice,
        public readonly int $lengthPrice,
        public readonly int $addonsPrice,
        public readonly int $subtotal,
        public readonly int $travelFee,
        public readonly int $bookingFee,
        public readonly int $total,
        public readonly int $deposit,
        public readonly float $commissionRate,
        public readonly int $commission,
        public readonly int $stylistEarnings,
    ) {}

    public function dueNow(string $option): int
    {
        return $option === 'full' ? $this->total : $this->deposit;
    }

    /** What the platform keeps: commission plus booking fee. */
    public function platformRevenue(): int
    {
        return $this->commission + $this->bookingFee;
    }
}
