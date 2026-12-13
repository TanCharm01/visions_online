<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/InvalidBookingAction.php
 * AI Contribution: 75% AI-Assisted | 25% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the small exception class and its message.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove when this error is raised and the plain-English wording
 *     customers see. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Booking;

use RuntimeException;

/** A status change that is not allowed in the booking's current state. The message is shown to the user. */
class InvalidBookingAction extends RuntimeException {}
