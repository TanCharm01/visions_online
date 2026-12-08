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
