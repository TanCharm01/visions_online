{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/auth/verify-email.blade.php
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
<x-layouts.auth title="Check your email" eyebrow="Verify your email" art="silk">
    <p class="muted">Thanks for signing up. Please confirm your email address with the link we just sent you. Didn't get it? We can send another.</p>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn" type="submit">Resend verification email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn ghost" type="submit">Log out</button>
        </form>
    </div>
</x-layouts.auth>
