{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/admin/overview.blade.php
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
{{-- Admin home (prototype "Marketplace overview"). --}}
<x-layouts.dashboard title="Marketplace overview" area="admin" active="overview">
    <div class="adm-t">
        <div><span class="eyebrow">Platform owner</span><h1>Marketplace overview</h1></div>
        <span class="muted" style="font-size:14px">{{ now()->format('F Y') }}</span>
    </div>

    <div class="kpis">
        <div class="kpi"><small>Bookings value</small><b>{{ money($value) }}</b><span>{{ $count }} paid {{ Str::plural('booking', $count) }} this month</span></div>
        <div class="kpi"><small>Platform revenue</small><b>{{ money($revenue) }}</b><span>Commission + booking fees</span></div>
        <div class="kpi"><small>Payouts due</small><b>{{ money($payoutsDue) }}</b><span>@if ($payoutsDue > 0)<a class="link" href="{{ route('admin.payouts.index') }}">Pay stylists</a>@else All stylists paid @endif</span></div>
        <div class="kpi"><small>Active stylists</small><b>{{ $activeStylists }}</b><span>Bookable now</span></div>
    </div>

    <div class="two">
        <div class="panel" style="margin:0">
            <h3>Bookings value, last 7 days</h3>
            <div class="bars" role="img" aria-label="Bookings value per day: {{ $days->map(fn ($d) => $d['label'].' '.money($d['value']))->implode(', ') }}">
                @foreach ($days as $d)
                    <div title="{{ $d['date'] }}: {{ money($d['value']) }}"><i style="height:{{ $d['height'] }}%"></i>{{ $d['label'] }}</div>
                @endforeach
            </div>
        </div>
        <div class="panel" style="margin:0">
            <h3>Top stylists</h3>
            @forelse ($top as $s)
                <div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #F0E6D8">
                    <x-avatar :name="$s->business_name" :colour="$s->avatar_colour ?? '#F6D9C9'" size="42" />
                    <div style="flex:1;font-size:14.5px"><b>{{ $s->business_name }}</b><br><span class="muted">{{ $s->area }} · {{ $s->sold_count }} {{ Str::plural('booking', $s->sold_count) }}</span></div>
                    <b>{{ money((int) $s->sold_total) }}</b>
                </div>
            @empty
                <p class="muted">No paid bookings yet.</p>
            @endforelse
        </div>
    </div>

    <div class="panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <h3 style="margin:0">Recent bookings</h3>
            <a class="link" href="{{ route('admin.bookings.index') }}">All bookings</a>
        </div>
        @if ($recent->isEmpty())
            <p class="muted">No bookings yet.</p>
        @else
            <div class="tbw" style="margin-top:12px">
                <table>
                    <thead><tr><th>Ref</th><th>Client</th><th>Stylist</th><th>Service</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recent as $b)
                            <tr>
                                <td><b>{{ $b->reference }}</b></td>
                                <td>{{ $b->contact_name }}</td>
                                <td>{{ $b->stylist->business_name }}</td>
                                <td>{{ $b->service_name }}</td>
                                <td>{{ money($b->total) }}</td>
                                <td><span class="tag {{ $b->isAwaitingPayment() ? '' : $b->status->tagClass() }}">{{ $b->adminStatusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.dashboard>
