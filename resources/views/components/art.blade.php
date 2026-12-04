{{-- Illustrated photo placeholder. Usage: <x-art style-key="knotless" class="arch" :orbs="2" tag="Photo placeholder" /> --}}
@props(['styleKey' => 'knotless', 'variant' => 0, 'seed' => null, 'orbs' => 0, 'tag' => null])
@php($css = \App\Support\Art::style($styleKey, (int) $variant, $seed).($attributes->has('style') ? ';'.$attributes->get('style') : ''))
<div {{ $attributes->except('style')->merge(['class' => 'art']) }} style="{{ $css }}">
    @if ($orbs >= 1)<i class="orb a"></i>@endif
    @if ($orbs >= 2)<i class="orb b"></i>@endif
    <svg class="fig" aria-hidden="true" focusable="false"><use href="{{ \App\Support\Art::symbol($styleKey) }}"></use></svg>
    @if ($tag)<span class="ph-tag">{{ $tag }}</span>@endif
    {{ $slot }}
</div>
