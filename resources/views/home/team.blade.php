<section id="team" class="mx-auto max-w-[1280px] px-5 py-26 sm:px-10">
    <div class="flex flex-wrap items-center gap-x-8 gap-y-9">
        <div class="flex-[1_1_320px]">
            <h2 class="font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Ons team</h2>
            <p class="mt-5 max-w-[26em] text-muted">{{ config('shop.team_intro') }}</p>
        </div>

        <div class="grid flex-[1_1_320px] grid-cols-[repeat(auto-fit,minmax(140px,1fr))] gap-8 text-center">
            @foreach (config('shop.team') as $owner)
                <div>
                    <x-picture-slot class="aspect-square w-full rounded-full">Foto eigenaar</x-picture-slot>
                    <p class="mt-4.5 text-xl font-semibold">{{ $owner['name'] }}</p>
                    <p class="text-muted">{{ $owner['role'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <h2 class="mt-24 font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Onze skaters</h2>

    <div class="mt-10 grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-8 text-center">
        @foreach (config('shop.skaters') as $skater)
            <div>
                <x-picture-slot class="aspect-square w-full rounded-full">Foto skater</x-picture-slot>
                <p class="mt-4.5 text-xl font-semibold">{{ $skater['name'] }}</p>
                <a href="{{ $skater['instagram'] }}">@instagram</a>
            </div>
        @endforeach
    </div>
</section>
