{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/account/show.blade.php
    AI Contribution: 65% AI-Assisted | 35% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade markup, loops, conditionals and Livewire/Alpine bindings
        that turn my prototype screen into a working view.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts handled the expected path well but missed some edge
        cases (tampered or non-scalar input, double submits, missing ownership checks), so every
        change was reviewed, run against the Pest test suite and tested by hand in the browser
        before it was committed.

    Independent Contribution:
      - What: I specified and drove the UI/UX design, page structure, copy, icons and brand
        look, all from my HTML prototype. I also reviewed, tested and debugged this file by hand
        before each commit.
      - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
        that I understand, can defend and can maintain every part of the code I submit.
--}}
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
                        <x-password-form />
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
