{{-- Temporary page for routes whose real screens arrive in later slices. --}}
<x-layouts.store :title="$title" :nav="request()->routeIs('stylists.*') ? 'find' : (request()->routeIs('become') ? 'become' : null)">
    <main class="wrap pg-placeholder">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>{{ $eyebrow }}</span></div>
        <h1 style="font-size:clamp(40px,5.4vw,68px);margin-top:10px">{{ $title }}</h1>
        <div class="empty" style="margin-top:34px">
            <h3>Coming soon</h3>
            <p class="muted">This page is being built in the next slice.</p>
        </div>
    </main>
</x-layouts.store>
