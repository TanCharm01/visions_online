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
