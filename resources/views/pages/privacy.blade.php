{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/pages/privacy.blade.php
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
{{-- Privacy notice: what the marketplace actually collects and does with it. Client to review the wording. --}}
@php($brand = config('visions.brand'))
<x-layouts.store title="Privacy notice">
    <main class="wrap" style="max-width:820px">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>Privacy</span></div>
            <h1>Privacy notice</h1>
            <p class="muted" style="margin-top:12px">Last updated 12 December 2026. {{ $brand['name'] }}, {{ $brand['location'] }}, runs this marketplace and is responsible for your information.</p>
        </div>

        <div class="panel prose">
            <h3>What we collect</h3>
            <ul>
                <li><b>Your account:</b> name, email, phone number and, if you save one, an address for house calls. Your password is stored only as a one-way hash.</li>
                <li><b>Your bookings:</b> the stylist, service, date and time, where it happens (and the address and access notes for a house call), the price and what you have paid.</li>
                <li><b>Reviews</b> you write, shown with your first name and last initial.</li>
                <li><b>Stylist applications:</b> business details, contact details, a short bio and any photos you upload.</li>
                <li><b>Security records:</b> sign-ins, failed sign-ins and account changes, with the time and IP address, to protect accounts.</li>
            </ul>

            <h3>How it is used</h3>
            <ul>
                <li>To make and manage bookings. Your stylist sees your name, phone, email and, for house calls, the address and notes, once you have paid.</li>
                <li>To send emails about your bookings and account (confirmations, changes, security notices). We do not send marketing emails.</li>
                <li>To pay stylists and keep accounting records.</li>
                <li>To keep the site secure and stop misuse.</li>
            </ul>

            <h3>Payments</h3>
            <p>Card and Cash App Pay payments are handled by Stripe on Stripe's own payment page. Your card details go to Stripe, not to us; we only receive whether the payment succeeded and the amount.</p>

            <h3>Cookies</h3>
            <p>We use only the cookies the site needs to work: one keeps your visit signed in, one protects forms against forged requests, and, only if you tick "Remember me" when logging in, one keeps you signed in on that device. There are no analytics, advertising or tracking cookies.</p>

            <h3>Who it is shared with</h3>
            <p>Only the stylist you book (as above) and Stripe (for payments). We do not sell your information.</p>

            <h3>How long it is kept</h3>
            <p>While your account is open. Booking and payment records are kept for accounting. Security records are kept for one year.</p>

            <h3>Your choices</h3>
            <ul>
                <li>See and correct your details at any time: clients on the Profile tab of their account, stylists under My profile and Password &amp; security in their dashboard.</li>
                <li>Clients can delete their account from the Profile tab. Your personal details are removed; booking amounts and dates stay in the records without your name.</li>
                <li>Sign out of every other device at any time.</li>
                <li>Questions or requests: <a class="link" href="mailto:{{ $brand['contact_email'] }}">{{ $brand['contact_email'] }}</a>.</li>
            </ul>
        </div>
    </main>
</x-layouts.store>
