{{-- The rules from Password::defaults() in AppServiceProvider, in words. --}}
@props(['id'])
<span id="{{ $id }}" {{ $attributes->merge(['class' => 'muted', 'style' => 'font-size:13px']) }}>At least 10 characters, with an uppercase and a lowercase letter, a number and a symbol (like ! or #).</span>
