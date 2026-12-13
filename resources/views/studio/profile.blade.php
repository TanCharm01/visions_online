{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/profile.blade.php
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
{{-- Stylist "My profile page" (prototype provider dashboard). --}}
<x-layouts.dashboard title="My profile page" area="studio" active="profile">
    <div class="adm-t">
        <div><h1>My profile page</h1><p class="muted">What clients see on your page.</p></div>
        <a class="btn ghost" href="{{ route('stylists.show', $stylist) }}" target="_blank" rel="noopener">Preview as client</a>
    </div>

    <form method="POST" action="{{ route('studio.profile.update') }}" class="fm" style="max-width:820px" novalidate
          x-data="{ house: {{ old('offers_house_call', $stylist->offers_house_call) ? 'true' : 'false' }} }">
        @csrf @method('PUT')

        <div class="row2">
            <div class="fg">
                <label for="pf-name">Business name</label>
                <input id="pf-name" class="in @error('business_name') err @enderror" name="business_name" maxlength="80" required value="{{ old('business_name', $stylist->business_name) }}" @error('business_name') aria-invalid="true" aria-describedby="business_name-error" @enderror>
                <x-field-error for="business_name" />
            </div>
            <div class="fg">
                <label for="pf-area">Area</label>
                <select id="pf-area" class="sel" name="area">
                    @foreach (config('visions.catalogue.areas') as $a)
                        <option @selected(old('area', $stylist->area) === $a)>{{ $a }}</option>
                    @endforeach
                </select>
                <x-field-error for="area" />
            </div>
        </div>

        <div class="fg">
            <label for="pf-tag">Tagline</label>
            <input id="pf-tag" class="in @error('tagline') err @enderror" name="tagline" maxlength="120" value="{{ old('tagline', $stylist->tagline) }}" placeholder="e.g. Neat, long-lasting knotless braids">
            <x-field-error for="tagline" />
        </div>

        <div class="fg">
            <label for="pf-bio">Bio</label>
            <textarea id="pf-bio" class="ta @error('bio') err @enderror" style="min-height:130px" name="bio" maxlength="1500">{{ old('bio', $stylist->bio) }}</textarea>
            <x-field-error for="bio" />
        </div>

        <fieldset style="border:0;padding:0;margin:0">
            <legend class="lab" style="margin-bottom:8px">Where you work</legend>
            <div style="display:flex;gap:22px;flex-wrap:wrap">
                <label style="display:flex;gap:8px;align-items:center">
                    <input type="hidden" name="offers_studio" value="0">
                    <input type="checkbox" name="offers_studio" value="1" @checked(old('offers_studio', $stylist->offers_studio))> At my studio
                </label>
                <label style="display:flex;gap:8px;align-items:center">
                    <input type="hidden" name="offers_house_call" value="0">
                    <input type="checkbox" name="offers_house_call" value="1" x-model="house" @checked(old('offers_house_call', $stylist->offers_house_call))> House calls
                </label>
            </div>
            <x-field-error for="offers_studio" />
        </fieldset>

        <div class="row2" x-show="house" @if (! old('offers_house_call', $stylist->offers_house_call)) style="display:none" @endif>
            <div class="fg">
                <label for="pf-travel">House-call travel fee (USD)</label>
                <input id="pf-travel" class="in @error('travel_fee') err @enderror" name="travel_fee" inputmode="decimal" value="{{ old('travel_fee', $stylist->travel_fee / 100) }}">
                <x-field-error for="travel_fee" />
            </div>
            <div class="fg">
                <label for="pf-cover">Areas you travel to</label>
                <input id="pf-cover" class="in @error('coverage_areas') err @enderror" name="coverage_areas" maxlength="255" value="{{ old('coverage_areas', $stylist->coverage_areas) }}" placeholder="e.g. Oxon Hill, National Harbor">
                <x-field-error for="coverage_areas" />
            </div>
        </div>

        <div><button class="btn" type="submit">Save profile</button></div>
    </form>
</x-layouts.dashboard>
