{{-- Password & security for stylists and admins (customers have this on their account page). --}}
<x-layouts.dashboard title="Password & security" :area="$area" active="security">
    <div class="adm-t">
        <div><h1>Password &amp; security</h1><p class="muted">Signed in as {{ auth()->user()->email }}.</p></div>
    </div>

    <div class="panel" style="max-width:760px">
        <h3>Change password</h3>
        <p class="muted" style="margin-bottom:14px">Changing your password signs out your other devices and sends a notice to your email.</p>
        <x-password-form />
    </div>

    <div class="panel" style="max-width:760px;margin-top:20px">
        <h3>Other devices</h3>
        <p class="muted" style="margin-bottom:14px">Signed in on a shared or lost device? End every other session; this one stays signed in.</p>
        <form method="POST" action="{{ route('sessions.others') }}">
            @csrf
            <button type="submit" class="btn ghost">Sign out other devices</button>
        </form>
    </div>
</x-layouts.dashboard>
