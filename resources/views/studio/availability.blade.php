{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/availability.blade.php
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
<x-layouts.dashboard title="Availability" area="studio" active="availability">
    @if (auth()->user()->stylist)
        <livewire:studio.availability-editor />
    @else
        <div class="adm-t"><div><h1>Availability</h1></div></div>
        <div class="panel"><p class="muted">Your stylist page has not been set up yet. Availability opens once the Visions team approves your application.</p></div>
    @endif
</x-layouts.dashboard>
