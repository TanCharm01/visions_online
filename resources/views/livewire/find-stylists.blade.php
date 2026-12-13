{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/livewire/find-stylists.blade.php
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
<div>
    <div class="tools" style="align-items:flex-end">
        <div class="srch">
            <x-icon name="search" />
            <input class="in" type="search" placeholder="Search by name, style or area" aria-label="Search stylists" wire:model.live.debounce.300ms="q">
        </div>
        <div class="chips" role="group" aria-label="Where">
            @foreach ($modes as $value => $label)
                <button type="button" class="chip-b {{ $mode === $value ? 'on' : '' }}" aria-pressed="{{ $mode === $value ? 'true' : 'false' }}" wire:click="setMode('{{ $value }}')">{{ $label }}</button>
            @endforeach
        </div>
        <select class="sel" style="width:auto;min-width:160px;border-radius:999px" aria-label="Area" wire:model.live="area">
            <option value="">All areas</option>
            @foreach (config('visions.catalogue.areas') as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
        </select>
        <label class="rng" x-data>
            Up to <b x-text="$wire.max >= {{ $sliderMax }} ? 'Any price' : '$' + Number($wire.max).toLocaleString('en-US')">{{ $max >= $sliderMax ? 'Any price' : money($max * 100) }}</b>
            <input type="range" min="{{ $sliderMin }}" max="{{ $sliderMax }}" step="25" wire:model.live.debounce.250ms="max" aria-label="Maximum starting price">
        </label>
        <select class="sel" style="width:auto;min-width:190px;border-radius:999px" aria-label="Sort" wire:model.live="sort">
            @foreach ($sorts as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
    </div>

    <div class="chips" style="margin:-8px 0 22px" role="group" aria-label="Service">
        @foreach (['' => 'All services'] + array_combine(config('visions.catalogue.categories'), config('visions.catalogue.categories')) as $value => $label)
            <button type="button" class="chip-b {{ $category === $value ? 'on' : '' }}" aria-pressed="{{ $category === $value ? 'true' : 'false' }}" wire:click="setCategory(@js($value))">{{ $label }}</button>
        @endforeach
    </div>

    <p class="muted" style="margin:0 0 24px;font-size:14px" role="status" aria-live="polite">
        {{ $results->count() }} {{ str('stylist')->plural($results->count()) }}
        <span wire:loading class="sr-only">Updating results</span>
    </p>

    @if ($results->isEmpty())
        <div class="empty" style="margin-bottom:90px">
            <h3>No stylists match yet</h3>
            <p class="muted" style="margin-bottom:20px">Try a wider area or remove a filter.</p>
            <button type="button" class="btn ghost" wire:click="resetFilters">Clear filters</button>
        </div>
    @endif

    <div class="pg" wire:loading.class="opacity-60">
        @foreach ($results as $s)
            <x-stylist-card :stylist="$s" :next="$directory->nextLabel($s)" :area="$place" detailed wire:key="stylist-{{ $s->id }}" />
        @endforeach
    </div>
</div>
