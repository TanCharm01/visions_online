{{-- Home. Slice 1 ships the hero and search; stylist sections arrive in slice 3. --}}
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
                </div>
                <div class="hero-art">
                    <x-art style-key="knotless" :variant="1" class="arch" :orbs="2" tag="Photo placeholder" style="position:relative" />
                    <div class="spin" aria-hidden="true">Studio or doorstep</div>
                </div>
            </div>
        </section>

        <div class="strip"><div class="strip-in"><span>Braids</span><span>Cornrows</span><span>Twists &amp; Locs</span><span>Natural hair</span><span>Updos &amp; styling</span></div></div>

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
    </main>
</x-layouts.store>
