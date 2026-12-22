<section id="team" class="mx-auto max-w-[1280px] px-5 py-26 sm:px-10">
    <div class="flex flex-wrap items-center gap-x-8 gap-y-9">
        <div class="flex-[1_1_320px]">
            <h2 class="font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Ons team</h2>
            {{-- One paragraph or a list of them. --}}
            @foreach ((array) config('shop.team_intro') as $paragraph)
                <p class="{{ $loop->first ? 'mt-5' : 'mt-3.5' }} max-w-[30em] text-muted">{{ $paragraph }}</p>
            @endforeach
        </div>

        <div class="grid flex-[1_1_320px] grid-cols-[repeat(auto-fit,minmax(140px,1fr))] gap-8 text-center">
            @foreach (config('shop.team') as $owner)
                <div>
                    <x-shop-photo :file="$owner['photo'] ?? null" :alt="$owner['name']" class="aspect-square w-full rounded-full">
                        Foto eigenaar
                    </x-shop-photo>
                    <p class="mt-4.5 text-xl font-semibold">{{ $owner['name'] }}</p>
                    <p class="text-muted">{{ $owner['role'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <h2 class="mt-24 font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Onze skaters</h2>

    {{-- Three small circles per row, also on a phone. --}}
    <div class="mt-8 grid grid-cols-[repeat(3,minmax(0,160px))] gap-[clamp(14px,3vw,36px)] text-center">
        @foreach (config('shop.skaters') as $skater)
            <div>
                <x-shop-photo :file="$skater['photo'] ?? null" :alt="'Portret van '.$skater['name']"
                              class="mx-auto aspect-square w-full max-w-35 rounded-full text-sm">
                    Foto skater
                </x-shop-photo>
                <p class="mt-3 text-lg leading-[1.3] font-semibold">{{ $skater['name'] }}</p>
                @if ($skater['instagram'] ?? null)
                    <a href="https://www.instagram.com/{{ $skater['instagram'] }}/" target="_blank" rel="noopener"
                       class="[overflow-wrap:anywhere]">{{ '@'.$skater['instagram'] }}</a>
                @endif
            </div>
        @endforeach
    </div>
</section>
