{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/stylists/index.blade.php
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
{{-- Find a stylist (prototype "find" view). Filters live in the FindStylists Livewire component. --}}
<x-layouts.store title="Find a stylist" nav="find">
    <main class="wrap">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>Find a stylist</span></div>
            <h1>Find your stylist</h1>
            <p class="muted" style="margin-top:12px;max-width:600px">Every stylist runs her own studio page. Compare portfolios, prices and availability, then book directly.</p>
        </div>
        <livewire:find-stylists />
    </main>
</x-layouts.store>
