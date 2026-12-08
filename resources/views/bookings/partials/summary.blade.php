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
