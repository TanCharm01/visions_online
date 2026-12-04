<x-layouts.dashboard title="Stylist dashboard" area="studio" active="overview">
    <div class="adm-t">
        <div><span class="eyebrow">Stylist dashboard</span><h1>Hello, {{ auth()->user()->firstName() }}</h1></div>
    </div>
    <div class="panel">
        <h3>Your dashboard</h3>
        <p class="muted">Bookings, services, portfolio, availability and your profile page will appear here.</p>
    </div>
</x-layouts.dashboard>
