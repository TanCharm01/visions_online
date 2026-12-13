{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/password-form.blade.php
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
{{-- Change password: current password, new password (with the rules) and confirmation. Used on every role's settings page. --}}
<form class="fm" style="border:0;padding:0" method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    @method('PUT')
    <div class="fg">
        <label for="cpw">Current password</label>
        <x-password-field>
            <input id="cpw" name="current_password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('current_password', 'updatePassword') err @enderror" autocomplete="current-password">
        </x-password-field>
        @error('current_password', 'updatePassword')<span class="errt" role="alert">{{ $message }}</span>@enderror
    </div>
    <div class="row2">
        <div class="fg">
            <label for="npw">New password</label>
            <x-password-field>
                <input id="npw" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password', 'updatePassword') err @enderror" autocomplete="new-password" aria-describedby="npw-hint">
            </x-password-field>
            <x-password-rules id="npw-hint" />
            @error('password', 'updatePassword')<span class="errt" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="fg">
            <label for="npw2">Confirm new password</label>
            <x-password-field>
                <input id="npw2" name="password_confirmation" type="password" x-bind:type="show ? 'text' : 'password'" class="in" autocomplete="new-password">
            </x-password-field>
        </div>
    </div>
    <div><button class="btn ghost" type="submit">Update password</button></div>
</form>
