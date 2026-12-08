{{-- Booking ticket (prototype confirmation page). --}}
@php
    $first = strtok(trim($booking->contact_name), ' ');
    $awaiting = $booking->isAwaitingPayment();
@endphp
<x-layouts.store :title="'Booking '.$booking->reference">
    <main class="wrap">
        <div class="done" style="max-width:700px;padding-bottom:90px">
            <div class="tick" aria-hidden="true"><x-icon name="check" /></div>
            <span class="eyebrow">{{ $awaiting ? 'Booking request saved' : 'Booking request sent' }}</span>
            <h1 style="margin:10px 0 12px">Thank you, {{ $first }}.</h1>
            <p class="muted" style="font-size:18px;margin-bottom:30px">
                @if ($awaiting)
                    Your time is held until {{ $booking->expires_at->format('g:i a') }}. Pay to send the request to {{ $booking->stylist->business_name }}.
                @else
                    {{ $booking->stylist->business_name }} will confirm your booking shortly. A confirmation is sent to {{ $booking->contact_email }}.
                @endif
            </p>

            <div class="ticket">
                @php($lastPayment = $booking->payments->firstWhere('status', 'success'))
                <div class="ticket-h">
                    <div><small style="opacity:.7">Booking reference</small><br><b>{{ $booking->reference }}</b></div>
                    <div style="text-align:right"><small style="opacity:.7">{{ $lastPayment ? $booking->payment_status->label().' · '.$lastPayment->methodLabel() : $booking->payment_status->label() }}</small><br><b>{{ money($awaiting ? $booking->amount_due_now : $booking->amount_paid) }}</b></div>
                </div>
                <div class="ticket-b">
                    <div class="who">
                        <x-avatar :name="$booking->stylist->business_name" :colour="$booking->stylist->avatar_colour" size="52" />
                        <div><b>{{ $booking->stylist->business_name }}</b><br><span class="muted">{{ $booking->service_name }} · {{ $booking->length_label }}@if ($booking->addons->isNotEmpty()) · {{ $booking->addons->pluck('name')->implode(', ') }}@endif</span></div>
                    </div>
                    <div style="display:flex;gap:14px;align-items:center">
                        <x-icon name="cal" size="26" style="color:#A8412E;flex:none" />
                        <div><b>{{ $booking->starts_at->format('l j F Y') }}</b><br><span class="muted">{{ $booking->starts_at->format('g:i a') }} · ≈ {{ \App\Support\Duration::format($booking->duration_min) }}</span></div>
                    </div>
                    <div style="display:flex;gap:14px;align-items:center">
                        <x-icon name="pin" size="26" style="color:#A8412E;flex:none" />
                        <div>
                            <b>{{ $booking->mode->label() }}</b><br>
                            <span class="muted">{{ $booking->isHouseCall() ? collect([$booking->address_line, $booking->address_area])->filter()->implode(', ') : $booking->stylist->area.'. The exact address is shared when she confirms.' }}</span>
                        </div>
                    </div>
                    <div style="border-top:1px dashed #DCCBB6;padding-top:14px;display:grid;gap:6px">
                        <div class="sr"><span>Order total</span><b>{{ money($booking->total) }}</b></div>
                        <div class="sr"><span>{{ $awaiting ? 'Due now ('.($booking->payment_option === 'full' ? 'in full' : config('visions.pricing.deposit_percent').'% deposit').')' : 'Paid' }}</span><span>{{ money($awaiting ? $booking->amount_due_now : $booking->amount_paid) }}</span></div>
                        <div class="sr"><span>Balance on the day</span><span>{{ money($awaiting ? $booking->total - $booking->amount_due_now : $booking->balanceDue()) }}</span></div>
                    </div>
                    <span class="tag {{ $booking->status->tagClass() }}" style="justify-self:start">
                        {{ $awaiting ? 'Awaiting payment' : ($booking->status->value === 'pending' ? 'Awaiting stylist confirmation' : $booking->status->label()) }}
                    </span>
                </div>
            </div>

            <div class="cta" style="justify-content:center">
                @can('pay', $booking)
                    <a class="btn" href="{{ route('payments.create', $booking) }}">Pay {{ money($booking->amount_due_now) }}</a>
                @endcan
                <a class="btn {{ $awaiting ? 'ghost' : '' }}" href="{{ route('account') }}">View my bookings</a>
                <a class="btn ghost" href="{{ route('stylists.index') }}">Find another stylist</a>
            </div>
        </div>
    </main>
</x-layouts.store>
