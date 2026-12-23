{{-- Picking a spot only changes what is shown, so Alpine is enough: no server round trip. --}}
@php($spots = config('shop.spots'))

@php($mapped = collect($spots)->every(fn ($spot) => isset($spot['lat'], $spot['lng'])))

<section id="spots" class="mx-auto max-w-[1280px] px-5 sm:px-10" x-data="{ spot: 0 }" x-on:spot-picked="spot = $event.detail">
    <div class="flex flex-wrap-reverse overflow-hidden rounded-[28px] bg-surface sm:rounded-[48px]">
        <div class="flex-[1_1_320px] px-6 py-8 sm:px-12 sm:py-14">
            <h2 class="font-display text-[clamp(32px,3.4vw,44px)] leading-[1.1]">Parken en spots</h2>
            <p class="mt-3.5 mb-5.5 text-muted">
                Hier wordt in {{ config('shop.city') }} geskatet. Kies een plek voor de info en de route.
            </p>

            <div role="group" aria-label="Plek" class="flex flex-wrap gap-2.5">
                @foreach ($spots as $i => $spot)
                    <button type="button"
                            x-on:click="spot = {{ $i }}"
                            x-bind:aria-pressed="String(spot === {{ $i }})"
                            aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                            class="min-h-12 rounded-full border-[1.5px] border-outline px-5 text-[17px] font-semibold aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-ink">
                        {{ $spot['label'] }}
                    </button>
                @endforeach
            </div>

            <div aria-live="polite" class="mt-6 min-h-42 border-t border-[#3d3d37] pt-5">
                @foreach ($spots as $i => $spot)
                    {{-- All spots are in the HTML; Alpine shows one. The first is visible without JavaScript. --}}
                    <div x-show="spot === {{ $i }}" @if ($i > 0) x-cloak @endif>
                        <p class="font-semibold text-accent">{{ $spot['kind'] }}</p>
                        <h3 class="mt-0.5 font-display text-[23px] leading-[1.2]">{{ $spot['name'] }}</h3>
                        <p class="mt-2 text-muted">{{ $spot['text'] }}</p>
                        <p class="mt-2">
                            {{ $spot['address'] }}
                            <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($spot['name'].', '.$spot['address']) }}"
                               target="_blank" rel="noopener" class="font-semibold whitespace-nowrap text-accent">Route</a>
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="relative isolate min-h-[clamp(320px,36vw,460px)] flex-[1.4_1_min(420px,100%)] bg-raised"
             @if ($mapped) x-data="spotMap(@js(collect($spots)->map(fn ($spot) => \Illuminate\Support\Arr::only($spot, ['label', 'name', 'lat', 'lng']))->all()))" x-effect="show(spot)" @endif>
            {{-- The real map, zoomed so every spot fits. The sketch below stays when there is no map. --}}
            @if ($mapped)
                <div x-ref="map" x-show="! failed" class="absolute inset-0" role="region" aria-label="Kaart van {{ config('shop.city') }} met {{ count($spots) }} skateplekken"></div>
            @endif
            <svg @if ($mapped) x-show="failed" x-cloak @endif viewBox="0 0 700 460"
 preserveAspectRatio="xMidYMid slice" role="img"
                 aria-label="Schets van {{ config('shop.city') }} met {{ count($spots) }} skateplekken" class="absolute inset-0 size-full">
                <g fill="none" stroke="#3d3d37" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M288 -20 C262 90 262 210 292 310 C308 366 350 384 430 386 C540 388 640 376 720 352" stroke-width="16" />
                    <path d="M491 215 C420 250 330 300 250 356 L120 440" stroke-width="10" />
                    <path d="M491 215 C500 300 510 390 500 480" stroke-width="10" />
                    <path d="M491 215 C400 200 330 200 266 200 L-20 190" stroke-width="10" />
                    <path d="M491 215 C560 200 640 205 720 190" stroke-width="10" />
                </g>
                <path d="M170 -20 C260 10 390 95 483 122 C560 140 640 142 720 150" fill="none" stroke="#5a5a52" stroke-width="4" stroke-dasharray="12 8" />
                <path d="M430 480 C460 420 560 350 548 262 C538 190 590 130 588 -20" fill="none" stroke="#44626a" stroke-width="12" />

                @foreach ($spots as $i => $spot)
                    @php($left = $spot['side'] === 'end')
                    {{-- The pin grows from r 15 to 26 when picked; the label moves along so it doesn't overlap. --}}
                    <g x-on:click="spot = {{ $i }}" class="cursor-pointer" aria-hidden="true">
                        <circle cx="{{ $spot['x'] }}" cy="{{ $spot['y'] }}" stroke="#262622" stroke-width="4"
                                r="{{ $i === 0 ? 26 : 15 }}" fill="{{ $i === 0 ? '#d1d694' : '#e9e8e2' }}"
                                x-bind:r="spot === {{ $i }} ? 26 : 15"
                                x-bind:fill="spot === {{ $i }} ? '#d1d694' : '#e9e8e2'" />
                        <circle cx="{{ $spot['x'] }}" cy="{{ $spot['y'] }}" fill="#0e0e0d"
                                r="{{ $i === 0 ? 9 : 0 }}" x-bind:r="spot === {{ $i }} ? 9 : 0" />
                        <text y="{{ $spot['y'] + 8 }}" text-anchor="{{ $left ? 'end' : 'start' }}"
                              font-family="Barlow, sans-serif" font-weight="600" font-size="23"
                              stroke="#262622" stroke-width="6" paint-order="stroke"
                              x="{{ $spot['x'] + ($left ? -1 : 1) * ($i === 0 ? 35 : 24) }}"
                              fill="{{ $i === 0 ? '#d1d694' : '#e9e8e2' }}"
                              x-bind:x="{{ $spot['x'] }} + {{ $left ? -1 : 1 }} * (spot === {{ $i }} ? 35 : 24)"
                              x-bind:fill="spot === {{ $i }} ? '#d1d694' : '#e9e8e2'">{{ $spot['label'] }}</text>
                    </g>
                @endforeach
            </svg>
        </div>
    </div>
</section>
