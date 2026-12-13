{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/pages/terms.blade.php
    AI Contribution: 55% AI-Assisted | 45% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade page structure and layout markup.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
        and repeat payments, weak password rules, unguarded uploads, and settings that only
        worked on localhost, not on the school server). I found these by auditing and stress-
        testing the site, and they were fixed in the security-hardening and stress-test commits.

    Independent Contribution:
      - What: I specified and drove the business content: the client's onboarding offer, the
        privacy policy and terms wording, and the cancellation policy. I also reviewed, tested
        and debugged this file by hand before each commit.
      - Why: these decisions affect real customers' money, accounts and data, so they had to
        come from me (client alignment, security hardening and production reliability), not from
        a generated default.
--}}
{{-- Terms of use, booking and cancellation, as the marketplace actually works. Client to review the wording. --}}
@php($brand = config('visions.brand'))
@php($pricing = config('visions.pricing'))
<x-layouts.store title="Terms of use">
    <main class="wrap" style="max-width:820px">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>Terms</span></div>
            <h1>Terms of use</h1>
            <p class="muted" style="margin-top:12px">Last updated 12 December 2026. These terms apply to booking through the {{ $brand['name'] }} marketplace.</p>
        </div>

        <div class="panel prose">
            <h3>The marketplace</h3>
            <p>{{ $brand['name'] }} connects clients with independent hair stylists. Each stylist sets their own services, prices, hours and travel fee. Visions takes the booking and the payment and pays the stylist after the appointment.</p>

            <h3>Prices</h3>
            <p>Every price is in US dollars. Before you pay you see the full breakdown: the service, hair length, add-ons, any house-call travel fee and a {{ $pricing['booking_fee_percent'] }}% booking fee. The total you see is the total you are charged.</p>

            <h3>Booking and paying</h3>
            <ul>
                <li>Your time is held for {{ config('visions.booking.payment_hold_minutes') }} minutes while you pay. If payment isn't finished, the time is released.</li>
                <li>You pay a {{ $pricing['deposit_percent'] }}% deposit now and the rest to your stylist on the day@if ($pricing['allow_pay_in_full'] ?? false), or the full amount now@endif.</li>
                <li>After you pay, the stylist accepts or declines your request. You are emailed either way.</li>
            </ul>

            <h3 id="cancelling">Cancellation policy and refunds</h3>
            <ul>
                <li>You can cancel from your account, or from the booking's own page, at any time before the appointment starts. There is no cancellation fee: everything you paid through Visions is refunded.</li>
                <li>If the stylist declines your request or cancels, everything you paid is refunded.</li>
                <li>Once an appointment has started it can't be cancelled online; contact us instead.</li>
                <li>You and the stylist are both emailed when a booking is cancelled.</li>
                <li>Refunds are issued by the Visions team to the card or Cash App account you paid with. Your booking page shows the amount due back, then "refunded" once it is sent.</li>
            </ul>

            <h3>Reviews</h3>
            <p>Only clients whose appointment was completed can review it, once. Reviews must be honest and about the visit.</p>

            <h3>Stylists</h3>
            <p>Stylists join by application and are approved by the Visions team. Visions keeps a commission on each completed booking, shown in the stylist dashboard, and pays out the rest.</p>

            <h3>Your account</h3>
            <p>Keep your password private. You can change it, sign out other devices or delete your account from your account page. See the <a class="link" href="{{ route('privacy') }}">privacy notice</a> for how your information is used.</p>

            <h3>Contact</h3>
            <p><a class="link" href="mailto:{{ $brand['contact_email'] }}">{{ $brand['contact_email'] }}</a> · {{ $brand['contact_phone'] }}</p>
        </div>
    </main>
</x-layouts.store>
