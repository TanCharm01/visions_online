<?php

namespace App\Payments;

/** What happened when a payment was started: paid already, or the customer must go to $redirectUrl. */
final class PaymentStart
{
    /** @param  array<string, mixed>  $payload  safe to store (no card data) */
    public function __construct(
        public readonly bool $paid,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $reference = null,
        public readonly array $payload = [],
        public readonly ?int $holdMinutes = null,
    ) {}
}
