@props(['back' => null, 'backLabel' => 'Terug'])

<div class="mx-auto max-w-[1280px] px-5 pt-6 sm:px-10">
    @if ($back)
        <a href="{{ $back }}" class="font-semibold">&larr; {{ $backLabel }}</a>
    @endif

    <h1 class="mt-4 font-display text-[clamp(36px,4.6vw,60px)] leading-[1.05]">{{ $slot }}</h1>
</div>
