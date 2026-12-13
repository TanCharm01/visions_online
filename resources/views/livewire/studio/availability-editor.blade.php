{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/livewire/studio/availability-editor.blade.php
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
{{-- Stylist availability (prototype dashboard "Availability"): weekly days, hours, blocked dates. --}}
<div>
    <div class="adm-t">
        <div><h1>Availability</h1><p class="muted">Clients see this calendar on your public page.</p></div>
        <a class="btn ghost" href="{{ route('stylists.show', ['stylist' => $stylist, 'tab' => 'availability']) }}" target="_blank" rel="noopener">Preview as client</a>
    </div>

    <p class="sr-only" role="status" aria-live="polite">{{ $saved }}</p>

    <div class="panel">
        <h3>Weekly hours</h3>
        <p class="muted" style="margin-bottom:14px">Choose the days you work.</p>
        <div class="wk" role="group" aria-label="Working days">
            @foreach ([0, 1, 2, 3, 4, 5, 6] as $weekday)
                @php $on = in_array($weekday, $working, true); @endphp
                <button type="button" wire:key="wd-{{ $weekday }}" class="{{ $on ? 'on' : '' }}" wire:click="toggleDay({{ $weekday }})"
                    aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="{{ \App\Models\WeeklyHour::DAY_NAMES[$weekday] }}">
                    <b aria-hidden="true">{{ substr(\App\Models\WeeklyHour::DAY_NAMES[$weekday], 0, 3) }}</b><span aria-hidden="true">{{ $on ? 'Open' : 'Off' }}</span>
                </button>
            @endforeach
        </div>
        <div class="row2" style="margin-top:18px;max-width:480px">
            <div class="fg">
                <label for="as1">Start time</label>
                <select id="as1" class="sel" wire:model.live="start">
                    @foreach (\App\Livewire\Studio\AvailabilityEditor::STARTS as $t)<option value="{{ $t }}">{{ \App\Support\Duration::clock($t) }}</option>@endforeach
                </select>
            </div>
            <div class="fg">
                <label for="as2">Last finish</label>
                <select id="as2" class="sel" wire:model.live="end" aria-describedby="as2-err">
                    @foreach (\App\Livewire\Studio\AvailabilityEditor::ENDS as $t)<option value="{{ $t }}">{{ \App\Support\Duration::clock($t) }}</option>@endforeach
                </select>
                @error('end')<p id="as2-err" class="err" style="color:#B23A2A;font-size:13.5px;margin-top:6px">{{ $message }}</p>@enderror
            </div>
        </div>
        <p class="muted" style="font-size:13.5px;margin-top:10px">Clients can only pick start times that let the whole appointment finish by your last finish time.</p>
    </div>

    <div class="panel">
        <h3>Days off and booked-out dates</h3>
        <p class="muted" style="margin-bottom:14px">Click a date to block it. Click again to reopen it.</p>
        <div class="cal" style="border:0;padding:0;max-width:460px">
            <div class="cal-h">
                <button type="button" class="ib" aria-label="Previous month" wire:click="previousMonth" @disabled(! $canGoBack)><x-icon name="chev" /></button>
                <h4 aria-live="polite">{{ $title }}</h4>
                <button type="button" class="ib" aria-label="Next month" wire:click="nextMonth" @disabled(! $canGoForward)><x-icon name="chev" style="transform:rotate(180deg)" /></button>
            </div>
            <div class="cal-g">
                @foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $dw)<span class="dw" aria-hidden="true">{{ $dw }}</span>@endforeach
                @foreach ($days as $day)
                    @if ($day === null)
                        <span class="dy blank" aria-hidden="true"></span>
                    @elseif (in_array($day['state'], ['open', 'blocked'], true))
                        <button type="button" wire:key="b-{{ $day['key'] }}" class="dy {{ $day['state'] === 'blocked' ? 'bl' : 'av2' }}"
                            wire:click="toggleBlocked('{{ $day['key'] }}')" aria-label="{{ $day['aria'] }}" aria-pressed="{{ $day['state'] === 'blocked' ? 'true' : 'false' }}">{{ $day['n'] }}</button>
                    @else
                        <span wire:key="b-{{ $day['key'] }}" class="dy off" role="img" aria-label="{{ $day['aria'] }}" style="display:grid;place-items:center">{{ $day['n'] }}</span>
                    @endif
                @endforeach
            </div>
            <div class="legend"><span><i></i>Open</span><span><i class="x"></i>Closed or blocked</span></div>
        </div>
    </div>
</div>
