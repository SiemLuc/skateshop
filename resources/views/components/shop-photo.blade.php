@props(['file' => null, 'alt' => '', 'fit' => 'object-cover'])

{{--
    A photo from storage/app/public/shop/ (not in git). Without the file it shows the
    grey placeholder with the slot as its text, so the site works on a fresh checkout.
--}}
@php
    $path = $file ? "shop/{$file}" : null;
    $exists = $path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path);
@endphp

@if ($exists)
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="{{ $alt }}"
         {{ $attributes->class(['block', $fit]) }}>
@else
    <x-picture-slot {{ $attributes }}>{{ $slot }}</x-picture-slot>
@endif
