<x-layouts.store title="My account">
    <main class="wrap">
        <div class="pg-h"><span class="eyebrow">My account</span><h1>Hello, {{ $user->firstName() }}</h1></div>
        <div class="acc-g">
            <nav class="acc-n" aria-label="Account">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('account', ['tab' => $key]) }}" class="{{ $tab === $key ? 'on' : '' }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <form method="POST" action="{{ route('sessions.others') }}" style="display:contents">
                    @csrf
                    <button type="submit">Sign out other devices</button>
                </form>
                <form method="POST" action="{{ route('logout') }}" style="display:contents">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </nav>

            <div>
                @if ($tab === 'upcoming')
                    <div class="panel">
                        <h3>Upcoming appointments</h3>
                        @forelse ($upcoming as $booking)
                            @include('account.partials.booking-row', ['booking' => $booking, 'upcoming' => true])
                        @empty
                            <p class="muted">No upcoming appointments yet.</p>
                        @endforelse
                    </div>
                    <div class="panel" style="background:#FDF0E8;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
                        <div><h3 style="margin:0">Ready for a new look?</h3><p class="muted">Browse stylists near you.</p></div>
                        <a class="btn" href="{{ route('stylists.index') }}">Find a stylist</a>
                    </div>
                @elseif ($tab === 'previous')
                    <div class="panel">
                        <h3>Previous bookings</h3>
                        @forelse ($previous as $booking)
                            @include('account.partials.booking-row', ['booking' => $booking, 'upcoming' => false])
                        @empty
                            <p class="muted">No previous bookings yet.</p>
                        @endforelse
                    </div>
                @else
                    <div class="panel">
                        <h3>Profile</h3>
                        <form class="fm" style="border:0;padding:0" method="POST" action="{{ route('account.profile.update') }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <div class="row2">
                                <div class="fg">
                                    <label for="pn">Full name</label>
                                    <input id="pn" name="name" class="in @error('name') err @enderror" autocomplete="name" value="{{ old('name', $user->name) }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                                    <x-field-error for="name" />
                                </div>
                                <div class="fg">
                                    <label for="pe">Email</label>
                                    <input id="pe" name="email" type="email" class="in @error('email') err @enderror" autocomplete="email" value="{{ old('email', $user->email) }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                    <x-field-error for="email" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="fg">
                                    <label for="pp">Phone</label>
                                    <input id="pp" name="phone" class="in @error('phone') err @enderror" autocomplete="tel" inputmode="tel" value="{{ old('phone', $user->phone) }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                                    <x-field-error for="phone" />
                                </div>
                                <div class="fg">
                                    <label for="pw">Saved address</label>
                                    <input id="pw" name="saved_address" class="in @error('saved_address') err @enderror" placeholder="For house calls" autocomplete="street-address" value="{{ old('saved_address', $user->saved_address) }}">
                                    <x-field-error for="saved_address" />
                                </div>
                            </div>
                            <div class="fg">
                                <label for="pcur">Current password <span class="muted" style="font-weight:400">(only to change your email or saved address)</span></label>
                                <x-password-field>
                                    <input id="pcur" name="current_password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('current_password') err @enderror" autocomplete="current-password" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                                </x-password-field>
                                <x-field-error for="current_password" />
                            </div>
                            <div><button class="btn" type="submit">Save changes</button></div>
                        </form>
                    </div>

                    <div class="panel">
                        <h3>Password</h3>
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
                    </div>

                    <div class="panel">
                        <h3>Delete my account</h3>
                        <p class="muted">Your name, email, phone and addresses are removed. Past bookings stay in the stylists' records without your details, and your reviews show as "Former client". This can't be undone. See our <a class="link" href="{{ route('privacy') }}">privacy notice</a>.</p>
                        @if ($deleteBlocker)
                            <p class="muted" role="status"><b>{{ $deleteBlocker }}</b></p>
                        @else
                            <form class="fm" style="border:0;padding:0" method="POST" action="{{ route('account.destroy') }}" novalidate
                                  x-data x-on:submit="if (! confirm('Delete your Visions account? This cannot be undone.')) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <div class="fg" style="max-width:360px">
                                    <label for="dpw">Password</label>
                                    <x-password-field>
                                        <input id="dpw" name="password" type="password" x-bind:type="show ? 'text' : 'password'" class="in @error('password', 'deleteAccount') err @enderror" autocomplete="current-password" @error('password', 'deleteAccount') aria-invalid="true" aria-describedby="dpw-error" @enderror>
                                    </x-password-field>
                                    @error('password', 'deleteAccount')<span class="errt" id="dpw-error" role="alert">{{ $message }}</span>@enderror
                                </div>
                                <div><button class="btn ghost" type="submit">Delete my account</button></div>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </main>
</x-layouts.store>
