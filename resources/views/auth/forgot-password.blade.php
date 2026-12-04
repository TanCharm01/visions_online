<x-layouts.auth title="Reset your password" eyebrow="Forgot your password?" art="passion">
    <p class="muted">Enter your email and we'll send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('password.email') }}" style="display:grid;gap:20px" novalidate>
        @csrf
        <div class="fg">
            <label for="fe">Email</label>
            <input id="fe" name="email" type="email" class="in @error('email') err @enderror" autocomplete="email" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error for="email" />
        </div>
        <button class="btn" type="submit">Email reset link</button>
    </form>
    <p class="muted"><a class="link" href="{{ route('login') }}">Back to log in</a></p>
</x-layouts.auth>
