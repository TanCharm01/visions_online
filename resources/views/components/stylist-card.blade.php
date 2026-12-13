{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/stylist-card.blade.php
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
{{-- Stylist card (prototype .pcard). `detailed` adds the review count, tagline and "View profile". --}}
{{-- `area` is the searched area: a stylist based elsewhere who matched by travelling there says so. --}}
@props(['stylist', 'next', 'detailed' => false, 'area' => ''])
@php($travelsTo = $area !== '' && $stylist->area !== $area && $stylist->offers_house_call ? $area : null)
<a href="{{ route('stylists.show', $stylist) }}" {{ $attributes->merge(['class' => 'pcard']) }}>
    <x-art :style-key="$stylist->cover_art" class="cov" :orbs="1" style="position:relative" />
    <x-avatar :name="$stylist->business_name" :colour="$stylist->avatar_colour" />
    <div class="pcard-b">
        <h3>{{ $stylist->business_name }}</h3>
        <div class="rt1">
            <span class="star" aria-hidden="true">★</span><b>{{ $stylist->ratingLabel() }}</b>
            @if ($detailed)<span>({{ $stylist->reviewCountLabel() }})</span>@endif
            <span>· {{ $stylist->area }}</span>
            <span class="sr-only">Rated {{ $stylist->ratingLabel() }} from {{ $stylist->reviewCountLabel() }}.</span>
        </div>
        <div class="badges">
            @if ($stylist->offers_studio)<span class="bdg"><x-icon name="store" />At studio</span>@endif
            @if ($travelsTo)
                <span class="bdg h"><x-icon name="home" />Travels to {{ $travelsTo }}</span>
            @elseif ($stylist->offers_house_call)
                <span class="bdg h"><x-icon name="home" />House calls</span>
            @endif
        </div>
        @if ($detailed)<p class="muted" style="font-size:14.5px">{{ $stylist->tagline }}</p>@endif
        <div class="nxt">Next available {{ $next }}</div>
        @if ($detailed)
            <div style="display:flex;justify-content:space-between;align-items:center">
                <span class="price">From <b>{{ money($stylist->fromPrice()) }}</b></span>
                <span class="btn ghost sm" aria-hidden="true">View profile</span>
            </div>
        @else
            <div class="price">From <b>{{ money($stylist->fromPrice()) }}</b></div>
        @endif
    </div>
</a>
