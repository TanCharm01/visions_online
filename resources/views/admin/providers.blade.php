{{-- Admin "Providers": commission per stylist and whether customers can book them. --}}
<x-layouts.dashboard title="Providers" area="admin" active="providers">
    <div class="adm-t">
        <div><h1>Providers</h1><p class="muted">Commission applies to new bookings. A hidden stylist keeps her existing bookings but can't be found or booked.</p></div>
    </div>

    <div class="panel">
        <div class="tbw">
            <table>
                <thead><tr><th>Stylist</th><th>Area</th><th>Works</th><th>Services</th><th>Bookings</th><th>Commission %</th><th>Active</th></tr></thead>
                <tbody>
                    @foreach ($stylists as $s)
                        @php($bag = $errors->getBag('provider_'.$s->id))
                        <tr>
                            <td>
                                <div class="who">
                                    <x-avatar :name="$s->business_name" :colour="$s->avatar_colour ?? '#F6D9C9'" size="38" />
                                    <span><a href="{{ route('stylists.show', $s) }}"><b>{{ $s->business_name }}</b></a><br><span class="muted" style="font-size:13px">{{ $s->user->email }}</span></span>
                                </div>
                            </td>
                            <td>{{ $s->area }}</td>
                            <td>{{ collect([$s->offers_studio ? 'Studio' : null, $s->offers_house_call ? 'House calls' : null])->filter()->implode(', ') ?: '—' }}</td>
                            <td>{{ $s->services_count }}</td>
                            <td>{{ $s->paid_bookings_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.providers.update', $s) }}" style="display:flex;gap:6px;align-items:center">
                                    @csrf @method('PATCH')
                                    <input class="in {{ $bag->any() ? 'err' : '' }}" style="width:76px;min-height:38px;padding:0 10px" type="number" step="0.5" min="0" max="{{ $max }}" name="commission_rate"
                                           value="{{ $bag->any() ? old('commission_rate') : rtrim(rtrim($s->commission_rate, '0'), '.') }}"
                                           aria-label="Commission percent for {{ $s->business_name }}" @if ($bag->any()) aria-invalid="true" aria-describedby="err-{{ $s->id }}" @endif>
                                    <button class="btn ghost sm" type="submit">Save</button>
                                </form>
                                @if ($bag->any())<span class="errt" id="err-{{ $s->id }}" role="alert">{{ $bag->first('commission_rate') }}</span>@endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.providers.toggle', $s) }}">
                                    @csrf
                                    <button class="tg {{ $s->is_active ? 'on' : '' }}" type="submit" role="switch" aria-checked="{{ $s->is_active ? 'true' : 'false' }}" aria-label="{{ $s->business_name }} active"></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
