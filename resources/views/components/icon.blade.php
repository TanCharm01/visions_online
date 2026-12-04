@props(['name', 'size' => null])
<svg {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false']) }} @if($size) width="{{ $size }}" height="{{ $size }}" @endif><use href="#i-{{ $name }}"></use></svg>
