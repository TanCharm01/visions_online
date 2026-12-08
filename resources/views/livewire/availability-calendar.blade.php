{{-- Customer availability calendar (prototype profile "Availability" tab). --}}
<div>
    <h2 style="font-size:32px;margin-bottom:6px">Availability</h2>
    <p class="muted" style="margin-bottom:20px">Pick a day, then a start time. Times shown fit your {{ $durationLabel }} appointment.</p>

    <div class="row2" style="margin-bottom:18px">
        <div class="fg">
            <label for="cal-service">Service</label>
            <select id="cal-service" class="sel" wire:model.live="serviceId">
                @foreach ($stylist->activeServices as $service)
                    <option value="{{ $service->id }}">{{ $service->name }} · {{ $service->durationLabel() }}</option>
                @endforeach
            </select>
        </div>
        <div class="fg">
            <label for="cal-length">Hair length</label>
            <select id="cal-length" class="sel" wire:model.live="length">
                @foreach ($lengths as $key => $option)
                    <option value="{{ $key }}">{{ $option['label'] }}@if ($option['minutes']) · + {{ \App\Support\Duration::format($option['minutes']) }}@endif</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="cal">
        <div class="cal-h">
            <button type="button" class="ib" aria-label="Previous month" wire:click="previousMonth" @disabled(! $canGoBack)><x-icon name="chev" /></button>
            <h3 style="font-size:26px" aria-live="polite">{{ $title }}</h3>
            <button type="button" class="ib" aria-label="Next month" wire:click="nextMonth" @disabled(! $canGoForward)><x-icon name="chev" style="transform:rotate(180deg)" /></button>
        </div>
        <div class="cal-g">
            @foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $dw)<span class="dw" aria-hidden="true">{{ $dw }}</span>@endforeach
            @foreach ($days as $day)
                @if ($day === null)
                    <span class="dy blank" aria-hidden="true"></span>
                @elseif ($day['open'])
                    <button type="button" wire:key="d-{{ $day['key'] }}" class="dy {{ $day['selected'] ? 'on' : 'av2' }}"
                        wire:click="pickDate('{{ $day['key'] }}')" aria-label="{{ $day['aria'] }}" aria-pressed="{{ $day['selected'] ? 'true' : 'false' }}">{{ $day['n'] }}</button>
                @else
                    <span wire:key="d-{{ $day['key'] }}" class="dy off" role="img" aria-label="{{ $day['aria'] }}" style="display:grid;place-items:center">{{ $day['n'] }}</span>
                @endif
            @endforeach
        </div>
        <div class="legend"><span><i></i>Available</span><span><i class="o"></i>Selected</span><span><i class="x"></i>Unavailable or booked out</span></div>
    </div>

    @if ($dateLabel)
        <div style="margin-top:22px">
            <p class="lab">Start times on {{ $dateLabel }}</p>
            <div class="slots" role="group" aria-label="Start times on {{ $dateLabel }}">
                @foreach ($times as $t)
                    <button type="button" wire:key="t-{{ $t }}" class="slot {{ $time === $t ? 'on' : '' }}" wire:click="pickTime('{{ $t }}')" aria-pressed="{{ $time === $t ? 'true' : 'false' }}">{{ \App\Support\Duration::clock($t) }}</button>
                @endforeach
            </div>
            @if ($time)
                <p class="muted" style="margin-top:14px">You picked <b style="color:#2A1C15">{{ $dateLabel }} at {{ \App\Support\Duration::clock($time) }}</b>. Finishes around {{ \App\Support\Duration::clock(\App\Models\WeeklyHour::toMinutes($time) + $this->minutes()) }}.</p>
            @endif
        </div>
    @endif
</div>
