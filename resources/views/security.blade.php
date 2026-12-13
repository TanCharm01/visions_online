{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/security.blade.php
    AI Contribution: 60% AI-Assisted | 40% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade form markup, error display and show/hide password
        behaviour.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
        and repeat payments, weak password rules, unguarded uploads, and settings that only
        worked on localhost, not on the school server). I found these by auditing and stress-
        testing the site, and they were fixed in the security-hardening and stress-test commits.

    Independent Contribution:
      - What: I specified and drove the account and payment security policy shown on this page
        (password rules, confirmations, wording) and the issues I found in testing. I also
        reviewed, tested and debugged this file by hand before each commit.
      - Why: these decisions affect real customers' money, accounts and data, so they had to
        come from me (client alignment, security hardening and production reliability), not from
        a generated default.
--}}
{{-- Password & security for stylists and admins (customers have this on their account page). --}}
<x-layouts.dashboard title="Password & security" :area="$area" active="security">
    <div class="adm-t">
        <div><h1>Password &amp; security</h1><p class="muted">Signed in as {{ auth()->user()->email }}.</p></div>
    </div>

    <div class="panel" style="max-width:760px">
        <h3>Change password</h3>
        <p class="muted" style="margin-bottom:14px">Changing your password signs out your other devices and sends a notice to your email.</p>
        <x-password-form />
    </div>

    <div class="panel" style="max-width:760px;margin-top:20px">
        <h3>Other devices</h3>
        <p class="muted" style="margin-bottom:14px">Signed in on a shared or lost device? End every other session; this one stays signed in.</p>
        <form method="POST" action="{{ route('sessions.others') }}">
            @csrf
            <button type="submit" class="btn ghost">Sign out other devices</button>
        </form>
    </div>
</x-layouts.dashboard>
