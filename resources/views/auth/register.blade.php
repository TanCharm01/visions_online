<x-layouts.auth title="Create your account" eyebrow="Join Visions" art="goddess" :variant="1">
    <p class="muted">Save your details and keep track of every booking.</p>
    <form method="POST" action="{{ route('register') }}" style="display:grid;gap:20px" novalidate>
        @csrf
        <div class="fg">
            <label for="rn">Full name</label>
            <input id="rn" name="name" class="in @error('name') err @enderror" autocomplete="name" value="{{ old('name') }}" required autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error for="name" />
        </div>
        <div class="row2">
            <div class="fg">
                <label for="re">Email</label>
                <input id="re" name="email" type="email" class="in @error('email') err @enderror" autocomplete="email" value="{{ old('email') }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-field-error for="email" />
            </div>
            <div class="fg">
                <label for="rph">Phone</label>
                <input id="rph" name="phone" class="in @error('phone') err @enderror" placeholder="(301) 555-0123" autocomplete="tel" inputmode="tel" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                <x-field-error for="phone" />
            </div>
        </div>
        <div class="fg">
            <label for="rp">Password</label>
            <x-password-field>
                <input id="rp" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password') err @enderror" autocomplete="new-password" required aria-describedby="rp-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            </x-password-field>
            <span id="rp-hint" class="muted" style="font-size:13px">At least 8 characters.</span>
            <x-field-error for="password" />
        </div>
        <div class="fg">
            <label for="rp2">Confirm password</label>
            <x-password-field>
                <input id="rp2" name="password_confirmation" type="password" x-bind:type="show ? 'text' : 'password'" class="in" autocomplete="new-password" required>
            </x-password-field>
        </div>
        <button class="btn" type="submit">Create account</button>
    </form>
    <p class="muted">Already registered? <a class="link" href="{{ route('login') }}">Log in</a></p>
</x-layouts.auth>
