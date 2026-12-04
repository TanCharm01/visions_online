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

        <x-art :style-key="$stylist->cover_art" :variant="1" class="pv-cover" :orbs="2" tag="Cover photo placeholder" style="position:relative" />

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
            <div x-data="profileTabs(@js(array_keys($tabs)), @js($tab))">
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
                            <p class="muted" style="font-size:13px;margin-top:14px">Illustrations are shown until the stylist uploads her own photos.</p>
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

                {{-- Availability (the booking calendar replaces this in the next slice) --}}
                <section role="tabpanel" id="panel-availability" aria-labelledby="tab-availability" tabindex="0" x-show="tab === 'availability'" @if ($tab !== 'availability') style="display:none" @endif>
                    <h2 style="font-size:32px;margin-bottom:6px">Availability</h2>
                    <p class="muted" style="margin-bottom:20px">
                        @if ($next)
                            Next available <b style="color:#2A1C15">{{ $next->format('l j F') }}</b>. Start times depend on how long your service takes.
                        @else
                            No open dates in the next few weeks.
                        @endif
                    </p>
                    <div class="hours">
                        @foreach ($week as $row)
                            <div>
                                <span>{{ $row['day'] }}</span>
                                @if ($row['hours'])
                                    <span>{{ \App\Support\Duration::clock($row['hours']->start_time) }} to {{ \App\Support\Duration::clock($row['hours']->end_time) }}</span>
                                @else
                                    <span class="off">Closed</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <p class="muted" style="font-size:13px;margin-top:12px">Times show the first start and the latest finish.</p>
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
                        <p class="muted">A {{ config('visions.pricing.deposit_percent') }}% deposit secures your time, or you can pay in full. A {{ config('visions.pricing.booking_fee_percent') }}% booking fee is added to the service price. Cancellation terms are set by the platform owner.</p>
                    </div>
                </section>
            </div>

            <aside class="bkc" aria-labelledby="book-h">
                <h2 id="book-h" style="font-size:28px">Book {{ $stylist->firstName() }}</h2>
                <div class="st">
                    <span class="lab"><b>Services</b><span class="muted">from {{ money($stylist->fromPrice()) }}</span></span>
                    <span class="muted" style="font-size:14.5px">{{ $stylist->activeServices->pluck('name')->implode(', ') }}</span>
                </div>
                <div class="st">
                    <span class="lab"><b>Where</b></span>
                    <div class="opt {{ $stylist->offers_studio ? '' : 'dis' }}" style="margin:0;padding:12px 14px"><span><b>At the studio</b><small>{{ $stylist->offers_studio ? $stylist->area : 'Not offered by this stylist' }}</small></span></div>
                    <div class="opt {{ $stylist->offers_house_call ? '' : 'dis' }}" style="margin:0;padding:12px 14px"><span><b>House call</b><small>{{ $stylist->offers_house_call ? '+ '.money($stylist->travel_fee).' travel fee' : 'Not offered by this stylist' }}</small></span></div>
                </div>
                <div class="st">
                    <span class="lab"><b>Next available</b></span>
                    <span>{{ $next?->format('l j F') ?? 'No open dates soon' }}</span>
                </div>
                <button type="button" class="btn block" disabled aria-disabled="true">Online booking opens soon</button>
                <p class="muted" style="font-size:13px;text-align:center">Nothing is charged yet. {{ $stylist->firstName() }} confirms your request after payment.</p>
            </aside>
        </div>
    </main>

    @push('scripts')
        <script>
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
                    move(step) {
                        const i = this.keys.indexOf(this.tab);
                        this.go((i + step + this.keys.length) % this.keys.length);
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.store>
