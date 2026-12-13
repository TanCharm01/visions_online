{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/admin/applications.blade.php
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
{{-- Admin "Provider applications" (prototype admin "Applications"). --}}
<x-layouts.dashboard title="Provider applications" area="admin" active="applications">
    <div class="adm-t">
        <div><h1>Provider applications</h1><p class="muted">Approving creates the stylist's page and turns her account into a stylist account.</p></div>
        <nav class="chips" aria-label="Application filters">
            <a class="chip-b {{ $showAll ? '' : 'on' }}" style="display:inline-flex;align-items:center;gap:8px" href="{{ route('admin.applications.index') }}" @unless ($showAll) aria-current="page" @endunless>Waiting <span style="opacity:.7">{{ $pendingCount }}</span></a>
            <a class="chip-b {{ $showAll ? 'on' : '' }}" style="display:inline-flex;align-items:center" href="{{ route('admin.applications.index', ['show' => 'all']) }}" @if ($showAll) aria-current="page" @endif>All</a>
        </nav>
    </div>

    @forelse ($applications as $a)
        <div class="panel" x-data="{ rejecting: false }">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div>
                    <h3 style="margin:0">{{ $a->business_name }}</h3>
                    <span class="muted">{{ $a->owner_name }} · {{ $a->email }} · {{ $a->phone }} · {{ $a->area }}</span><br>
                    <span class="muted" style="font-size:13px">Applied {{ $a->created_at->format('j M Y, g:i a') }}</span>
                </div>
                <span class="tag {{ $a->status->tagClass() }}" style="align-self:flex-start">{{ $a->status->label() }}</span>
            </div>
            @if ($a->bio)<p style="margin:14px 0;white-space:pre-line">{{ $a->bio }}</p>@endif
            <div class="badges" style="margin-bottom:14px">
                @foreach ($a->categories as $c)<span class="bdg">{{ $c }}</span>@endforeach
                <span class="bdg h">{{ $a->modesLabel() }}</span>
            </div>
            @if ($a->photos->isNotEmpty())
                <div class="thumbs" style="margin:0 0 16px">
                    @foreach ($a->photos as $i => $p)
                        <a href="{{ $p->url() }}" target="_blank" rel="noopener"><img src="{{ $p->url() }}" alt="Work by {{ $a->business_name }}, photo {{ $i + 1 }}"></a>
                    @endforeach
                </div>
            @else
                <p class="muted" style="font-size:14px;margin-bottom:14px">No photos uploaded.</p>
            @endif

            @if ($a->isPending())
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start">
                    <form method="POST" action="{{ route('admin.applications.approve', $a) }}">
                        @csrf
                        <button class="btn sm" type="submit">Approve &amp; create page</button>
                    </form>
                    <button class="btn ghost sm" type="button" x-show="! rejecting" @click="rejecting = true">Reject</button>
                    <form method="POST" action="{{ route('admin.applications.reject', $a) }}" x-show="rejecting" style="display:none">
                        @csrf
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <input class="in" style="min-height:38px;width:300px;padding:0 10px" name="note" maxlength="255" placeholder="Reason (optional, emailed to them)" aria-label="Reason for rejecting {{ $a->business_name }}">
                        <button class="btn dark sm" type="submit">Reject application</button>
                        <button class="link" type="button" @click="rejecting = false">Keep</button>
                        </div>
                    </form>
                </div>
            @else
                <p class="muted" style="font-size:14px">
                    {{ $a->status->label() }} {{ $a->reviewed_at?->format('j M Y') }}@if ($a->reviewer) by {{ $a->reviewer->name }}@endif.
                    @if ($a->stylist) <a class="link" href="{{ route('stylists.show', $a->stylist) }}">View her page</a>@endif
                    @if ($a->decision_note) Reason: {{ $a->decision_note }}@endif
                </p>
            @endif
        </div>
    @empty
        <div class="empty"><h3>No applications {{ $showAll ? 'yet' : 'waiting' }}</h3><p class="muted">New applications from the Become a stylist page appear here.</p></div>
    @endforelse
</x-layouts.dashboard>
