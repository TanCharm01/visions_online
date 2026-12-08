<?php

namespace App\Booking;

/** Every amount of a quote, in pesewas. */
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
