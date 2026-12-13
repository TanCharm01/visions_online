{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/livewire/availability-calendar.blade.php
    AI Contribution: 65% AI-Assisted | 35% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade markup, loops, conditionals and Livewire/Alpine bindings
        that turn my prototype screen into a working view.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts handled the expected path well but missed some edge
        cases (tampered or non-scalar input, double submits, missing ownership checks), so every
        change was reviewed, run against the Pest test suite and tested by hand in the browser
        before it was committed.

    Independent Contribution:
      - What: I specified and drove the UI/UX design, page structure, copy, icons and brand
        look, all from my HTML prototype. I also reviewed, tested and debugged this file by hand
        before each commit.
      - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
        that I understand, can defend and can maintain every part of the code I submit.
--}}
{{-- Customer availability calendar (prototype profile "Availability" tab). --}}
<div>
    <h2 style="font-size:32px;margin-bottom:6px">Availability</h2>
    <p class="muted" style="margin-bottom:20px">Pick a day, then a start time. Times shown fit your {{ $durationLabel }} appointment. Change the service or hair length on the booking card.</p>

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
