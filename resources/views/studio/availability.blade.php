<x-layouts.dashboard title="Availability" area="studio" active="availability">
    @if (auth()->user()->stylist)
        <livewire:studio.availability-editor />
    @else
        <div class="adm-t"><div><h1>Availability</h1></div></div>
        <div class="panel"><p class="muted">Your stylist page has not been set up yet. Availability opens once the Visions team approves your application.</p></div>
    @endif
</x-layouts.dashboard>
