{{-- Accept / Decline / Complete / Cancel for one booking, with a dialog for decline and cancel. --}}
@php
    $who = $booking->contact_name;
    $when = $booking->starts_at->format('l j F, g:i a');
    $declining = $booking->isRequest();
@endphp
<div style="display:flex;gap:8px;flex-wrap:wrap" x-data="{ dialog: null }">
    @if ($booking->isRequest())
        @if ($booking->starts_at->isFuture())
            <form method="POST" action="{{ route('studio.bookings.accept', $booking) }}">
                @csrf
                <button type="submit" class="btn sm">Accept</button>
            </form>
        @endif
        <button type="button" class="btn ghost sm" @click="dialog = 'decline'">Decline</button>
    @elseif ($booking->canBeCompleted())
        <form method="POST" action="{{ route('studio.bookings.complete', $booking) }}">
            @csrf
            <button type="submit" class="btn sm">Mark complete</button>
        </form>
    @elseif ($booking->canBeCancelledByStylist())
        <button type="button" class="btn ghost sm" @click="dialog = 'cancel'">Cancel</button>
    @endif

    @if ($booking->isRequest() || $booking->canBeCancelledByStylist())
        <template x-teleport="body">
            <div class="ov" role="dialog" aria-modal="true" aria-labelledby="act-h-{{ $booking->id }}" x-show="dialog" x-trap.noscroll="dialog" @keydown.escape.window="dialog = null" @click.self="dialog = null" style="display:none">
                <div class="mod" style="max-width:460px">
                    <h3 id="act-h-{{ $booking->id }}">{{ $declining ? 'Decline this request?' : 'Cancel this appointment?' }}</h3>
                    <p class="muted" style="margin:8px 0 18px">
                        {{ $booking->service_name }} for {{ $who }} on {{ $when }}.
                        The time opens up again @if ($booking->amount_paid > 0) and {{ money($booking->amount_paid) }} is refunded to {{ strtok($who, ' ') }}@endif. {{ strtok($who, ' ') }} gets an email.
                    </p>
                    <form method="POST" action="{{ route($declining ? 'studio.bookings.decline' : 'studio.bookings.cancel', $booking) }}">
                        @csrf
                        <div class="fg" style="margin-bottom:20px">
                            <label for="reason-{{ $booking->id }}">Message to {{ strtok($who, ' ') }} @if ($declining)<span class="muted">(optional)</span>@endif</label>
                            <input id="reason-{{ $booking->id }}" name="reason" class="in" maxlength="300" @unless ($declining) required @endunless
                                   placeholder="{{ $declining ? 'e.g. I am fully booked that day' : 'e.g. I am unwell and cannot make it' }}">
                        </div>
                        <div style="display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap">
                            <button type="button" class="btn ghost" @click="dialog = null">Keep it</button>
                            <button type="submit" class="btn dark">{{ $declining ? 'Decline request' : 'Cancel appointment' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    @endif
</div>
