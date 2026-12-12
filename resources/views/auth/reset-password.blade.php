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
