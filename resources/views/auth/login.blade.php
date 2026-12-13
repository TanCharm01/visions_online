{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/auth/login.blade.php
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
<x-layouts.auth title="Log in" eyebrow="Welcome back" art="boho">
    <p class="muted">Manage your bookings and rebook your favourite stylists.</p>
    @if (session('registered'))
        <div class="note" role="status"><x-icon name="check" /><span>{{ session('registered') }}</span></div>
    @endif
    <form method="POST" action="{{ route('login') }}" style="display:grid;gap:20px" novalidate>
        @csrf
        <div class="fg">
            <label for="le">Email</label>
            <input id="le" name="email" type="email" class="in @error('email') err @enderror" autocomplete="email" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error for="email" />
        </div>
        <div class="fg">
            <label for="lp">Password</label>
            <x-password-field>
                <input id="lp" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password') err @enderror" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            </x-password-field>
            <x-field-error for="password" />
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <label for="remember" style="display:inline-flex;gap:8px;align-items:center;font-size:14.5px">
                <input id="remember" type="checkbox" name="remember" style="accent-color:#C4533E;width:18px;height:18px"> Remember me
            </label>
            <a class="link" href="{{ route('password.request') }}">Forgot your password?</a>
        </div>
        <button class="btn" type="submit">Log in</button>
    </form>
    <p class="muted">New here? <a class="link" href="{{ route('register') }}">Create an account</a></p>
    <p class="muted">Are you a stylist? <a class="link" href="{{ route('become') }}">Join as a provider</a></p>
</x-layouts.auth>
