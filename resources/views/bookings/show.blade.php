{{-- Booking ticket (prototype confirmation page). --}}
@php
    $first = strtok(trim($booking->contact_name), ' ');
    $awaiting = $booking->isAwaitingPayment();
    $status = $booking->status;
    $ended = in_array($status, [\App\Enums\BookingStatus::Declined, \App\Enums\BookingStatus::Cancelled], true);
@endphp
<x-layouts.store :title="'Booking '.$booking->reference">
    <main class="wrap">
        <div class="done" style="max-width:700px;padding-bottom:90px">
            <div class="tick" aria-hidden="true" @if ($ended) style="background:#F8D9D4;color:#8A2418" @endif><x-icon :name="$ended ? 'x' : 'check'" /></div>
            <span class="eyebrow">
                @if ($awaiting) Booking request saved
                @elseif ($status === \App\Enums\BookingStatus::Confirmed) Booking confirmed
                @elseif ($status === \App\Enums\BookingStatus::Completed) Appointment completed
                @elseif ($status === \App\Enums\BookingStatus::Declined) Request declined
                @elseif ($status === \App\Enums\BookingStatus::Cancelled) Booking cancelled
                @else Booking request sent
                @endif
            </span>
            <h1 style="margin:10px 0 12px">{{ $ended ? 'Sorry, '.$first.'.' : ($status === \App\Enums\BookingStatus::Confirmed ? "You're booked, {$first}." : "Thank you, {$first}.") }}</h1>
            <p class="muted" style="font-size:18px;margin-bottom:30px">
                @if ($awaiting)
                    Your time is held until {{ $booking->expires_at->format('g:i a') }}. Pay to send the request to {{ $booking->stylist->business_name }}.
                @elseif ($status === \App\Enums\BookingStatus::Confirmed)
                    {{ $booking->stylist->business_name }} confirmed your appointment. See you on {{ $booking->starts_at->format('l j F') }}.
                @elseif ($status === \App\Enums\BookingStatus::Completed)
                    We hope you love your new look.
                @elseif ($ended)
                    {{ $booking->cancel_reason }}
                    @if ($booking->refundDue() > 0) Your payment of {{ money($booking->refundDue()) }} will be refunded to the card or Cash App account you paid with.
                    @elseif ($booking->payment_status === \App\Enums\PaymentStatus::Refunded) Your payment was refunded. @endif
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
                            <span class="muted">{{ $booking->isHouseCall() ? collect([$booking->address_line, $booking->address_area])->filter()->implode(', ') : $booking->stylist->area.($status === \App\Enums\BookingStatus::Confirmed ? '. Contact '.$booking->stylist->business_name.' on '.($booking->stylist->user?->phone ?? 'her profile').' for the exact address.' : '. The exact address is shared when she confirms.') }}</span>
                        </div>
                    </div>
                    <div style="border-top:1px dashed #DCCBB6;padding-top:14px;display:grid;gap:6px">
                        <div class="sr"><span>Order total</span><b>{{ money($booking->total) }}</b></div>
                        <div class="sr"><span>{{ $awaiting ? 'Due now ('.($booking->payment_option === 'full' ? 'in full' : config('visions.pricing.deposit_percent').'% deposit').')' : 'Paid' }}</span><span>{{ money($awaiting ? $booking->amount_due_now : $booking->amount_paid) }}</span></div>
                        @unless ($ended)
                            <div class="sr"><span>Balance on the day</span><span>{{ money($awaiting ? $booking->total - $booking->amount_due_now : $booking->balanceDue()) }}</span></div>
                        @endunless
                    </div>
                    <span class="tag {{ $booking->status->tagClass() }}" style="justify-self:start">
                        {{ $awaiting ? 'Awaiting payment' : ($booking->status->value === 'pending' ? 'Awaiting stylist confirmation' : $booking->status->label()) }}
                    </span>
                </div>
            </div>

            @if ($status === \App\Enums\BookingStatus::Completed)
                @include('bookings.partials.review')
            @endif

            <div class="cta" style="justify-content:center">
                @can('pay', $booking)
                    <a class="btn" href="{{ route('payments.create', $booking) }}">Pay {{ money($booking->amount_due_now) }}</a>
                @endcan
                <a class="btn {{ $awaiting ? 'ghost' : '' }}" href="{{ route('account') }}">View my bookings</a>
                <a class="btn ghost" href="{{ route('stylists.index') }}">Find another stylist</a>
            </div>

            @if ($booking->canBeCancelledByCustomer() && auth()->id() === $booking->customer_id)
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" style="margin-top:26px;text-align:center"
                      x-data x-on:submit="if (! confirm(@js('Cancel '.$booking->service_name.' on '.$booking->starts_at->format('l j F, g:i a').'?'.($booking->amount_paid > 0 ? ' You will get back '.money($booking->amount_paid).'.' : '')))) $event.preventDefault()">
                    @csrf
                    <p class="muted" style="font-size:14px;margin-bottom:8px">Plans changed? Cancel any time before it starts and everything you paid is refunded (<a class="link" href="{{ route('terms') }}#cancelling">cancellation policy</a>).</p>
                    <button type="submit" class="btn ghost sm">Cancel this appointment</button>
                </form>
            @endif
        </div>
    </main>
</x-layouts.store>
