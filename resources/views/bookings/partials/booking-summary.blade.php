{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/bookings/partials/booking-summary.blade.php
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
{{-- "Your booking" summary for a saved booking (payment step). --}}
<aside class="sum" aria-labelledby="sum-h">
    <h3 id="sum-h">Your booking</h3>
    <div class="who">
        <x-avatar :name="$booking->stylist->business_name" :colour="$booking->stylist->avatar_colour" size="52" />
        <div><b>{{ $booking->stylist->business_name }}</b><br><span class="muted" style="font-size:14px">{{ $booking->stylist->area }}</span></div>
    </div>
    <div class="note" style="background:#F4EADC;border-color:#E4D6C4">
        <x-icon name="cal" />
        <span><b>{{ $booking->starts_at->format('l j F') }}</b><br>{{ $booking->starts_at->format('g:i a') }} · ≈ {{ \App\Support\Duration::format($booking->duration_min) }}<br>{{ $booking->mode->label() }}{{ $booking->isHouseCall() ? '' : ', '.$booking->stylist->area }}</span>
    </div>
    <div style="display:grid;gap:6px;font-size:14.5px">
        <div class="sr"><span>{{ $booking->service_name }} · {{ $booking->length_label }}</span><span>{{ money($booking->subtotal - $booking->addons->sum('price')) }}</span></div>
        @foreach ($booking->addons as $addon)
            <div class="sr"><span>{{ $addon->name }}</span><span>+ {{ money($addon->price) }}</span></div>
        @endforeach
        @if ($booking->travel_fee)
            <div class="sr"><span>Travel fee</span><span>{{ money($booking->travel_fee) }}</span></div>
        @endif
        <div class="sr"><span>Booking fee ({{ config('visions.pricing.booking_fee_percent') }}%)</span><span>{{ money($booking->booking_fee) }}</span></div>
    </div>
    <div class="sr t"><span>Total</span><b>{{ money($booking->total) }}</b></div>
    {{ $slot ?? '' }}
</aside>
