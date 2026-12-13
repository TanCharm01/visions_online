{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/pages/home.blade.php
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
{{-- Home (prototype "home" view). --}}
<x-layouts.store nav="home">
    <main>
        <section class="hero">
            <div class="wrap hero-g">
                <div>
                    <span class="eyebrow">The marketplace for hair stylists and the people who love them</span>
                    <h1>Your stylist. <em>Your place.</em> Your time.</h1>
                    <p class="lead">Browse braiders and hair pros, see their real work and open dates, then book them at their studio or at your door.</p>
                    <form class="sc" role="search" method="GET" action="{{ route('stylists.index') }}">
                        <div>
                            <label for="hs1">Service</label>
                            <select id="hs1" name="category" class="sel">
                                <option value="">Any service</option>
                                @foreach (config('visions.catalogue.categories') as $cat)<option>{{ $cat }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="hs2">Where</label>
                            <select id="hs2" name="mode" class="sel">
                                <option value="">Studio or house call</option>
                                <option value="studio">At a studio</option>
                                <option value="house">House call</option>
                            </select>
                        </div>
                        <div>
                            <label for="hs3">Area</label>
                            <select id="hs3" name="area" class="sel">
                                <option value="">Anywhere</option>
                                @foreach (config('visions.catalogue.areas') as $area)<option>{{ $area }}</option>@endforeach
                            </select>
                        </div>
                        <button class="btn" type="submit">Find stylists</button>
                    </form>
                    @if ($stylists->isNotEmpty())
                        <div class="hero-meta" style="align-items:center">
                            <div class="avs" aria-hidden="true">
                                @foreach ($stylists->take(4) as $s)<i style="background:{{ $s->avatar_colour }}">{{ $s->initial() }}</i>@endforeach
                            </div>
                            <div><b>{{ $stylists->count() }} {{ str('stylist')->plural($stylists->count()) }}</b>on the platform</div>
                        </div>
                    @endif
                </div>
                <div class="hero-art">
                    <x-art :style-key="$hero?->cover_art ?? 'knotless'" :variant="1" class="arch" :orbs="2" tag="Photo placeholder" style="position:relative" />
                    <div class="spin" aria-hidden="true">Studio or doorstep</div>
                    @if ($hero)
                        <a class="float" href="{{ route('stylists.show', $hero) }}">
                            <x-avatar :name="$hero->business_name" :colour="$hero->avatar_colour" :size="46" />
                            <div><small>{{ $hero->business_name }} · {{ $hero->area }}</small><b>Next available {{ $directory->nextLabel($hero) }}</b></div>
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <div class="strip"><div class="strip-in"><span>Braids</span><span>Cornrows</span><span>Twists &amp; Locs</span><span>Natural hair</span><span>Updos &amp; styling</span></div></div>

        @if ($top->isNotEmpty())
            <section class="sec">
                <div class="wrap">
                    <div class="sec-h">
                        <div><span class="eyebrow">Meet the stylists</span><h2>Top-rated this month</h2></div>
                        <a class="btn ghost sm" href="{{ route('stylists.index') }}">See all stylists</a>
                    </div>
                    <div class="pg four" style="padding-bottom:0">
                        @foreach ($top as $s)
                            <x-stylist-card :stylist="$s" :next="$directory->nextLabel($s)" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="sec" style="background:#F2E8DA">
            <div class="wrap">
                <div class="sec-h"><div><span class="eyebrow">Your choice</span><h2>Two ways to get styled</h2></div></div>
                <div class="ways">
                    <div class="way" style="background:#2A1C15;color:#FAF6F0">
                        <x-art style-key="goddess" />
                        <span class="eyebrow" style="color:#F4B7A3">At a studio</span>
                        <h3>Visit your stylist</h3>
                        <p style="opacity:.85">Relax in the stylist's own space, with everything set up and ready for a long, comfortable sitting.</p>
                        <a class="btn light" href="{{ route('stylists.index', ['mode' => 'studio']) }}">Browse studios</a>
                    </div>
                    <div class="way" style="background:#F6D9C9">
                        <x-art style-key="passion" />
                        <span class="eyebrow">House call</span>
                        <h3>We come to you</h3>
                        <p class="muted">Skip the traffic. Choose a stylist who travels, enter your address at checkout and see the travel fee upfront.</p>
                        <a class="btn dark" href="{{ route('stylists.index', ['mode' => 'house']) }}">Find house-call stylists</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="sec">
            <div class="wrap">
                <div class="sec-h"><div><span class="eyebrow">Browse by service</span><h2>What are you after?</h2></div></div>
                <div class="grid4 cats5">
                    @foreach ($categories as $c)
                        <a class="cat-t" style="aspect-ratio:3/4.2" href="{{ route('stylists.index', ['category' => $c['name']]) }}">
                            <x-art :style-key="\App\Support\Art::forCategory($c['name'])" :orbs="1" />
                            <div class="lbl"><h3 style="font-size:26px">{{ $c['name'] }}</h3><span>{{ $c['count'] }} {{ str('stylist')->plural($c['count']) }}</span></div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="sec tight" id="how-it-works" style="background:#F2E8DA">
            <div class="wrap intro-g">
                <div>
                    <span class="eyebrow">How it works</span>
                    <h2 style="font-size:clamp(34px,4.4vw,56px);margin:12px 0 8px">Booked in four steps.</h2>
                    <div class="how">
                        <div><span class="n">1</span><p><b>Find your stylist</b><span>Filter by service, area, price and whether she comes to you.</span></p></div>
                        <div><span class="n">2</span><p><b>Check her work and dates</b><span>Browse her portfolio, services and live availability calendar.</span></p></div>
                        <div><span class="n">3</span><p><b>Choose where and when</b><span>Studio or house call, plus a date and time that suit you.</span></p></div>
                        <div><span class="n">4</span><p><b>Pay and get confirmed</b><span>Pay a deposit or in full. Your stylist confirms your booking.</span></p></div>
                    </div>
                </div>
                <div class="band" style="background:#2A1C15;color:#FAF6F0;display:block">
                    <span class="eyebrow" style="color:#F4B7A3">For stylists</span>
                    <h2 style="margin:10px 0 14px">Grow your braiding business with Visions.</h2>
                    <p style="opacity:.85;margin-bottom:24px">Get your own profile page, show off your portfolio, set your own prices and availability, and get paid through the platform.</p>
                    <a class="btn light" href="{{ route('become') }}">Become a Provider</a>
                </div>
            </div>
        </section>

        @if ($testimonials->isNotEmpty())
            <section class="sec">
                <div class="wrap">
                    <div class="sec-h"><div><span class="eyebrow">Kind words</span><h2>Loved by clients</h2></div></div>
                    <div class="grid3">
                        @foreach ($testimonials as $t)
                            <figure class="tcard" style="margin:0">
                                <div class="stars" role="img" aria-label="{{ $t->rating }} out of 5 stars">{{ str_repeat('★', $t->rating) }}</div>
                                <blockquote class="q" style="margin:0">{{ $t->body }}</blockquote>
                                <figcaption style="display:flex;gap:12px;align-items:center">
                                    <span class="ava" aria-hidden="true">{{ mb_substr($t->reviewerName(), 0, 1) }}</span>
                                    <span><b>{{ $t->reviewerName() }}</b><br><span class="muted" style="font-size:14px">{{ $t->service_name }} with <a href="{{ route('stylists.show', $t->stylist) }}" style="text-decoration:underline">{{ $t->stylist->business_name }}</a></span></span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>
</x-layouts.store>
