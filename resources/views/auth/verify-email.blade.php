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
