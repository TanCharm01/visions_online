{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/services/index.blade.php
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
{{-- Stylist "Services & prices" (prototype provider dashboard). --}}
<x-layouts.dashboard title="Services & prices" area="studio" active="services">
    <div class="adm-t">
        <div><h1>Services &amp; prices</h1><p class="muted">Visible services appear on your public page for clients to book.</p></div>
        <a class="btn" href="{{ route('studio.services.create') }}">+ Add service</a>
    </div>

    <div class="panel">
        @if ($services->isEmpty())
            <p class="muted">You haven't added any services yet. Clients can't book you until you add one.</p>
        @else
            <div class="tbw">
                <table>
                    <thead><tr><th><span class="sr-only">Photo</span></th><th>Service</th><th>Category</th><th>Starting price</th><th>Duration</th><th>Add-ons</th><th>Visible</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($services as $s)
                            <tr>
                                <td style="width:64px"><x-art :style-key="$s->art_key" class="mini" style="width:52px;height:52px;border-radius:12px" /></td>
                                <td style="min-width:200px"><b>{{ $s->name }}</b>@if ($s->description)<br><span class="muted" style="font-size:13px">{{ Str::limit($s->description, 60) }}</span>@endif</td>
                                <td>{{ $s->category }}</td>
                                <td>{{ money($s->price) }}</td>
                                <td>{{ $s->durationLabel() }}</td>
                                <td>{{ $s->addons_count ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('studio.services.toggle', $s) }}">
                                        @csrf
                                        <button class="tg {{ $s->is_active ? 'on' : '' }}" type="submit" role="switch" aria-checked="{{ $s->is_active ? 'true' : 'false' }}" aria-label="{{ $s->name }} visible on my page"></button>
                                    </form>
                                </td>
                                <td style="white-space:nowrap">
                                    <a class="link" href="{{ route('studio.services.edit', $s) }}">Edit</a>
                                    &nbsp;
                                    <form method="POST" action="{{ route('studio.services.destroy', $s) }}" style="display:inline" x-data x-on:submit="if (! confirm('Delete this service? Existing bookings are not affected.')) $event.preventDefault()">
                                        @csrf @method('DELETE')
                                        <button class="link" type="submit" style="color:#8A2418">Delete<span class="sr-only"> {{ $s->name }}</span></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="note"><x-icon name="tag" /><span>Clients also choose a hair length (longer hair adds to the price and time) and any add-ons. Changing a price only affects new bookings.</span></div>
</x-layouts.dashboard>
