<section aria-label="De winkel" class="mx-auto flex max-w-[1280px] flex-wrap items-center gap-x-14 gap-y-9 px-5 pt-3 pb-18 sm:px-10">
    <x-picture-slot class="aspect-video w-full min-w-0 flex-[1.9_1_420px] rounded-[28px]">
        Foto van de winkel of de eigenaren
    </x-picture-slot>

    <div class="flex-[1_1_300px]">
        <h1 class="font-display text-[clamp(36px,3.8vw,50px)] leading-[1.08]">
            Skateshop in {{ config('shop.city') }}
        </h1>

        <p class="mt-5 mb-7 text-muted">
            {{ config('shop.address') }}<br>
            {{ config('shop.opening_hours') }}
        </p>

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
