{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/layouts/store.blade.php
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
{{-- Customer-facing layout: top bar, sticky header, footer (prototype "showStore" views). --}}
@props(['title' => null, 'nav' => null])
@php
    $user = auth()->user();
    $accountUrl = $user ? $user->homeUrl() : route('login');
    $simulated = config('visions.payments.gateway') === 'simulated';
    $navCls = fn (string $key) => $nav === $key ? 'on' : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body>
    <a href="#main" class="sr-only sr-only-focusable btn sm" style="position:absolute;left:12px;top:12px;z-index:100">Skip to content</a>
    @include('partials.svg-sprite')

    <div class="topbar">
        @if ($simulated)
            <b>Demo mode</b> · Payments are simulated. Prices are in US dollars.
        @else
            Book braiders and hair stylists online · Prices in US dollars
        @endif
    </div>

    <header class="hdr" x-data="{ menu: false }">
        <div class="wrap hdr-in">
            <x-logo :href="route('home')" />
            <nav class="nav" aria-label="Main">
                <a href="{{ route('stylists.index') }}" class="{{ $navCls('find') }}">Find a Stylist</a>
                <a href="{{ route('home') }}#how-it-works" class="{{ $navCls('home') }}">How it works</a>
                <a href="{{ route('become') }}" class="{{ $navCls('become') }}">Become a Provider</a>
            </nav>
            <div class="hdr-act">
                <a class="ib" href="{{ route('stylists.index') }}" aria-label="Search stylists"><x-icon name="search" /></a>
                <a class="ib" href="{{ $accountUrl }}" aria-label="{{ $user ? 'My account' : 'Log in' }}"><x-icon name="user" /></a>
                <a class="btn sm dark hidden sm:inline-flex" style="margin-left:6px" href="{{ route('stylists.index') }}">Book a stylist</a>
                <button type="button" class="ib burger" aria-label="Menu" :aria-expanded="menu.toString()" aria-controls="mnav" @click="menu = !menu"><x-icon name="menu" /></button>
            </div>
        </div>
        <nav id="mnav" class="mnav" :class="{ 'open': menu }" aria-label="Mobile">
            <a href="{{ route('stylists.index') }}">Find a stylist</a>
            <a href="{{ route('home') }}#how-it-works">How it works</a>
            <a href="{{ route('become') }}">Become a provider</a>
            <a href="{{ $accountUrl }}">{{ $user ? 'My account' : 'Log in' }}</a>
        </nav>
    </header>

    <div id="main" tabindex="-1">
        {{ $slot }}
    </div>

    <footer class="ftr">
        <div class="wrap">
            <div class="ftr-g">
                <div>
                    <x-logo light />
                    <p style="margin-top:16px;max-width:300px;opacity:.85">{{ config('visions.brand.tagline') }}</p>
                    <p style="margin-top:16px">
                        <a href="{{ config('visions.brand.instagram') }}" target="_blank" rel="noopener" style="display:inline-flex;gap:8px;align-items:center"><x-icon name="ig" size="20" />Instagram</a>
                        &nbsp; <a href="{{ config('visions.brand.facebook') }}" target="_blank" rel="noopener" style="display:inline">Facebook</a>
                    </p>
                </div>
                <div>
                    <h4>Clients</h4>
                    <a href="{{ route('stylists.index') }}">Find a stylist</a>
                    <a href="{{ route('stylists.index', ['mode' => 'house']) }}">House-call stylists</a>
                    <a href="{{ $user ? $accountUrl : route('login') }}">My bookings</a>
                </div>
                <div>
                    <h4>Stylists</h4>
                    <a href="{{ route('become') }}">Become a provider</a>
                    <a href="{{ $user?->isStylist() ? route('studio.overview') : route('login') }}">Stylist dashboard</a>
                    @if ($user?->isAdmin())
                        <a href="{{ route('admin.overview') }}">Platform admin</a>
                    @endif
                </div>
                <div>
                    <h4>Contact</h4>
                    <p>
                        <a href="mailto:{{ config('visions.brand.contact_email') }}" style="display:inline">{{ config('visions.brand.contact_email') }}</a><br>
                        {{ config('visions.brand.contact_phone') }}
                    </p>
                </div>
            </div>
            <div class="ftr-b">
                <span>&copy; {{ now()->year }} {{ config('visions.brand.name') }}. <a href="{{ route('privacy') }}" style="display:inline">Privacy</a> · <a href="{{ route('terms') }}" style="display:inline">Terms</a></span>
                @if ($simulated)<span>Demo data, simulated payments.</span>@endif
            </div>
        </div>
    </footer>

    <x-toast />
    @stack('scripts')
    @livewireScripts
</body>
</html>
