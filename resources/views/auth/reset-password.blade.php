{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/auth/reset-password.blade.php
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
<x-layouts.auth title="Choose a new password" eyebrow="Reset password" art="passion">
    <form method="POST" action="{{ route('password.store') }}" style="display:grid;gap:20px" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="fg">
            <label for="se">Email</label>
            <input id="se" name="email" type="email" class="in @error('email') err @enderror" autocomplete="email" value="{{ old('email', $request->email) }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error for="email" />
        </div>
        <div class="row2">
            <div class="fg">
                <label for="sp">New password</label>
                <x-password-field>
                    <input id="sp" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password') err @enderror" autocomplete="new-password" required aria-describedby="sp-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                </x-password-field>
                <x-password-rules id="sp-hint" />
                <x-field-error for="password" />
            </div>
            <div class="fg">
                <label for="sp2">Confirm password</label>
                <x-password-field>
                    <input id="sp2" name="password_confirmation" type="password" x-bind:type="show ? 'text' : 'password'" class="in" autocomplete="new-password" required>
                </x-password-field>
            </div>
        </div>
        <button class="btn" type="submit">Reset password</button>
    </form>
</x-layouts.auth>
