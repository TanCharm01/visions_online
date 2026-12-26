/*
 * CS442 Task 1.4 - AI Declaration
 * File: resources/js/app.js
 * AI Contribution: 65% AI-Assisted | 35% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the build entry file (font imports, Tailwind layers, Alpine note).
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the choice of self-hosted brand fonts and the front-end
 *     stack. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

// Alpine ships inside Livewire (loaded by @livewireScripts in every layout), with the
// focus, collapse and other first-party plugins. Starting a second copy here would
// make the two fight over the page, so this file does not import Alpine.

import './photo-shrink';
