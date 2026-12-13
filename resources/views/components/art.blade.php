{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/art.blade.php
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
{{--
    Style picture: a real photo when the style has one (App\Support\Art::PHOTOS), otherwise the illustrated placeholder.
    Usage: <x-art style-key="knotless" class="arch" :orbs="2" tag="Photo placeholder" />
    wide: for banner shapes (profile cover). The photo keeps its own shape on the right, fading into the
    style's colour, so portrait and small photos stay sharp instead of being stretched and cropped.
--}}
@props(['styleKey' => 'knotless', 'variant' => 0, 'seed' => null, 'orbs' => 0, 'tag' => null, 'wide' => false])
@php
    $seedInt = $seed === null ? null : (int) $seed;
    $photo = \App\Support\Art::photo($styleKey, $seedInt);
    $css = \App\Support\Art::style($styleKey, (int) $variant, $seed).($attributes->has('style') ? ';'.$attributes->get('style') : '');
    $classes = 'art'.($photo ? ' has-photo' : '').($photo && $wide ? ' wide' : '');
@endphp
<div {{ $attributes->except('style')->merge(['class' => $classes]) }} style="{{ $css }}">
    @if ($photo && $wide)
        <img class="photo fg" src="{{ $photo }}" alt="" decoding="async">
    @elseif ($photo)
        <img class="photo{{ \App\Support\Art::photoMirrored($seedInt) ? ' flip' : '' }}" src="{{ $photo }}" alt="" loading="lazy" decoding="async">
    @else
        @if ($orbs >= 1)<i class="orb a"></i>@endif
        @if ($orbs >= 2)<i class="orb b"></i>@endif
        <svg class="fig" aria-hidden="true" focusable="false"><use href="{{ \App\Support\Art::symbol($styleKey) }}"></use></svg>
        @if ($tag)<span class="ph-tag">{{ $tag }}</span>@endif
    @endif
    {{ $slot }}
</div>
