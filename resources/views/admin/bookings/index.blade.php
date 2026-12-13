{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/admin/bookings/index.blade.php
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
{{-- Admin "All bookings": every booking, with booking and payment status controls. --}}
<x-layouts.dashboard title="All bookings" area="admin" active="bookings">
    <div class="adm-t">
        <div><h1>All bookings</h1><p class="muted">Cancelling or declining frees the stylist's time and emails the client. Use "Refunded" once you've refunded a payment.</p></div>
        <form method="GET" action="{{ route('admin.bookings.index') }}" role="search" style="display:flex;gap:8px">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input class="in" style="min-height:42px;width:240px" type="search" name="q" value="{{ $search }}" placeholder="Ref, client or stylist" aria-label="Search bookings">
            <button class="btn ghost sm" type="submit">Search</button>
        </form>
    </div>

    <nav class="chips" aria-label="Booking filters" style="margin-bottom:18px">
        @foreach ($tabs as $key => [$label])
            <a class="chip-b {{ $tab === $key ? 'on' : '' }}" style="display:inline-flex;align-items:center;gap:8px" href="{{ route('admin.bookings.index', array_filter(['tab' => $key, 'q' => $search])) }}" @if ($tab === $key) aria-current="page" @endif>
                {{ $label }} <span style="opacity:.7">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="panel">
        @if ($bookings->isEmpty())
            <p class="muted">{{ $search !== '' ? 'No bookings match "'.$search.'".' : 'Nothing here yet.' }}</p>
        @else
            <div class="tbw">
                <table>
                    <thead><tr><th>Ref</th><th>Client</th><th>Stylist</th><th>Service</th><th>When</th><th>Where</th><th>Total</th><th>Paid</th><th>Booking</th><th>Payment</th><th><span class="sr-only">Save</span></th></tr></thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td><b>{{ $b->reference }}</b><br><span class="muted" style="font-size:13px">{{ $b->created_at->format('j M') }}</span></td>
                                <td>{{ $b->contact_name }}<br><span class="muted" style="font-size:13px">{{ $b->contact_email }}</span></td>
                                <td>{{ $b->stylist->business_name }}</td>
                                <td>{{ $b->service_name }}</td>
                                <td style="white-space:nowrap">{{ $b->starts_at->format('D j M Y') }}<br><span class="muted" style="font-size:13px">{{ $b->starts_at->format('g:i a') }}</span></td>
                                <td><span class="tag {{ $b->isHouseCall() ? 'o' : 'b' }}">{{ $b->isHouseCall() ? 'House call' : 'Studio' }}</span></td>
                                <td>{{ money($b->total) }}</td>
                                <td>{{ money($b->amount_paid) }}@if ($b->refundDue() > 0)<br><span class="tag r" style="font-size:12px">Refund due</span>@endif</td>
                                @if ($b->payout_id)
                                    <td><span class="tag {{ $b->status->tagClass() }}">{{ $b->status->label() }}</span></td>
                                    <td>{{ $b->payment_status->label() }}</td>
                                    <td><span class="muted" style="font-size:13px">Paid out</span></td>
                                @else
                                    <td>
                                        <select class="sm-sel" name="status" form="bk-{{ $b->id }}" aria-label="Booking status for {{ $b->reference }}">
                                            @foreach (\App\Enums\BookingStatus::cases() as $s)
                                                <option value="{{ $s->value }}" @selected($b->status === $s)>{{ $s->label() }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select class="sm-sel" name="payment_status" form="bk-{{ $b->id }}" aria-label="Payment status for {{ $b->reference }}">
                                            @foreach (\App\Enums\PaymentStatus::cases() as $p)
                                                <option value="{{ $p->value }}" @selected($b->payment_status === $p)>{{ $p === \App\Enums\PaymentStatus::Unpaid ? 'Unpaid' : $p->label() }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <form method="POST" id="bk-{{ $b->id }}" action="{{ route('admin.bookings.update', $b) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn ghost sm" type="submit">Save</button>
                                        </form>
                                    </td>
                                @endif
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
