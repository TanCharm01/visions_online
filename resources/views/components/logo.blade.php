@props(['sub' => 'braid bar', 'size' => null, 'light' => false, 'href' => null])
@php($classes = trim('logo '.($size === 'sm' ? 'sm ' : '').($light ? 'light' : '')))
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }} aria-label="Visions Braid Bar home">
        <span class="logo-v">Visions</span><span class="logo-s">{{ $sub }}</span>
    </a>
@else
    <span {{ $attributes->merge(['class' => $classes]) }}>
        <span class="logo-v">Visions</span><span class="logo-s">{{ $sub }}</span>
    </span>
@endif
