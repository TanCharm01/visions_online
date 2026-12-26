{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/studio/portfolio.blade.php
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
{{-- Stylist "Portfolio": photos shown on her public page. --}}
<x-layouts.dashboard title="Portfolio" area="studio" active="portfolio">
    <div class="adm-t">
        <div><h1>Portfolio</h1><p class="muted">Photos here appear on your public profile page.</p></div>
        <a class="btn ghost" href="{{ route('stylists.show', ['stylist' => $stylist, 'tab' => 'portfolio']) }}" target="_blank" rel="noopener">Preview as client</a>
    </div>

    <div class="panel">
        <form method="POST" action="{{ route('studio.portfolio.store') }}" enctype="multipart/form-data" data-max-upload-kb="{{ config('visions.uploads.max_request_kb') }}" x-data="{ n: 0 }">
            @csrf
            <div class="drop">
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Choose portfolio photos" aria-describedby="drop-help" @change="n = $event.target.files.length">
                <x-icon name="upload" style="display:block;margin:0 auto" />
                <p style="font-weight:500;margin-top:8px" x-text="n ? n + (n === 1 ? ' photo' : ' photos') + ' chosen' : 'Drop photos here or click to choose'">Drop photos here or click to choose</p>
                <p class="muted" id="drop-help" style="font-size:13.5px">Show your best work. JPG, PNG or WebP, up to 5 MB each, 10 at a time.</p>
            </div>
            @foreach (collect($errors->get('photos*'))->flatten()->unique() as $message)
                <span class="errt" role="alert" style="display:block;margin-top:10px">{{ $message }}</span>
            @endforeach
            <div style="margin-top:14px"><button class="btn" type="submit" :disabled="n === 0">Upload</button></div>
        </form>

        @if ($photos->isEmpty())
            <p class="muted" style="margin-top:18px">No photos yet.</p>
        @else
            @if ($photos->contains(fn ($p) => ! $p->path))
                <p class="muted" style="margin-top:18px;font-size:14px">Sample photos are shown on your page until you upload your own. Uploading replaces them.</p>
            @endif
            <p class="muted" style="margin-top:18px;font-size:14px">{{ $photos->whereNotNull('path')->count() }} of {{ $max }} photos</p>
            <div class="thumbs" style="gap:16px;margin-top:12px">
                @foreach ($photos as $i => $photo)
                    <div class="pic">
                        <form method="POST" action="{{ route('studio.portfolio.destroy', $photo) }}">
                            @csrf @method('DELETE')
                            <button type="submit" aria-label="Remove photo {{ $i + 1 }}">×</button>
                        </form>
                        @if ($photo->url())
                            <img src="{{ $photo->url() }}" alt="Portfolio photo {{ $i + 1 }}" style="width:92px;height:92px;border-radius:14px;object-fit:cover">
                        @else
                            <x-art :style-key="$photo->art_key ?? $stylist->cover_art" :variant="$i % 3" :seed="$i" style="width:92px;height:92px;border-radius:14px" />
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.dashboard>
