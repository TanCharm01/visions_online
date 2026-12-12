{{-- One appointment in the account lists (prototype .ap). --}}
<div class="ap" x-data="{ confirmCancel: false }">
    <div class="dt" aria-hidden="true"><b>{{ $booking->starts_at->format('j') }}</b><span>{{ $booking->starts_at->format('M') }}</span></div>
    <div>
        <b>{{ $booking->service_name }}</b> <span class="muted">with {{ $booking->stylist->business_name }}</span><br>
        <span class="muted">{{ $booking->starts_at->format('l j F, g:i a') }}@if ($upcoming) · {{ $booking->whereLabel() }}@else · {{ $booking->reference }}@endif</span><br>
        @if ($booking->isAwaitingPayment())
            <span class="tag o">Awaiting payment</span>
        @else
            <span class="tag {{ $booking->status->tagClass() }}">{{ $booking->status->label() }}</span>
            @if ($upcoming)<span class="tag">{{ $booking->payment_status->label() }}</span>@endif
        @endif
        @if ($upcoming)<span class="muted" style="font-size:13px">{{ $booking->reference }}</span>@endif
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @can('pay', $booking)
            <a class="btn sm" href="{{ route('payments.create', $booking) }}">Pay now</a>
        @endcan
        <a class="btn ghost sm" href="{{ route('bookings.show', $booking) }}">View booking</a>
        @if ($upcoming)
            @can('cancel', $booking)
                <button type="button" class="btn ghost sm" @click="confirmCancel = true">Cancel</button>
            @endcan
        @else
            @can('review', $booking)
                <a class="btn sm" href="{{ route('bookings.show', $booking) }}#review">Leave a review</a>
            @endcan
            <a class="btn ghost sm" href="{{ route('stylists.show', $booking->stylist) }}">Book again</a>
        @endif
    </div>

    @if ($upcoming)
        <template x-teleport="body">
            <div class="ov" role="dialog" aria-modal="true" aria-labelledby="cancel-h-{{ $booking->id }}" x-show="confirmCancel" x-trap.noscroll="confirmCancel" @keydown.escape.window="confirmCancel = false" @click.self="confirmCancel = false" style="display:none">
                <div class="mod" style="max-width:440px">
                    <h3 id="cancel-h-{{ $booking->id }}">Cancel this appointment?</h3>
                    <p class="muted" style="margin:8px 0 22px">{{ $booking->service_name }} with {{ $booking->stylist->business_name }} on {{ $booking->starts_at->format('l j F, g:i a') }}. @if ($booking->amount_paid > 0) You will get back everything you paid ({{ money($booking->amount_paid) }}). @else Nothing has been charged. @endif <a class="link" href="{{ route('terms') }}#cancelling">Cancellation policy</a></p>
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" style="display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap">
                        @csrf
                        <button type="button" class="btn ghost" @click="confirmCancel = false">Keep appointment</button>
                        <button type="submit" class="btn dark">Cancel appointment</button>
                    </form>
                </div>
            </div>
        </template>
    @endif
</div>
