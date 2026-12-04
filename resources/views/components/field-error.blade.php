@props(['for'])
@error($for)
    <span class="errt" id="{{ $for }}-error" role="alert">{{ $message }}</span>
@enderror
