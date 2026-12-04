@props(['name', 'colour' => '#F6D9C9', 'size' => null])
@php($style = 'background:'.$colour.($size ? ';width:'.$size.'px;height:'.$size.'px;font-size:'.round($size * 0.45).'px;border-width:2px' : ''))
<span {{ $attributes->merge(['class' => 'av']) }} style="{{ $style }}" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span>
