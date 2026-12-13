{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/bookings/partials/summary.blade.php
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
{{-- "Your booking" summary beside checkout (prototype aside.sum). --}}
<aside class="sum" aria-labelledby="sum-h">
    <h3 id="sum-h">Your booking</h3>
    <div class="who">
        <x-avatar :name="$stylist->business_name" :colour="$stylist->avatar_colour" size="52" />
        <div><b>{{ $stylist->business_name }}</b><br><span class="muted" style="font-size:14px">{{ $stylist->area }}</span></div>
    </div>
    <div class="note" style="background:#F4EADC;border-color:#E4D6C4">
        <x-icon name="cal" />
        <span><b>{{ $quote->startsAt->format('l j F') }}</b><br>{{ \App\Support\Duration::clock($quote->startsAt->format('H:i')) }} · ≈ {{ \App\Support\Duration::format($quote->minutes()) }}<br>{{ $quote->mode->label() }}{{ $quote->mode->value === 'studio' ? ', '.$stylist->area : '' }}</span>
    </div>
    <div style="display:grid;gap:6px;font-size:14.5px">
        <div class="sr"><span>{{ $quote->service->name }}</span><span>{{ money($price->servicePrice) }}</span></div>
        <div class="sr"><span>Length · {{ $quote->lengthOption()['label'] }}</span><span>{{ $price->lengthPrice ? '+ '.money($price->lengthPrice) : 'Included' }}</span></div>
        @foreach ($quote->addons as $addon)
            <div class="sr"><span>{{ $addon->name }}</span><span>+ {{ money($addon->price) }}</span></div>
        @endforeach
        @if ($price->travelFee)
            <div class="sr"><span>Travel fee</span><span>{{ money($price->travelFee) }}</span></div>
        @endif
        <div class="sr"><span>Booking fee ({{ config('visions.pricing.booking_fee_percent') }}%)</span><span>{{ money($price->bookingFee) }}</span></div>
    </div>
    <div class="sr t"><span>Total</span><b>{{ money($price->total) }}</b></div>
    <div class="sr"><span>Deposit ({{ config('visions.pricing.deposit_percent') }}%)</span><span>{{ money($price->deposit) }}</span></div>
</aside>
