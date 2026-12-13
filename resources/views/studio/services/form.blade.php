{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/services/form.blade.php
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
{{-- Add or edit a service (prototype "Edit service" modal, as a page). --}}
@php
    $editing = $service->exists;
    $addons = old('addons', $service->addons->map(fn ($a) => ['name' => $a->name, 'price' => $a->price / 100])->all());
    $max = \App\Http\Requests\Studio\ServiceRequest::MAX_ADDONS;
@endphp
<x-layouts.dashboard :title="$editing ? 'Edit service' : 'Add a service'" area="studio" active="services">
    <div class="adm-t">
        <div><a class="link" href="{{ route('studio.services.index') }}">← Services &amp; prices</a><h1>{{ $editing ? 'Edit '.$service->name : 'Add a service' }}</h1></div>
    </div>

    <form method="POST" action="{{ $editing ? route('studio.services.update', $service) : route('studio.services.store') }}" class="fm" style="max-width:760px" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row2">
            <div class="fg">
                <label for="sv-name">Service name</label>
                <input id="sv-name" class="in @error('name') err @enderror" name="name" maxlength="80" required value="{{ old('name', $service->name) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-field-error for="name" />
            </div>
            <div class="fg">
                <label for="sv-cat">Category</label>
                <select id="sv-cat" class="sel" name="category">
                    @foreach (config('visions.catalogue.categories') as $c)
                        <option @selected(old('category', $service->category) === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                <x-field-error for="category" />
            </div>
        </div>

        <div class="row2">
            <div class="fg">
                <label for="sv-price">Starting price (USD)</label>
                <input id="sv-price" class="in @error('price') err @enderror" name="price" inputmode="decimal" required value="{{ old('price', $editing ? $service->price / 100 : '') }}" placeholder="e.g. 250" @error('price') aria-invalid="true" aria-describedby="price-error" @enderror>
                <x-field-error for="price" />
            </div>
            <div class="fg">
                <label for="sv-hours">Duration (hours)</label>
                <input id="sv-hours" class="in @error('hours') err @enderror" name="hours" inputmode="decimal" required value="{{ old('hours', $editing ? $service->duration_min / 60 : '') }}" placeholder="e.g. 4.5" @error('hours') aria-invalid="true" aria-describedby="hours-error" @enderror>
                <x-field-error for="hours" />
            </div>
        </div>

        <div class="fg">
            <label for="sv-desc">Description <span class="muted" style="font-weight:400">(optional)</span></label>
            <textarea id="sv-desc" class="ta" style="min-height:90px" name="description" maxlength="255">{{ old('description', $service->description) }}</textarea>
            <x-field-error for="description" />
        </div>

        <fieldset x-data="{ rows: @js(array_values($addons)), max: {{ $max }} }" style="border:0;padding:0;margin:0;display:grid;gap:10px">
            <legend class="lab" style="margin-bottom:6px">Add-ons <span class="muted" style="font-weight:400">(optional, e.g. curly ends or beads)</span></legend>
            <template x-for="(row, i) in rows" :key="i">
                <div style="display:grid;grid-template-columns:1fr 140px auto;gap:10px;align-items:center">
                    <input class="in" :name="`addons[${i}][name]`" x-model="row.name" maxlength="60" placeholder="Add-on name" :aria-label="`Add-on ${i + 1} name`">
                    <input class="in" :name="`addons[${i}][price]`" x-model="row.price" inputmode="decimal" placeholder="Price (USD)" :aria-label="`Add-on ${i + 1} price in dollars`">
                    <button type="button" class="link" style="color:#8A2418" @click="rows.splice(i, 1)" :aria-label="`Remove add-on ${i + 1}`">Remove</button>
                </div>
            </template>
            <div><button type="button" class="link" x-show="rows.length < max" @click="rows.push({ name: '', price: '' })">+ Add an add-on</button></div>
            @foreach (collect($errors->get('addons*'))->flatten()->unique() as $message)
                <span class="errt" role="alert">{{ $message }}</span>
            @endforeach
        </fieldset>

        <label style="display:flex;gap:10px;align-items:center">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))>
            Show this service on my public page
        </label>

        <div style="display:flex;justify-content:flex-end;gap:12px">
            <a class="btn ghost" href="{{ route('studio.services.index') }}">Cancel</a>
            <button class="btn" type="submit">Save service</button>
        </div>
    </form>
</x-layouts.dashboard>
