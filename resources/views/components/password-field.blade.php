{{--
    A password input with a Show/Hide button. Usage: put the <input type="password" …> in the slot
    and add x-bind:type="show ? 'text' : 'password'" to it.
--}}
<div class="pw" x-data="{ show: false }">
    {{ $slot }}
    <button type="button" class="pw-t" @click="show = ! show">
        <span x-text="show ? 'Hide' : 'Show'">Show</span><span class="sr-only"> password</span>
    </button>
</div>
