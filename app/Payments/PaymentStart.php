<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Payments/PaymentStart.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the gateway interface, value object and simulated gateway.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the design that lets the site switch between a simulated
 *     gateway and Stripe through PAYMENT_GATEWAY. I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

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
