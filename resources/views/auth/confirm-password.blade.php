{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/auth/confirm-password.blade.php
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
<x-layouts.auth title="Confirm your password" eyebrow="Secure area" art="knotless">
    <p class="muted">Please confirm your password before continuing.</p>
    <form method="POST" action="{{ route('password.confirm') }}" style="display:grid;gap:20px" novalidate>
        @csrf
        <div class="fg">
            <label for="cp">Password</label>
            <x-password-field>
                <input id="cp" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password') err @enderror" autocomplete="current-password" required autofocus @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            </x-password-field>
            <x-field-error for="password" />
        </div>
        <button class="btn" type="submit">Confirm</button>
    </form>
</x-layouts.auth>
