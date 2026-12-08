<?php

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
