{{-- One booking, from the stylist's side: client, appointment, money and actions. --}}
@php($b = $booking)
<x-layouts.dashboard :title="'Booking '.$b->reference" area="studio" active="bookings">
    <div class="adm-t">
        <div>
            <a class="link" href="{{ route('studio.bookings.index') }}" style="font-size:14px">← All bookings</a>
            <h1 style="margin-top:6px">{{ $b->service_name }} for {{ $b->contact_name }}</h1>
            <p class="muted">{{ $b->reference }} · booked {{ $b->created_at->format('j M Y, g:i a') }}</p>
        </div>
        <span class="tag {{ $b->status->tagClass() }}" style="font-size:14px;padding:6px 14px">{{ $b->isRequest() ? 'New request' : $b->status->label() }}</span>
    </div>

    @if ($b->isRequest() || $b->canBeCompleted() || $b->canBeCancelledByStylist())
        <div class="panel" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
            <span>
                @if ($b->isRequest())
                    {{ $b->starts_at->isFuture() ? strtok($b->contact_name, ' ').' has paid and is waiting for your answer.' : 'This request was never answered and its time has passed.' }}
                @elseif ($b->canBeCompleted())
                    Mark the appointment complete once you have finished.
                @else
                    Confirmed. If you can no longer make it, cancel and the client is refunded.
                @endif
            </span>
            @include('studio.bookings.partials.actions', ['booking' => $b])
        </div>
    @endif

    @if ($b->cancel_reason)
        <div class="note" style="margin-bottom:18px"><x-icon name="info" /><span>{{ $b->cancel_reason }}@if ($b->refundDue() > 0) Refund due to the client: {{ money($b->refundDue()) }}.@endif</span></div>
    @endif

    <div class="two">
        <div class="panel" style="margin:0;display:grid;gap:16px;align-content:start">
            <h3>Appointment</h3>
            <div style="display:flex;gap:14px;align-items:center">
                <x-icon name="cal" size="24" style="color:#A8412E;flex:none" />
                <div><b>{{ $b->starts_at->format('l j F Y') }}</b><br><span class="muted">{{ $b->starts_at->format('g:i a') }} – {{ $b->ends_at->format('g:i a') }} · ≈ {{ \App\Support\Duration::format($b->duration_min) }}</span></div>
            </div>
            <div style="display:flex;gap:14px;align-items:center">
                <x-icon name="tag" size="24" style="color:#A8412E;flex:none" />
                <div><b>{{ $b->service_name }}</b><br><span class="muted">{{ $b->length_label }}@if ($b->addons->isNotEmpty()) · {{ $b->addons->pluck('name')->implode(', ') }}@endif</span></div>
            </div>
            <div style="display:flex;gap:14px;align-items:center">
                <x-icon name="pin" size="24" style="color:#A8412E;flex:none" />
                <div>
                    <b>{{ $b->mode->label() }}</b><br>
                    <span class="muted">{{ $b->isHouseCall() ? collect([$b->address_line, $b->address_area])->filter()->implode(', ') : 'Your studio, '.$b->stylist->area }}</span>
                    @if ($b->access_notes)<br><span class="muted">Notes: {{ $b->access_notes }}</span>@endif
                </div>
            </div>
            <h3 style="margin-top:6px">Client</h3>
            <div style="display:flex;gap:14px;align-items:center">
                <x-icon name="user" size="24" style="color:#A8412E;flex:none" />
                <div><b>{{ $b->contact_name }}</b><br>
                    <a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $b->contact_phone) }}">{{ $b->contact_phone }}</a> ·
                    <a class="link" href="mailto:{{ $b->contact_email }}">{{ $b->contact_email }}</a>
                </div>
            </div>
        </div>

        <div class="panel" style="margin:0;align-content:start">
            <h3>Money</h3>
            <div style="display:grid;gap:8px;margin-top:12px">
                <div class="sr"><span>Service and extras</span><span>{{ money($b->subtotal) }}</span></div>
                <div class="sr"><span>Platform commission ({{ rtrim(rtrim($b->commission_rate, '0'), '.') }}%)</span><span>− {{ money($b->commission_amount) }}</span></div>
                @if ($b->travel_fee > 0)<div class="sr"><span>Travel fee</span><span>+ {{ money($b->travel_fee) }}</span></div>@endif
                <div class="sr" style="border-top:1px solid #F0E6D8;padding-top:8px"><b>You earn</b><b>{{ money($b->stylist_earnings) }}</b></div>
            </div>
            <div style="display:grid;gap:8px;margin-top:18px;padding-top:14px;border-top:1px dashed #DCCBB6">
                <div class="sr"><span>Client's total</span><span>{{ money($b->total) }}</span></div>
                <div class="sr"><span>Paid online ({{ $b->payment_status->label() }}@if ($b->payments->isNotEmpty()) · {{ $b->payments->first()->methodLabel() }}@endif)</span><span>{{ money($b->amount_paid) }}</span></div>
                @if (in_array($b->status, \App\Enums\BookingStatus::holding(), true))
                    <div class="sr"><span>Client pays on the day</span><span>{{ money($b->balanceDue()) }}</span></div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.dashboard>
