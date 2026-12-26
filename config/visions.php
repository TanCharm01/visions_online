<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: config/visions.php
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the config array structure and its comments.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove every business value in it: prices, fees, commission,
 *     payment-hold time, locations around Oxon Hill, MD, and limits. I also reviewed, tested
 *     and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

/*
|--------------------------------------------------------------------------
| Visions Braid Bar: marketplace business rules
|--------------------------------------------------------------------------
|
| Everything the client may want to change lives here. Values marked
| "illustrative" come from the prototype and still need sign-off from
| the platform owner. Money is in cents (1 USD = 100 cents). The client
| runs the business from Oxon Hill, Maryland, and charges in US dollars.
|
*/

return [

    /*
    | Passwords for the seeded demo accounts. Locally they default to
    | "password". On a live server set both in .env: the seeder refuses
    | to run in production without them.
    */
    'demo' => [
        'password' => env('DEMO_PASSWORD'),
        'admin_password' => env('ADMIN_PASSWORD'),
    ],

    'brand' => [
        'name' => 'Visions Braid Bar',
        'tagline' => 'A marketplace connecting hair stylists with clients, at the studio or at your door.',
        'location' => 'Oxon Hill, Maryland',
        'instagram' => 'https://www.instagram.com/visionsbraidbar/',
        'facebook' => 'https://www.facebook.com/myvisionsbraidbar/',
        // Client decision: replace with the real platform contact details.
        'contact_email' => env('VISIONS_CONTACT_EMAIL', 'hello@visionsbraidbar.example'),
        'contact_phone' => env('VISIONS_CONTACT_PHONE', '(301) 555-0100'),
    ],

    'currency' => [
        'code' => 'USD',
        'symbol' => '$',
        'minor_units' => 100, // cents per dollar
    ],

    'pricing' => [
        // Illustrative: % of the total charged up front when the customer picks "Pay booking deposit".
        'deposit_percent' => (int) env('VISIONS_DEPOSIT_PERCENT', 30),
        // Illustrative: % of the service subtotal (service + length + add-ons), added to the total.
        'booking_fee_percent' => (int) env('VISIONS_BOOKING_FEE_PERCENT', 5),
        // Customers may choose deposit or pay in full (as in the prototype).
        'allow_pay_in_full' => true,
    ],

    'commission' => [
        // Client decision: platform commission for new providers. Admin can change it per provider.
        'default_percent' => (int) env('VISIONS_DEFAULT_COMMISSION', 15),
        'max_percent' => 50,
    ],

    'booking' => [
        // A start time is offered every N minutes, if the whole appointment fits before "last finish".
        // Set to 'duration' to step by the appointment length instead (back-to-back starts only).
        'slot_interval_minutes' => env('VISIONS_SLOT_INTERVAL', 60),
        // Granularity of the database double-booking lock (booking_slots rows).
        'slot_block_minutes' => 30,
        // How far ahead customers can book.
        'horizon_days' => 90,
        // Earliest bookable day, counted from today (1 = from tomorrow, as in the prototype).
        'min_days_ahead' => 1,
        // An unpaid booking releases its time after this many minutes. Going to Stripe's
        // payment page extends the hold to cover that page's 30-minute minimum life.
        'payment_hold_minutes' => 15,
        'reference_prefix' => 'VBB-',
    ],

    'payments' => [
        // 'simulated' for demos; 'stripe' with Stripe test or live keys.
        'gateway' => env('PAYMENT_GATEWAY', 'simulated'),
        // Ways to pay offered on the payment step. Cash App Pay is the US phone wallet
        // ("mobile money"); with Stripe, Apple Pay and Google Pay also appear under Card
        // when they are switched on in the Stripe Dashboard.
        'methods' => ['card', 'cashapp'],
    ],

    'catalogue' => [
        'categories' => ['Braids', 'Cornrows', 'Twists & Locs', 'Natural Hair', 'Updos & Styled'],
        // Client decision: the areas customers can filter by (Washington DC metro, around Oxon Hill).
        'areas' => ['Oxon Hill', 'National Harbor', 'Fort Washington', 'Temple Hills', 'Washington, DC', 'Alexandria'],
        // Illustrative: hair length options on every booking card (price in cents, extra time in minutes).
        'lengths' => [
            'shoulder' => ['label' => 'Shoulder', 'price' => 0, 'minutes' => 0],
            'mid-back' => ['label' => 'Mid-back', 'price' => 2500, 'minutes' => 30],
            'waist' => ['label' => 'Waist', 'price' => 5000, 'minutes' => 60],
            'knee' => ['label' => 'Knee', 'price' => 9000, 'minutes' => 90],
        ],
        'default_length' => 'mid-back',
    ],

    'uploads' => [
        // Swap to 's3' (and fill AWS_* in .env) to move portfolio photos to S3.
        'disk' => env('VISIONS_UPLOAD_DISK', 'uploads'),
        'max_kb' => 5120,
        // Largest whole upload the host accepts. When set, the browser shrinks photos to fit.
        'max_request_kb' => env('VISIONS_UPLOAD_REQUEST_KB'),
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        // Most photos a stylist can keep in her portfolio.
        'max_portfolio' => 24,
    ],

    'security' => [
        // Admins are signed out after this many idle minutes (everyone else: SESSION_LIFETIME).
        'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),
    ],

];
