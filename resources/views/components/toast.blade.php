{{-- Flash message, styled like the prototype toast. Auto-hides after ~4s. --}}
@if (session('status'))
    <div class="toast" role="status" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4200)" x-transition.opacity>
        <span>{{ session('status') }}</span>
        <button type="button" @click="show = false" aria-label="Dismiss message">Close</button>
    </div>
@endif
