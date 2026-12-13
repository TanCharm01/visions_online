<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Enums/BookingStatus.php
 * AI Contribution: 75% AI-Assisted | 25% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the PHP backed enum, with its label() and badge-class helpers.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the set of states and roles, what each one means for the
 *     business, and the wording on the badges. I also reviewed, tested and debugged this file
 *     by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Enums;

/** Decision D1: Declined is kept apart from Cancelled. */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Declined = 'declined';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tag colour class from the prototype: g green, b blue, o orange, r red. */
    public function tagClass(): string
    {
        return match ($this) {
            self::Confirmed => 'g',
            self::Completed => 'b',
            self::Pending => 'o',
            self::Cancelled, self::Declined => 'r',
        };
    }

    /** Statuses that still hold the stylist's time. */
    public static function holding(): array
    {
        return [self::Pending, self::Confirmed];
    }
}
