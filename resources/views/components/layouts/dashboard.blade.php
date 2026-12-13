{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/components/layouts/dashboard.blade.php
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
{{-- Dashboard shell shared by the stylist studio and the platform admin (prototype .adm). --}}
@props(['title' => null, 'area' => 'studio', 'active' => 'overview'])
@php
    $user = auth()->user();
    $items = $area === 'admin'
        ? [
            ['overview', 'Overview', 'grid', route('admin.overview')],
            ['applications', 'Applications', 'users', route('admin.applications.index')],
            ['providers', 'Providers', 'user', route('admin.providers.index')],
            ['bookings', 'All bookings', 'cal', route('admin.bookings.index')],
            ['payouts', 'Payouts', 'wallet', route('admin.payouts.index')],
            ['security', 'Password & security', 'lock', route('admin.security')],
        ]
        : [
            ['overview', 'Overview', 'grid', route('studio.overview')],
            ['bookings', 'Bookings', 'cal', route('studio.bookings.index')],
            ['services', 'Services', 'tag', route('studio.services.index')],
            ['portfolio', 'Portfolio', 'img', route('studio.portfolio')],
            ['availability', 'Availability', 'clock', route('studio.availability')],
            ['earnings', 'Earnings', 'wallet', route('studio.earnings')],
            ['profile', 'My profile', 'user', route('studio.profile')],
            ['security', 'Password & security', 'lock', route('studio.security')],
        ];
    $requestCount = match (true) {
        $area === 'studio' && (bool) $user->stylist => \App\Models\Booking::where('stylist_id', $user->stylist->id)->requests()->count(),
        $area === 'admin' => \App\Models\Booking::requests()->count(),
        default => 0,
    };
    $applicationCount = $area === 'admin' ? \App\Models\StylistApplication::pending()->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body>
    @include('partials.svg-sprite')
    <div class="adm">
        <aside class="adm-s" aria-label="{{ $area === 'admin' ? 'Admin' : 'Stylist' }} navigation">
            <x-logo light :sub="'braid bar · '.($area === 'admin' ? 'admin' : 'stylist')" />
            @if ($area === 'studio')
                <div class="who" style="padding:4px 8px 16px;border-bottom:1px solid #4A342A;margin-bottom:10px">
                    <x-avatar :name="$user->name" size="44" />
                    <span style="font-size:14px;line-height:1.3"><b>{{ $user->name }}</b><br><span style="opacity:.7">Stylist</span></span>
                </div>
            @endif
            <nav style="display:contents">
                @foreach ($items as [$key, $label, $icon, $url])
                    <a class="nv {{ $active === $key ? 'on' : '' }}" href="{{ $url }}" @if($active === $key) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}@if ($key === 'bookings' && $requestCount)<span class="badge" style="position:static;margin-left:auto" aria-label="{{ $requestCount }} new {{ Str::plural('request', $requestCount) }}">{{ $requestCount }}</span>@endif @if ($key === 'applications' && $applicationCount)<span class="badge" style="position:static;margin-left:auto" aria-label="{{ $applicationCount }} waiting">{{ $applicationCount }}</span>@endif</a>
                @endforeach
            </nav>
            <span class="sp"></span>
            <a class="nv" href="{{ route('home') }}"><x-icon name="store" />{{ $area === 'admin' ? 'View marketplace' : 'Exit to marketplace' }}</a>
            <form method="POST" action="{{ route('sessions.others') }}" style="display:contents">
                @csrf
                <button type="submit" class="nv"><x-icon name="lock" />Sign out other devices</button>
            </form>
            <form method="POST" action="{{ route('logout') }}" style="display:contents">
                @csrf
                <button type="submit" class="nv"><x-icon name="x" />Log out</button>
            </form>
        </aside>
        <main class="adm-m" id="main">
            {{ $slot }}
        </main>
    </div>
    <x-toast />
    @stack('scripts')
    @livewireScripts
</body>
</html>
