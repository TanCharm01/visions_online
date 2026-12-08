{{-- What the stylist has earned and has lined up, after the platform commission. --}}
@php($rate = rtrim(rtrim($stylist->commission_rate, '0'), '.'))
<x-layouts.dashboard title="Earnings" area="studio" active="earnings">
    <div class="adm-t">
        <div><h1>Earnings</h1><p class="muted">Completed appointments count as earned. Confirmed ones are lined up.</p></div>
    </div>

    <div class="kpis">
        <div class="kpi"><small>Earned this month</small><b>{{ money($earnedThisMonth) }}</b><span>Completed appointments</span></div>
        <div class="kpi"><small>Earned in total</small><b>{{ money($earned) }}</b><span>After {{ $rate }}% commission</span></div>
        <div class="kpi"><small>Lined up</small><b>{{ money($lined_up) }}</b><span>From confirmed bookings</span></div>
        <div class="kpi"><small>Commission paid</small><b>{{ money($commission) }}</b><span style="color:#6B5649">{{ $rate }}% of service price</span></div>
    </div>

    <div class="panel">
        @if ($bookings->isEmpty())
            <p class="muted">No confirmed or completed bookings yet.</p>
        @else
            <div class="tbw">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Ref</th><th>Client</th><th>Service</th><th>Service price</th><th>Commission</th><th>Travel fee</th><th>You earn</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td style="white-space:nowrap">{{ $b->starts_at->format('j M Y') }}</td>
                                <td><a href="{{ route('studio.bookings.show', $b) }}">{{ $b->reference }}</a></td>
                                <td>{{ $b->contact_name }}</td>
                                <td>{{ $b->service_name }}</td>
                                <td>{{ money($b->subtotal) }}</td>
                                <td>− {{ money($b->commission_amount) }}</td>
                                <td>{{ $b->travel_fee > 0 ? '+ '.money($b->travel_fee) : '–' }}</td>
                                <td><b>{{ money($b->stylist_earnings) }}</b></td>
                                <td><span class="tag {{ $b->status->tagClass() }}">{{ $b->status === \App\Enums\BookingStatus::Completed ? 'Earned' : 'Lined up' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())
                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px">
                    @if ($bookings->previousPageUrl())<a class="btn ghost sm" href="{{ $bookings->previousPageUrl() }}">Previous</a>@endif
                    @if ($bookings->nextPageUrl())<a class="btn ghost sm" href="{{ $bookings->nextPageUrl() }}">Next</a>@endif
                </div>
            @endif
        @endif
    </div>

    <div class="note"><x-icon name="wallet" /><span>Clients pay Visions online (deposit or in full) and pay any balance on the day. Visions pays out your share after each completed appointment.</span></div>
</x-layouts.dashboard>
