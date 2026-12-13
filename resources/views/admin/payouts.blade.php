{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/admin/payouts.blade.php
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
{{-- Admin "Payouts": what each stylist is owed for completed bookings, and paying it. --}}
<x-layouts.dashboard title="Payouts" area="admin" active="payouts">
    <div class="adm-t">
        <div><h1>Payouts</h1><p class="muted">Completed, paid bookings that haven't been paid out yet.</p></div>
    </div>

    <div class="note" style="margin-bottom:18px"><x-icon name="wallet" /><span>Clients pay Visions online (a deposit or in full) and pay any balance to the stylist on the day. So the payout is what Visions received online minus the commission and booking fee. Send the money yourself, then mark it paid here to keep a record.</span></div>

    <div class="panel">
        <h3>Due now</h3>
        @if ($due->isEmpty())
            <p class="muted">Nothing is due. Completed bookings appear here.</p>
        @else
            <div class="tbw">
                <table>
                    <thead><tr><th>Stylist</th><th>Completed bookings</th><th>Clients paid</th><th>Visions keeps</th><th>Stylist took on the day</th><th>Payout due</th><th><span class="sr-only">Mark paid</span></th></tr></thead>
                    <tbody>
                        @foreach ($due as $row)
                            <tr>
                                <td><b>{{ $row['stylist']->business_name }}</b></td>
                                <td>{{ $row['count'] }}</td>
                                <td>{{ money($row['gross']) }}</td>
                                <td>{{ money($row['commission']) }}</td>
                                <td>{{ money($row['collected']) }}</td>
                                <td><b>{{ money($row['due']) }}</b></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.payouts.store', $row['stylist']) }}" style="display:flex;gap:6px;align-items:center"
                                          x-data x-on:submit="if (! confirm(@js('Mark '.money($row['due']).' as paid to '.$row['stylist']->business_name.'?'))) $event.preventDefault()">
                                        @csrf
                                        <input class="in" style="min-height:38px;width:170px;padding:0 10px" name="note" maxlength="255" placeholder="Note, e.g. Zelle ref" aria-label="Payout note for {{ $row['stylist']->business_name }}">
                                        <button class="btn sm" type="submit">Mark paid</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="panel">
        <h3>Paid</h3>
        @if ($history->isEmpty())
            <p class="muted">No payouts recorded yet.</p>
        @else
            <div class="tbw">
                <table>
                    <thead><tr><th>Date</th><th>Stylist</th><th>Bookings</th><th>Amount</th><th>Note</th><th>By</th></tr></thead>
                    <tbody>
                        @foreach ($history as $p)
                            <tr>
                                <td style="white-space:nowrap">{{ $p->paid_at->format('j M Y, g:i a') }}</td>
                                <td>{{ $p->stylist->business_name }}</td>
                                <td>{{ $p->booking_count }}</td>
                                <td><b>{{ money($p->amount) }}</b></td>
                                <td>{{ $p->note ?? '—' }}</td>
                                <td>{{ $p->paidBy?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.dashboard>
