{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/logo.blade.php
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
@props(['sub' => 'braid bar', 'size' => null, 'light' => false, 'href' => null])
@php($classes = trim('logo '.($size === 'sm' ? 'sm ' : '').($light ? 'light' : '')))
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }} aria-label="Visions Braid Bar home">
        <span class="logo-v">Visions</span><span class="logo-s">{{ $sub }}</span>
    </a>
@else
    <span {{ $attributes->merge(['class' => $classes]) }}>
        <span class="logo-v">Visions</span><span class="logo-s">{{ $sub }}</span>
    </span>
@endif
