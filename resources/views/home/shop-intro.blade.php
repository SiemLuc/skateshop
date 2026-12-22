@php
    // "040 244 1051" => "+31402441051". A placeholder without digits gets no link.
    $phone = config('shop.phone');
    $digits = preg_replace('/\D/', '', (string) $phone);
    $tel = $digits !== '' ? '+31'.ltrim($digits, '0') : null;
@endphp

<section aria-label="De winkel" class="mx-auto flex max-w-[1280px] flex-wrap items-center gap-x-14 gap-y-9 px-5 pt-3 pb-18 sm:px-10">
    <x-shop-photo :file="config('shop.photo')" alt="De winkel van binnen"
                  class="aspect-[22/15] w-full min-w-0 flex-[1.9_1_420px] rounded-[28px] object-[0_50%]">
        Foto van de winkel
    </x-shop-photo>

    <div class="flex-[1_1_300px]">
        <h1 class="font-display text-[clamp(36px,3.8vw,50px)] leading-[1.08]">
            Skateshop in {{ config('shop.city') }}
        </h1>

        <p class="mt-5 mb-7 text-muted">
            {{ config('shop.address') }}<br>
            {{ config('shop.postal_code') }}<br>
            @if ($tel)
                <a href="tel:{{ $tel }}">{{ $phone }}</a>
            @else
                {{ $phone }}
            @endif
        </p>

        <dl class="mb-7 grid grid-cols-[max-content_1fr] gap-x-5 gap-y-0.5 text-muted">
            @foreach (config('shop.opening_hours') as $days => $hours)
                <dt>{{ $days }}</dt>
                <dd>{{ $hours }}</dd>
            @endforeach
        </dl>

        <div class="flex flex-wrap gap-2.5">
            @foreach (config('shop.socials') as $network => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener"
                   class="rounded-full border-[1.5px] border-outline px-5.5 py-2.75 font-semibold no-underline">
                    {{ $network }}
                </a>
            @endforeach
        </div>
    </div>
</section>
