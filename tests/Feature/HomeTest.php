<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/HomeTest.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code: set-up with factories, HTTP calls and assertions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the scenarios this file must prove (what each page and rule
 *     has to do for the client). I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

test('home page renders with the brand and search', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Your stylist.', false)
        ->assertSee('Find stylists')
        ->assertSee('Booked in four steps.');
});
