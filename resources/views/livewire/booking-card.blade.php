{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/livewire/booking-card.blade.php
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
{{-- Sticky booking card on the profile (prototype .bkc). --}}
<aside class="bkc" aria-labelledby="book-h">
    <h2 id="book-h" style="font-size:28px">Book {{ $stylist->firstName() }}</h2>

    @if (! $quote)
        <p class="muted">{{ $stylist->business_name }} is not taking online bookings right now.</p>
    @else
        <div class="st">
            <label class="lab" for="bk-service"><b>Service</b></label>
            <select id="bk-service" class="sel" wire:model.live="serviceId">
                @foreach ($stylist->activeServices as $option)
                    <option value="{{ $option->id }}">{{ $option->name }} · {{ money($option->price) }}</option>
                @endforeach
            </select>
        </div>

        <div class="st">
            <span class="lab" id="bk-len"><b>Length</b><span class="muted">{{ $lengths[$length]['label'] }}</span></span>
            <div class="pills" role="group" aria-labelledby="bk-len">
                @foreach ($lengths as $key => $option)
                    <button type="button" wire:key="len-{{ $key }}" class="pill {{ $length === $key ? 'on' : '' }}" wire:click="setLength('{{ $key }}')" aria-pressed="{{ $length === $key ? 'true' : 'false' }}"><b>{{ $option['label'] }}</b></button>
                @endforeach
            </div>
        </div>

        @if ($service->addons->isNotEmpty())
            <div class="st">
                <span class="lab" id="bk-add"><b>Add-ons</b></span>
                <div role="group" aria-labelledby="bk-add">
                    @foreach ($service->addons as $addon)
                        @php $on = in_array($addon->id, $addonIds, true); @endphp
                        <button type="button" wire:key="add-{{ $addon->id }}" class="mini-ad {{ $on ? 'on' : '' }}" wire:click="toggleAddon({{ $addon->id }})" aria-pressed="{{ $on ? 'true' : 'false' }}">
                            <span class="bx"><x-icon name="check" size="12" /></span>{{ $addon->name }}<span class="p">+ {{ money($addon->price) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="st">
            <span class="lab" id="bk-where"><b>Where</b></span>
            <div role="radiogroup" aria-labelledby="bk-where" style="display:grid;gap:8px">
                <button type="button" role="radio" aria-checked="{{ $mode === 'studio' ? 'true' : 'false' }}" @disabled(! $stylist->offers_studio)
                    class="opt {{ ! $stylist->offers_studio ? 'off' : ($mode === 'studio' ? 'on' : '') }}" style="margin:0;padding:12px 14px" wire:click="setMode('studio')">
                    <span class="rd"></span><span><b>At the studio</b><small>{{ $stylist->offers_studio ? $stylist->area : 'Not offered by this stylist' }}</small></span>
                </button>
                <button type="button" role="radio" aria-checked="{{ $mode === 'house_call' ? 'true' : 'false' }}" @disabled(! $stylist->offers_house_call)
                    class="opt {{ ! $stylist->offers_house_call ? 'off' : ($mode === 'house_call' ? 'on' : '') }}" style="margin:0;padding:12px 14px" wire:click="setMode('house_call')">
                    <span class="rd"></span><span><b>House call</b><small>{{ $stylist->offers_house_call ? '+ '.money($stylist->travel_fee).' travel fee' : 'Not offered by this stylist' }}</small></span>
                </button>
            </div>
        </div>

        <div class="st">
            <span class="lab"><b>Date &amp; time</b><span class="muted">≈ {{ \App\Support\Duration::format($quote->minutes()) }}</span></span>
            <button type="button" class="btn ghost block" x-data @click="$dispatch('show-tab', { tab: 'availability' })"><x-icon name="cal" size="18" />{{ $whenLabel }}</button>
        </div>

        <div class="bd">
            <div><span>{{ $service->name }}</span><span>{{ money($price->servicePrice) }}</span></div>
            <div><span>Length · {{ $lengths[$length]['label'] }}</span><span>{{ $price->lengthPrice ? '+ '.money($price->lengthPrice) : 'Included' }}</span></div>
            @foreach ($quote->addons as $addon)
                <div><span>{{ $addon->name }}</span><span>+ {{ money($addon->price) }}</span></div>
            @endforeach
            @if ($price->travelFee)
                <div><span>Travel fee</span><span>{{ money($price->travelFee) }}</span></div>
            @endif
            <div><span>Booking fee ({{ config('visions.pricing.booking_fee_percent') }}%)</span><span>{{ money($price->bookingFee) }}</span></div>
        </div>
        <div class="tot"><span class="muted">Total</span><b aria-live="polite">{{ money($price->total) }}</b></div>

        @if ($error)
            <span class="errt" role="alert">{{ $error }}</span>
        @endif
        <button type="button" class="btn block" wire:click="continueToBooking" wire:loading.attr="disabled">Continue to booking</button>
        <p class="muted" style="font-size:13px;text-align:center">Nothing is charged yet. {{ $stylist->firstName() }} confirms your request after payment.</p>
    @endif
</aside>
