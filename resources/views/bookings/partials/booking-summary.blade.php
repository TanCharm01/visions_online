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
