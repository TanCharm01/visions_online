<div>
    <div class="tools" style="align-items:flex-end">
        <div class="srch">
            <x-icon name="search" />
            <input class="in" type="search" placeholder="Search by name or style" aria-label="Search stylists" wire:model.live.debounce.300ms="q">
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
            Up to <b x-text="$wire.max >= {{ $sliderMax }} ? 'Any price' : 'GHS ' + Number($wire.max).toLocaleString('en-US')">{{ $max >= $sliderMax ? 'Any price' : money($max * 100) }}</b>
            <input type="range" min="{{ $sliderMin }}" max="{{ $sliderMax }}" step="50" wire:model.live.debounce.250ms="max" aria-label="Maximum starting price">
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
            <x-stylist-card :stylist="$s" :next="$directory->nextLabel($s)" detailed wire:key="stylist-{{ $s->id }}" />
        @endforeach
    </div>
</div>
