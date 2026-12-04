{{-- Find a stylist (prototype "find" view). Filters live in the FindStylists Livewire component. --}}
<x-layouts.store title="Find a stylist" nav="find">
    <main class="wrap">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>Find a stylist</span></div>
            <h1>Find your stylist</h1>
            <p class="muted" style="margin-top:12px;max-width:600px">Every stylist runs her own studio page. Compare portfolios, prices and availability, then book directly.</p>
        </div>
        <livewire:find-stylists />
    </main>
</x-layouts.store>
