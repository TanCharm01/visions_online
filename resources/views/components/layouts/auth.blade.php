{{-- Split auth screen from the prototype: form left, illustration right. --}}
@props(['title', 'eyebrow', 'art' => 'boho', 'variant' => 0])
<x-layouts.store :title="$title">
    <main class="auth">
        <div class="auth-f">
            <span class="eyebrow">{{ $eyebrow }}</span>
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
        <x-art :style-key="$art" :variant="$variant" :orbs="1" />
    </main>
</x-layouts.store>
