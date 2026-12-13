{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/stylists/show.blade.php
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
{{-- Stylist profile (prototype "prov" view): cover, header, tabs and the booking card. --}}
<x-layouts.store :title="$stylist->business_name" nav="find">
    <main class="wrap">
        <div class="pg-h" style="padding:30px 0 14px">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><a href="{{ route('stylists.index') }}">Stylists</a><span>/</span><span>{{ $stylist->business_name }}</span></div>
        </div>

        @if ($isPreview)
            <div class="panel" role="note" style="background:#FDF0E8;border-color:#F0CDB8">
                <b>This page is hidden.</b> Customers cannot find or open it until it is switched back on.
            </div>
        @endif

        <x-art :style-key="$stylist->cover_art" :variant="1" class="pv-cover" :orbs="2" tag="Cover photo placeholder" wide style="position:relative" />

        <div class="pv-head">
            <x-avatar :name="$stylist->business_name" :colour="$stylist->avatar_colour" />
            <div>
                <h1>{{ $stylist->business_name }}</h1>
                <div class="rt1" style="margin-top:8px">
                    <span class="star" aria-hidden="true">★</span><b>{{ $stylist->ratingLabel() }}</b>
                    <span>({{ $stylist->reviewCountLabel() }})</span>
                    <span>· {{ $stylist->area }}</span>
                </div>
            </div>
        </div>

        <div class="pv-g">
            <div x-data="profileTabs(@js(array_keys($tabs)), @js($tab))" x-on:show-tab.window="showTab($event.detail.tab)">
                <div class="ptabs" role="tablist" aria-label="About this stylist" @keydown.right.prevent="move(1)" @keydown.left.prevent="move(-1)" @keydown.home.prevent="go(0)" @keydown.end.prevent="go(keys.length - 1)">
                    @foreach ($tabs as $key => $label)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                            class="{{ $tab === $key ? 'on' : '' }}" :class="{ on: tab === '{{ $key }}' }"
                            aria-selected="{{ $tab === $key ? 'true' : 'false' }}" :aria-selected="(tab === '{{ $key }}').toString()"
                            tabindex="{{ $tab === $key ? '0' : '-1' }}" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                            @click="select('{{ $key }}')">{{ $label }}</button>
                    @endforeach
                </div>

                {{-- Services --}}
                <section role="tabpanel" id="panel-services" aria-labelledby="tab-services" tabindex="0" x-show="tab === 'services'" @if ($tab !== 'services') style="display:none" @endif>
                    <h2 style="font-size:32px;margin-bottom:6px">Services &amp; prices</h2>
                    <p class="muted" style="margin-bottom:20px">Prices are starting prices set by {{ $stylist->business_name }}. Hair length and add-ons are chosen when you book.</p>
                    @forelse ($stylist->activeServices as $service)
                        <div class="svr">
                            <x-art :style-key="$service->art_key" style="position:relative" />
                            <div>
                                <h3 style="font-size:24px">{{ $service->name }}</h3>
                                <small>{{ $service->description }}</small><br>
                                <small>≈ {{ $service->durationLabel() }} · {{ $service->category }}</small>
                            </div>
                            <div class="pr"><span>from</span>{{ money($service->price) }}</div>
                        </div>
                    @empty
                        <p class="muted">No services are listed yet.</p>
                    @endforelse
                </section>

                {{-- Portfolio --}}
                <section role="tabpanel" id="panel-portfolio" aria-labelledby="tab-portfolio" tabindex="0" x-show="tab === 'portfolio'" @if ($tab !== 'portfolio') style="display:none" @endif
                    x-data="{ open: null }" @keydown.escape.window="open = null">
                    <h2 style="font-size:32px;margin-bottom:6px">Portfolio</h2>
                    <p class="muted" style="margin-bottom:20px">Recent work by {{ $stylist->business_name }}. Tap a photo to enlarge.</p>
                    @if ($stylist->portfolioPhotos->isEmpty())
                        <p class="muted">No photos yet.</p>
                    @else
                        <div class="port">
                            @foreach ($stylist->portfolioPhotos as $i => $photo)
                                <button type="button" @click="open = {{ $i }}" aria-label="Enlarge portfolio photo {{ $i + 1 }} of {{ $stylist->portfolioPhotos->count() }}">
                                    @if ($photo->url())
                                        <img src="{{ $photo->url() }}" alt="" loading="lazy">
                                    @else
                                        <x-art :style-key="$photo->art_key ?? $stylist->cover_art" :variant="$i % 3" :seed="$i" />
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        @if ($stylist->portfolioPhotos->contains(fn ($p) => ! $p->path))
                            <p class="muted" style="font-size:13px;margin-top:14px">Sample photos are shown until the stylist uploads her own work.</p>
                        @endif

                        <template x-teleport="body">
                            <div class="ov" role="dialog" aria-modal="true" aria-label="Portfolio photo" x-show="open !== null" x-trap.noscroll="open !== null" @click.self="open = null" style="display:none">
                                <div class="lb">
                                    <button type="button" class="ib x" aria-label="Close" @click="open = null"><x-icon name="x" /></button>
                                    @foreach ($stylist->portfolioPhotos as $i => $photo)
                                        <div x-show="open === {{ $i }}">
                                            @if ($photo->url())
                                                <img src="{{ $photo->url() }}" alt="Portfolio photo {{ $i + 1 }}" style="width:100%;border-radius:22px;max-height:80vh;object-fit:contain;background:#fff">
                                            @else
                                                <x-art :style-key="$photo->art_key ?? $stylist->cover_art" :variant="$i % 3" :seed="$i" :orbs="1" style="position:relative" />
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </template>
                    @endif
                </section>

                {{-- Availability: live calendar of open days and start times --}}
                <section role="tabpanel" id="panel-availability" aria-labelledby="tab-availability" tabindex="0" x-show="tab === 'availability'" @if ($tab !== 'availability') style="display:none" @endif>
                    @if ($stylist->activeServices->isEmpty())
                        <h2 style="font-size:32px;margin-bottom:6px">Availability</h2>
                        <p class="muted">Dates open once {{ $stylist->business_name }} lists a service.</p>
                    @else
                        <livewire:availability-calendar :stylist="$stylist" />
                    @endif
                </section>

                {{-- Reviews --}}
                <section role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" tabindex="0" x-show="tab === 'reviews'" @if ($tab !== 'reviews') style="display:none" @endif>
                    <h2 style="font-size:32px;margin-bottom:6px">Reviews</h2>
                    @if ($stylist->review_count)
                        <div class="rev-h">
                            <b>{{ $stylist->ratingLabel() }}</b>
                            <span class="muted">average from {{ $stylist->reviewCountLabel() }} by clients who booked through Visions</span>
                        </div>
                    @endif
                    @forelse ($stylist->reviews as $review)
                        <article class="rev">
                            <div class="stars" role="img" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}<span style="opacity:.25">{{ str_repeat('★', 5 - $review->rating) }}</span></div>
                            <p class="serif" style="font-size:22px;margin:8px 0 12px;line-height:1.3">{{ $review->body }}</p>
                            <span class="muted" style="font-size:14px"><b style="color:#2A1C15">{{ $review->reviewerName() }}</b>@if ($review->service_name) · {{ $review->service_name }}@endif · <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('F Y') }}</time></span>
                        </article>
                    @empty
                        <p class="muted">No reviews yet. Reviews appear here after completed bookings.</p>
                    @endforelse
                </section>

                {{-- About --}}
                <section role="tabpanel" id="panel-about" aria-labelledby="tab-about" tabindex="0" x-show="tab === 'about'" @if ($tab !== 'about') style="display:none" @endif>
                    <h2 style="font-size:32px;margin-bottom:10px">About {{ $stylist->business_name }}</h2>
                    <p style="font-size:17px;max-width:640px">{{ $stylist->bio }}</p>
                    <div class="badges" style="margin:18px 0 28px">
                        @foreach ($stylist->specialties() as $specialty)<span class="bdg">{{ $specialty }}</span>@endforeach
                    </div>
                    <div class="panel">
                        <h3 style="font-size:24px">Where she works</h3>
                        @if ($stylist->offers_studio)
                            <p style="margin-bottom:8px"><b>Studio:</b> {{ $stylist->area }}. The exact address is shared once your booking is confirmed.</p>
                        @endif
                        @if ($stylist->offers_house_call)
                            <p><b>House calls:</b> {{ $stylist->coverageList()->implode(', ') }}. Travel fee {{ money($stylist->travel_fee) }}.</p>
                        @endif
                    </div>
                    <div class="panel">
                        <h3 style="font-size:24px">Booking policies</h3>
                        <p class="muted">A {{ config('visions.pricing.deposit_percent') }}% deposit secures your time, or you can pay in full. A {{ config('visions.pricing.booking_fee_percent') }}% booking fee is added to the service price. Free cancellation until your appointment starts, with a full refund (<a class="link" href="{{ route('terms') }}#cancelling">cancellation policy</a>).</p>
                    </div>
                </section>
            </div>

            <livewire:booking-card :stylist="$stylist" />
        </div>
    </main>

    @push('scripts')
        <script nonce="{{ Vite::cspNonce() }}">
            // Accessible tabs that keep ?tab= in the address bar, so a tab can be shared or refreshed.
            document.addEventListener('alpine:init', () => {
                Alpine.data('profileTabs', (keys, initial) => ({
                    keys,
                    tab: initial,
                    select(key) {
                        this.tab = key;
                        const url = new URL(window.location);
                        key === keys[0] ? url.searchParams.delete('tab') : url.searchParams.set('tab', key);
                        history.replaceState(null, '', url);
                    },
                    go(i) {
                        this.select(this.keys[i]);
                        this.$nextTick(() => document.getElementById('tab-' + this.keys[i])?.focus());
                    },
                    // The booking card's "Date & time" button opens the calendar.
                    showTab(key) {
                        this.select(key);
                        this.$nextTick(() => document.getElementById('panel-' + key)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    },
                    move(step) {
                        const i = this.keys.indexOf(this.tab);
                        this.go((i + step + this.keys.length) % this.keys.length);
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.store>
