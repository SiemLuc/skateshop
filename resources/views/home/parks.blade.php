{{-- Picking a park only changes what is highlighted, so Alpine is enough: no server round trip. --}}
<section id="spots" class="mx-auto max-w-[1280px] px-5 sm:px-10" x-data="{ park: 0 }">
    <div class="flex flex-wrap-reverse overflow-hidden rounded-[32px] bg-surface sm:rounded-[48px]">
        <div class="flex-[1_1_320px] px-6 py-10 sm:px-12 sm:py-14">
            <h2 class="font-display text-[clamp(32px,3.4vw,44px)] leading-[1.1]">Parken in {{ config('shop.city') }}</h2>
            <p class="mt-4.5 mb-7 text-muted">
                Kies een park en zie wat er staat, of er licht is en of het fijn is om te beginnen.
            </p>

            <div role="group" aria-label="Park" class="flex flex-wrap gap-2.5">
                @foreach (config('shop.parks') as $i => $park)
                    <button type="button"
                            x-on:click="park = {{ $i }}"
                            x-bind:aria-pressed="String(park === {{ $i }})"
                            aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                            class="min-h-12 rounded-full border-[1.5px] border-outline px-5 font-semibold text-[17px] aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-ink">
                        {{ $park['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="relative min-h-[420px] flex-[1.4_1_420px] bg-raised">
            <svg viewBox="0 0 700 460" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Schets van een kaart met drie parken" class="absolute inset-0 size-full">
                <g fill="none" stroke="#3d3d37" stroke-linecap="round" stroke-width="16">
                    <rect x="150" y="60" width="400" height="330" rx="150" />
                    <path d="M-20 90 C140 120 220 220 350 225 S560 300 720 330" />
                    <path d="M370 -20 C330 90 360 160 350 225 S280 380 300 480" />
                </g>
                <path d="M-20 380 C110 330 190 430 300 370 S470 280 540 360 S660 420 720 390" fill="none" stroke="#44626a" stroke-width="12" />

                @foreach (config('shop.parks') as $i => $park)
                    <g>
                        <circle cx="{{ $park['x'] }}" cy="{{ $park['y'] }}"
                                x-bind:r="park === {{ $i }} ? 34 : 19"
                                x-bind:fill="park === {{ $i }} ? '#d1d694' : '#e9e8e2'"
                                r="{{ $i === 0 ? 34 : 19 }}" fill="{{ $i === 0 ? '#d1d694' : '#e9e8e2' }}" />
                        <circle cx="{{ $park['x'] }}" cy="{{ $park['y'] }}" fill="#0e0e0d"
                                x-bind:r="park === {{ $i }} ? 11 : 0"
                                r="{{ $i === 0 ? 11 : 0 }}" />
                    </g>
                @endforeach
            </svg>
        </div>
    </div>
</section>
