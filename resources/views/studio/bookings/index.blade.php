{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/bookings/index.blade.php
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
{{-- Stylist bookings table (prototype provider "Bookings"), split into tabs. --}}
<x-layouts.dashboard title="Bookings" area="studio" active="bookings">
    <div class="adm-t">
        <div><h1>Bookings</h1><p class="muted">Paid requests and appointments. Accept or decline new requests promptly.</p></div>
    </div>

    <nav class="chips" aria-label="Booking filters" style="margin-bottom:18px">
        @foreach ($tabs as $key => [$label])
            <a class="chip-b {{ $tab === $key ? 'on' : '' }}" style="display:inline-flex;align-items:center;gap:8px" href="{{ route('studio.bookings.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>
                {{ $label }} <span style="opacity:.7">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="panel">
        @if ($bookings->isEmpty())
            <p class="muted">{{ $tab === 'requests' ? "You're all caught up. New paid requests appear here." : 'Nothing here yet.' }}</p>
        @else
            <div class="tbw">
                <table>
                    <thead>
                        <tr><th>Ref</th><th>Client</th><th>Service</th><th>Date &amp; time</th><th>Where</th><th>You earn</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td><a href="{{ route('studio.bookings.show', $b) }}"><b>{{ $b->reference }}</b></a></td>
                                <td>{{ $b->contact_name }}<br><span class="muted" style="font-size:13px">{{ $b->contact_phone }}</span></td>
                                <td>{{ $b->service_name }}<br><span class="muted" style="font-size:13px">{{ $b->length_label }}@if ($b->addons->isNotEmpty()) · {{ $b->addons->pluck('name')->implode(', ') }}@endif</span></td>
                                <td style="white-space:nowrap">{{ $b->starts_at->format('D j M Y') }}<br><span class="muted" style="font-size:13px">{{ $b->starts_at->format('g:i a') }} · ≈ {{ \App\Support\Duration::format($b->duration_min) }}</span></td>
                                <td><span class="tag {{ $b->isHouseCall() ? 'o' : 'b' }}">{{ $b->isHouseCall() ? 'House call' : 'Studio' }}</span>@if ($b->isHouseCall())<br><span class="muted" style="font-size:13px">{{ $b->address_area }}</span>@endif</td>
                                <td>{{ money($b->stylist_earnings) }}</td>
                                <td>
                                    <span class="tag {{ $b->status->tagClass() }}">{{ $b->isRequest() ? 'New request' : $b->status->label() }}</span>
                                    @if ($b->canBeCompleted())<br><span class="muted" style="font-size:13px">To complete</span>@endif
                                </td>
                                <td>@include('studio.bookings.partials.actions', ['booking' => $b])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px">
                    <span class="muted" style="font-size:14px">{{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}</span>
                    <span style="display:flex;gap:8px">
                        @if ($bookings->previousPageUrl())<a class="btn ghost sm" href="{{ $bookings->previousPageUrl() }}">Previous</a>@endif
                        @if ($bookings->nextPageUrl())<a class="btn ghost sm" href="{{ $bookings->nextPageUrl() }}">Next</a>@endif
                    </span>
                </div>
            @endif
        @endif
    </div>
</x-layouts.dashboard>
