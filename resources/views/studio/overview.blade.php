{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/overview.blade.php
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
{{-- Stylist dashboard home (prototype provider "Overview"). --}}
<x-layouts.dashboard title="Stylist dashboard" area="studio" active="overview">
    <div class="adm-t">
        <div><span class="eyebrow">Stylist dashboard</span><h1>Hello, {{ auth()->user()->firstName() }}</h1></div>
        <a class="btn ghost" href="{{ route('stylists.show', $stylist) }}">View my public page</a>
    </div>

    <div class="kpis">
        <div class="kpi"><small>Earned this month</small><b>{{ money($earnedThisMonth) }}</b><span>After {{ rtrim(rtrim($stylist->commission_rate, '0'), '.') }}% commission</span></div>
        <div class="kpi"><small>Upcoming bookings</small><b>{{ $upcomingCount }}</b><span>Confirmed</span></div>
        <div class="kpi"><small>Requests to review</small><b>{{ $requests->count() }}</b><span @if ($requests->isNotEmpty()) style="color:#7A4A0A" @endif>{{ $requests->isNotEmpty() ? 'Waiting on you' : 'All caught up' }}</span></div>
        <div class="kpi"><small>Rating</small><b>{{ $stylist->ratingLabel() }}</b><span>{{ $stylist->reviewCountLabel() }}</span></div>
    </div>

    @php
        $missing = collect([
            $stylist->activeServices()->exists() ? null : ['add a service', route('studio.services.create')],
            $stylist->weeklyHours()->exists() ? null : ['set your working hours', route('studio.availability')],
        ])->filter();
    @endphp
    @if ($missing->isNotEmpty())
        <div class="note" style="margin-bottom:18px;background:#FDF0E8"><x-icon name="info" /><span><b>Clients can't book you yet.</b> To go live,
            @foreach ($missing as [$label, $url])<a class="link" href="{{ $url }}">{{ $label }}</a>{{ $loop->last ? '.' : ' and ' }}@endforeach
        </span></div>
    @endif

    @if ($toComplete > 0)
        <div class="note" style="margin-bottom:18px"><x-icon name="check" /><span>{{ $toComplete }} past {{ Str::plural('appointment', $toComplete) }} still {{ $toComplete === 1 ? 'needs' : 'need' }} marking complete. <a class="link" href="{{ route('studio.bookings.index', ['tab' => 'past']) }}">Review past bookings</a></span></div>
    @endif

    <div class="two">
        <div class="panel" style="margin:0">
            <h3>New booking requests</h3>
            @forelse ($requests as $b)
                <div style="padding:14px 0;border-top:1px solid #F0E6D8">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                        <div>
                            <a href="{{ route('studio.bookings.show', $b) }}"><b>{{ $b->contact_name }}</b></a> · {{ $b->service_name }}<br>
                            <span class="muted" style="font-size:14px">{{ $b->starts_at->format('D j M, g:i a') }} · {{ $b->isHouseCall() ? 'House call, '.$b->address_area : 'At studio' }}</span>
                        </div>
                        <div style="text-align:right"><b>{{ money($b->stylist_earnings) }}</b><br><span class="muted" style="font-size:13px">you earn</span></div>
                    </div>
                    <div style="margin-top:10px">@include('studio.bookings.partials.actions', ['booking' => $b])</div>
                </div>
            @empty
                <p class="muted">You're all caught up.</p>
            @endforelse
        </div>

        <div class="panel" style="margin:0">
            <h3>Upcoming</h3>
            @forelse ($upcoming as $b)
                <a href="{{ route('studio.bookings.show', $b) }}" style="display:flex;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #F0E6D8">
                    <div class="dt" style="width:58px;flex:none;padding:6px 0"><b style="font-size:24px">{{ $b->starts_at->format('j') }}</b><span>{{ $b->starts_at->format('M') }}</span></div>
                    <div style="flex:1;min-width:0;font-size:14.5px"><b>{{ $b->contact_name }}</b><br><span class="muted">{{ $b->service_name }} · {{ $b->starts_at->format('g:i a') }}</span></div>
                    <span class="tag {{ $b->isHouseCall() ? 'o' : 'b' }}">{{ $b->isHouseCall() ? 'House call' : 'Studio' }}</span>
                </a>
            @empty
                <p class="muted">No confirmed appointments yet.</p>
            @endforelse
            @if ($upcomingCount > $upcoming->count())
                <p style="margin-top:10px"><a class="link" href="{{ route('studio.bookings.index', ['tab' => 'upcoming']) }}">See all {{ $upcomingCount }}</a></p>
            @endif
        </div>
    </div>

    <div class="note"><x-icon name="wallet" /><span>You earn the service price minus the platform commission ({{ rtrim(rtrim($stylist->commission_rate, '0'), '.') }}%), plus any travel fee. Visions pays you out after each completed appointment.</span></div>
</x-layouts.dashboard>
