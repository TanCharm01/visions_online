{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/bookings/create.blade.php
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
{{-- Checkout step 1 (prototype "Confirm your booking"). Payment is step 2. --}}
@php
    $house = $quote->mode->value === 'house_call';
    $field = fn (string $name) => old($name, $defaults[$name] ?? '');
@endphp
<x-layouts.store title="Confirm your booking" nav="find">
    <main class="wrap">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('stylists.show', $stylist) }}">{{ $stylist->business_name }}</a><span>/</span><span>Booking</span></div>
            <h1>Confirm your booking</h1>
        </div>
        <ol class="steps" aria-label="Booking steps" style="list-style:none;padding:0">
            <li class="stp on" aria-current="step"><i>1</i>Your details</li><span class="stl" aria-hidden="true"></span><li class="stp"><i>2</i>Payment</li>
        </ol>

        <div class="ct-g">
            <form class="fm" method="POST" action="{{ route('bookings.store', $stylist) }}" novalidate x-data="{ sending: false }" x-on:submit="sending = true">
                @csrf
                @foreach ($quote->toQuery() as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $v)<input type="hidden" name="{{ $key }}[]" value="{{ $v }}">@endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach

                <h3>Your details</h3>
                <div class="fg">
                    <label for="kn">Full name</label>
                    <input id="kn" name="contact_name" class="in @error('contact_name') err @enderror" autocomplete="name" value="{{ $field('contact_name') }}" required @error('contact_name') aria-invalid="true" aria-describedby="contact_name-error" @enderror>
                    <x-field-error for="contact_name" />
                </div>
                <div class="row2">
                    <div class="fg">
                        <label for="ke">Email</label>
                        <input id="ke" name="contact_email" type="email" class="in @error('contact_email') err @enderror" autocomplete="email" value="{{ $field('contact_email') }}" required @error('contact_email') aria-invalid="true" aria-describedby="contact_email-error" @enderror>
                        <x-field-error for="contact_email" />
                    </div>
                    <div class="fg">
                        <label for="kp">Phone number</label>
                        <input id="kp" name="contact_phone" class="in @error('contact_phone') err @enderror" autocomplete="tel" inputmode="tel" value="{{ $field('contact_phone') }}" required @error('contact_phone') aria-invalid="true" aria-describedby="contact_phone-error" @enderror>
                        <x-field-error for="contact_phone" />
                    </div>
                </div>

                @if ($house)
                    <h3 style="margin-top:8px">House call address</h3>
                    <div class="fg">
                        <label for="ka">Street address or landmark</label>
                        <input id="ka" name="address_line" class="in @error('address_line') err @enderror" placeholder="e.g. 4810 Palmer Road, Apt 2" autocomplete="street-address" value="{{ $field('address_line') }}" required @error('address_line') aria-invalid="true" aria-describedby="address_line-error" @enderror>
                        <x-field-error for="address_line" />
                    </div>
                    <div class="row2">
                        <div class="fg">
                            <label for="kb">Area</label>
                            <select id="kb" name="address_area" class="sel @error('address_area') err @enderror">
                                @foreach ($areas as $area)
                                    <option @selected(old('address_area') === $area)>{{ $area }}</option>
                                @endforeach
                            </select>
                            <x-field-error for="address_area" />
                        </div>
                        <div class="fg">
                            <label for="kc">Access notes <span class="muted">(optional)</span></label>
                            <input id="kc" name="access_notes" class="in" placeholder="Gate code, floor, parking" value="{{ old('access_notes') }}">
                            <x-field-error for="access_notes" />
                        </div>
                    </div>
                    <div class="note"><x-icon name="home" /><span>{{ $stylist->business_name }} will travel to this address. Travel fee {{ money($price->travelFee) }} is included in your total.</span></div>
                @else
                    <div class="note"><x-icon name="store" /><span>Your appointment is at {{ $stylist->business_name }}'s studio in {{ $stylist->area }}. The exact address is shared when she confirms.</span></div>
                @endif

                @if ($errors->any())
                    <span class="errt" role="alert">Please fill in the highlighted fields with valid details.</span>
                @endif

                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <a class="btn ghost" href="{{ route('stylists.show', ['stylist' => $stylist, 'tab' => 'availability']) }}">Back</a>
                    <button class="btn" type="submit" x-bind:disabled="sending">Continue to payment</button>
                </div>
                <p class="muted" style="font-size:13px">Your time is held for {{ config('visions.booking.payment_hold_minutes') }} minutes while you pay.</p>
            </form>

            @include('bookings.partials.summary', ['stylist' => $stylist, 'quote' => $quote, 'price' => $price])
        </div>
    </main>
</x-layouts.store>
