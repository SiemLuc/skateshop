@php
    $current = $this->chosen($part);
    $products = $this->products();
    $options = $this->filterOptions();
    $active = $filters[$part] ?? [];
    $count = count($active['brands'] ?? []) + count($active['sizes'] ?? []);
    // A filter only helps when there is something to choose between.
    $groups = array_filter([
        'brands' => count($options['brands']) > 1 ? ['Merk', $options['brands']] : null,
        'sizes' => count($options['sizes']) > 1 ? [$sizeLabel ?? 'Maat', array_combine($options['sizes'], $options['sizes'])] : null,
    ]);
    $chip = 'min-h-9.5 rounded-full border-[1.5px] border-[#6a6a60] px-3.5 text-base font-semibold aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-ink';
    $sizes = $current
        ? \App\Support\Sizes::sort($current->product->variants->pluck('size')->filter())
        : [];
    $pill = 'min-h-11.5 flex-none rounded-full border-[1.5px] border-[#6a6a60] px-4 text-[17px] font-semibold aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-ink';
@endphp

<div>
    <div class="mt-7 flex flex-wrap items-start gap-x-8 gap-y-6">
        {{--
            The 3D board. wire:ignore: Livewire must never re-render this part, or it would
            throw away the canvas. Changes arrive as the "board-changed" browser event.
        --}}
        <div wire:ignore class="z-2 min-w-0 flex-[1.55_1_min(520px,100%)] bg-ink py-3 md:sticky md:top-0"
             x-data="boardStage(@js($this->board()))"
             x-on:board-changed.window="update($event.detail.board)"
             x-on:board-camera.window="apart || view($event.detail)">
            <div class="relative h-[clamp(270px,45vw,600px)] overflow-hidden rounded-[clamp(24px,3vw,40px)] bg-[#45453f]">
                <canvas x-ref="canvas" x-show="! failed" tabindex="0" role="img" class="absolute inset-0 block size-full touch-none"
                        aria-label="3D-board met je gekozen onderdelen. Draai met de pijltjestoetsen, zoom met plus en min."></canvas>

                <div x-show="failed" x-cloak class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center">
                    <img src="{{ asset('images/products/board-uit-elkaar.webp') }}" alt="Skateboard uit elkaar"
                         class="block max-h-[75%] w-[90%] object-contain">
                    <p class="mt-2">Deze browser kan het 3D-board niet laten zien. Kiezen en bestellen werkt gewoon.</p>
                </div>

                <template x-if="! failed">
                    <div>
                        <p class="pointer-events-none absolute inset-x-0 top-4.5 text-center">Sleep om te draaien</p>
                        <button type="button" x-on:click="kickflip()" aria-label="Kickflip" title="Kickflip"
                                class="absolute top-3.5 right-3.5 grid size-11.5 place-items-center rounded-full bg-ink text-text hover:text-accent">
                            <svg viewBox="0 0 48 48" fill="currentColor" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" class="size-8" aria-hidden="true">
                            <g transform="rotate(9 26 20)">
                            <ellipse cx="26.2" cy="7.6" rx="2.4" ry="2.8" stroke="none"/>
                            <path d="M23.7 7.1c-.2-2.5 1.3-3.9 2.9-3.9 1.7 0 2.9 1.3 2.7 3.3z M24 6.3l-3.3.7.1.9 3.4-.3z" stroke="none"/>
                            <path d="M25.5 10.2h1.6l.2 1h-2z" stroke="none"/>
                            <path d="M23.5 11.4c1.5-.8 4.2-.9 5.7-.1l.5 4.4-.7 4.7c-1.8.5-4 .5-5.6.1l-.4-4.6z" stroke="none"/>
                            <path d="M23.9 12.1 20.4 10.4 17.6 7.6" fill="none" stroke-width="1.9"/>
                            <path d="M29 12.2l2.9 3.4 3.7 1.1" fill="none" stroke-width="1.9"/>
                            <circle cx="17.2" cy="7.2" r=".95" stroke="none"/><circle cx="36.2" cy="16.9" r=".95" stroke="none"/>
                            <path d="M24.6 19.8 20.4 22 21.4 26.4" fill="none" stroke-width="2.9"/>
                            <path d="M28 19.8l4.6 2.6 2.4 4.4" fill="none" stroke-width="2.7"/>
                            <path d="M19.6 26.2l3.8.2.1 1.5-4-.2z M33.8 26.2l3.4 1.8-.6 1.4-3.5-1.6z" stroke="none"/>
                            </g>
                            <g transform="rotate(-8 24 38)" fill="none">
                            <path d="M10.2 41.6c.3-1.2 1.2-1.8 2.8-1.8h22c1.6 0 2.5.6 2.8 1.8" stroke-width="2.6"/>
                            <path d="M15.2 38.4v-1.4M32.8 38.4v-1.4" stroke-width="1.3"/>
                            <g fill="currentColor" stroke="none"><circle cx="13.8" cy="36" r="1.25"/><circle cx="16.6" cy="36" r="1.25"/><circle cx="31.4" cy="36" r="1.25"/><circle cx="34.2" cy="36" r="1.25"/></g>
                            </g>
                            <path d="M40.2 32c3 1.6 3.2 7.2.2 9.8M7.8 44.8c-3-1.6-3.2-7.2-.2-9.8" fill="none" stroke-width="1.2"/>
                            <path d="m40.4 41.8.3-2.3M40.4 41.8l-2.2-.4M7.6 35l-.3 2.3M7.6 35l2.2.4" fill="none" stroke-width="1.2"/>
                            </svg>
                        </button>

                        <div class="absolute right-3.5 bottom-3.5 flex gap-2">
                            <button type="button" x-on:click="zoom(1.25)" aria-label="Uitzoomen" class="size-11.5 rounded-full bg-ink text-[22px] font-semibold">−</button>
                            <button type="button" x-on:click="zoom(0.8)" aria-label="Inzoomen" class="size-11.5 rounded-full bg-ink text-[22px] font-semibold">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div role="group" aria-label="Aanzicht" x-show="! failed" class="mt-3 flex gap-2 overflow-x-auto [scrollbar-width:none]">
                @foreach (['schuin' => 'Schuin', 'onder' => 'Onderkant', 'boven' => 'Bovenkant', 'zij' => 'Zijkant'] as $camera => $label)
                    <button type="button" x-on:click="view('{{ $camera }}')" x-bind:aria-pressed="String(camera === '{{ $camera }}')"
                            class="{{ $pill }}">{{ $label }}</button>
                @endforeach
                <button type="button" x-on:click="toggleApart()" x-bind:aria-pressed="String(apart)" class="{{ $pill }}"
                        x-text="apart ? 'In elkaar' : 'Uit elkaar'">Uit elkaar</button>
            </div>

            {{-- Stickers: pick one, then click on the board. Only in the browser, so inside wire:ignore. --}}
            @if ($stickers = $this->stickers())
                <div x-show="! failed" class="mt-8">
                    <h2 class="font-display text-[clamp(22px,2.2vw,28px)]">Stickers</h2>
                    <p class="mt-1 text-muted">Kies een sticker en klik op je board: op de griptape of op de onderkant.</p>
                    <div role="group" aria-label="Stickers" class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(110px,1fr))] gap-2.5">
                        @foreach ($stickers as $sticker)
                            <button type="button" x-on:click="arm(@js($sticker))" x-bind:aria-pressed="String(armed === @js($sticker['key']))"
                                    class="flex flex-col overflow-hidden rounded-[18px] bg-[#2a2a27] pb-2 text-center text-[15px] leading-tight outline-3 -outline-offset-3 outline-transparent aria-pressed:outline-accent">
                                <span class="flex aspect-[3/2] items-center justify-center bg-[#45453f] p-2.5">
                                    <img src="{{ $sticker['url'] }}" alt="" class="block max-h-full max-w-full object-contain">
                                </span>
                                <span class="mt-1.5 block px-1 font-semibold">{{ $sticker['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p x-show="armed" x-cloak aria-live="polite" class="mt-3 font-semibold text-accent">Klik nu op je board om de sticker te plakken.</p>

                    <p x-show="placed.length" x-cloak class="mt-3 text-muted">Sleep een sticker over je board om hem te verplaatsen.</p>
                    <ul x-show="placed.length" x-cloak class="mt-2 border-t border-rail pt-3">

                        <template x-for="sticker in placed" x-bind:key="sticker.id">
                            <li class="flex flex-wrap items-center justify-between gap-x-3 py-1" x-bind:class="sticker.selected && 'text-accent'">
                                <span x-text="sticker.name + (sticker.on === 'grip' ? ', op de griptape' : ', op de onderkant')"></span>
                                <span class="flex items-center gap-1">
                                    <button type="button" x-on:click="turnSticker(sticker.id, -15)" aria-label="Draai naar links"
                                            class="size-9.5 rounded-full border-[1.5px] border-[#6a6a60] text-lg">↺</button>
                                    <button type="button" x-on:click="turnSticker(sticker.id, 15)" aria-label="Draai naar rechts"
                                            class="size-9.5 rounded-full border-[1.5px] border-[#6a6a60] text-lg">↻</button>
                                    <button type="button" x-on:click="unstick(sticker.id)" class="min-h-9.5 px-2 text-muted underline">Weghalen</button>
                                </span>
                            </li>
                        </template>
                        <li x-show="placed.length > 1" class="pt-1">
                            <button type="button" x-on:click="unstick('all')" class="min-h-9.5 text-muted underline">Alles weghalen</button>
                        </li>
                    </ul>
                </div>
            @endif
        </div>

        {{--
            On a wide screen the panel is as high as the window: tabs on top, the total at the bottom,
            and only the part in between scrolls. On a phone it is one long page, as before.
        --}}
        <div class="min-w-0 flex-[1_1_min(380px,100%)] rounded-[clamp(24px,3vw,40px)] bg-surface p-[clamp(20px,2.2vw,30px)] md:sticky md:top-3 md:flex md:max-h-[calc(100svh-1.5rem)] md:flex-col">
            <div role="group" aria-label="Onderdeel" class="flex flex-none flex-wrap gap-x-4.5 gap-y-1">


                @foreach ($tabs as $slug => $label)
                    <button type="button" wire:key="tab-{{ $slug }}" wire:click="openPart('{{ $slug }}')"
                            x-on:click="$dispatch('board-camera', '{{ \App\Livewire\BoardBuilder::CAMERA[$slug] }}')"
                            aria-pressed="{{ $slug === $part ? 'true' : 'false' }}"
                            class="min-h-11.5 border-b-4 border-transparent font-display text-lg whitespace-nowrap text-[#a9a89d] aria-pressed:border-accent aria-pressed:text-chalk">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="-mx-2 px-2 pb-1 md:min-h-0 md:flex-1 md:overflow-y-auto md:overscroll-contain [scrollbar-color:#55554d_transparent] [scrollbar-width:thin]">
            {{-- Filters: a button per filter opens its pills. Alpine only remembers which one is open. --}}
            @if ($groups || $part === 'griptape')
                <div x-data="{ open: null }" wire:key="filters-{{ $part }}" class="mt-5">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($groups as $kind => [$label])
                            @php($chosen = count($active[$kind] ?? []))
                            <button type="button" x-on:click="open = open === '{{ $kind }}' ? null : '{{ $kind }}'"
                                    x-bind:aria-expanded="String(open === '{{ $kind }}')" aria-controls="filter-{{ $kind }}"
                                    class="{{ $chip }} inline-flex items-center gap-1.5 aria-expanded:border-chalk">
                                {{ $label }}@if ($chosen) <span class="text-accent">({{ $chosen }})</span>@endif
                                <span aria-hidden="true" class="text-xs">▾</span>
                            </button>
                        @endforeach
                        {{-- A line cut out of the griptape, so you see which end is the nose. --}}
                        @if ($part === 'griptape')
                            <button type="button" x-on:click="open = open === 'cut' ? null : 'cut'"
                                    x-bind:aria-expanded="String(open === 'cut')" aria-controls="filter-cut"
                                    class="{{ $chip }} inline-flex items-center gap-1.5 aria-expanded:border-chalk">
                                Streep
                                @if ($gripCut)
 <span class="text-accent">({{ mb_strtolower(\App\Livewire\BoardBuilder::GRIP_CUTS[$gripCut]) }})</span>@endif
                                <span aria-hidden="true" class="text-xs">▾</span>
                            </button>
                        @endif
                        @if ($count)
                            <button type="button" wire:click="clearFilters" class="min-h-9.5 px-2 text-base text-muted underline">Wis filters</button>
                        @endif
                    </div>

                    @if ($part === 'griptape')
                        <div id="filter-cut" x-show="open === 'cut'" x-cloak role="group" aria-label="Streep in de griptape"
                             class="mt-3 rounded-[18px] bg-[#2a2a27] p-3">
                            <p class="text-muted">Een dun streepje zonder grip, zodat je ziet waar je nose of tail zit.</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @foreach (['' => 'Geen'] + \App\Livewire\BoardBuilder::GRIP_CUTS as $where => $label)
                                    <button type="button" wire:key="cut-{{ $where ?: 'geen' }}" wire:click="cutGrip(@js($where ?: null))"
                                            aria-pressed="{{ ($gripCut ?? '') === $where ? 'true' : 'false' }}" class="{{ $chip }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @foreach ($groups as $kind => [$label, $values])

                        <div id="filter-{{ $kind }}" x-show="open === '{{ $kind }}'" x-cloak role="group" aria-label="{{ $label }}"
                             class="mt-3 flex max-h-56 flex-wrap gap-2 overflow-y-auto rounded-[18px] bg-[#2a2a27] p-3">
                            @foreach ($values as $value => $text)
                                <button type="button" wire:key="filter-{{ $part }}-{{ $kind }}-{{ $value }}"
                                        wire:click="toggleFilter('{{ $kind }}', @js((string) $value))"
                                        aria-pressed="{{ in_array((string) $value, $active[$kind] ?? [], true) ? 'true' : 'false' }}"
                                        class="{{ $chip }}">{{ $text }}</button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($products->isEmpty())
                <p class="mt-5 text-muted">Geen {{ strtolower($tabs[$part]) }} met deze filters.</p>
            @endif

            <div class="mt-5 grid grid-cols-[repeat(auto-fill,minmax(92px,1fr))] gap-2.5">

                @foreach ($products as $product)
                    @php($picked = $current?->product_id === $product->id)
                    <button type="button" wire:key="product-{{ $product->id }}" wire:click="pickProduct({{ $product->id }})"
                            aria-pressed="{{ $picked ? 'true' : 'false' }}"
                            @class([
                                'flex flex-col overflow-hidden rounded-[18px] bg-[#2a2a27] pb-2.5 text-center text-base leading-[1.3] outline-3 -outline-offset-3',
                                'outline-accent' => $picked,
                                'outline-transparent' => ! $picked,
                            ])>
                        <span class="block aspect-square overflow-hidden bg-white">
                            {{-- Always the whole photo: cropping cut off the top of tall decks. --}}
                            <img src="{{ $product->image_url }}" alt="" class="block size-full object-contain p-1">
                        </span>
                        <span title="{{ $product->name }}" class="mt-2 line-clamp-3 px-1 font-semibold">{{ $product->name }}</span>

                        <span class="block text-accent">{{ $product->price }}</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-5.5 min-h-28">
                @if ($sizes)
                    <div role="group" aria-label="{{ $sizeLabel ?? 'Maat' }}">
                        <span class="font-medium">{{ $sizeLabel ?? 'Maat' }}</span>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($sizes as $size)
                                @php($variant = $current->product->variants->firstWhere('size', $size))
                                <button type="button" wire:key="size-{{ $current->product_id }}-{{ $size }}" wire:click="pickSize('{{ $size }}')"
                                        @disabled(! $variant->isInStock())
                                        aria-pressed="{{ $size === $current->size ? 'true' : 'false' }}"
                                        class="{{ $pill }} disabled:border-rail disabled:text-[#96958a] disabled:line-through">
                                    {{ $size }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <p aria-live="polite" class="mt-2.5 text-muted">{{ $note }}</p>
            </div>

            {{-- Bushings: sold with the trucks, but only the rubbers change. Optional; click again to take them off. --}}
            @if ($part === 'trucks' && ($bushings = $this->bushings())->isNotEmpty())
                @php($pickedBushing = $this->chosen('bushings')?->product_id)
                <div role="group" aria-labelledby="bushings-title" class="mt-5">
                    <h3 id="bushings-title" class="font-display text-lg">Bushings</h3>
                    <p class="mt-1 text-muted">De rubbertjes in je trucks. Er zitten er al in; los erbij voor een zachtere of strakkere draai.</p>
                    <div class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(92px,1fr))] gap-2.5">
                        @foreach ($bushings as $product)
                            @php($picked = $pickedBushing === $product->id)
                            <button type="button" wire:key="bushing-{{ $product->id }}" wire:click="pickBushings({{ $product->id }})"
                                    aria-pressed="{{ $picked ? 'true' : 'false' }}"
                                    @class([
                                        'flex flex-col overflow-hidden rounded-[18px] bg-[#2a2a27] pb-2.5 text-center text-base leading-[1.3] outline-3 -outline-offset-3',
                                        'outline-accent' => $picked,
                                        'outline-transparent' => ! $picked,
                                    ])>
                                <span class="block aspect-square overflow-hidden bg-white">
                                    <img src="{{ $product->image_url }}" alt="" class="block size-full object-contain p-1">

                                </span>
                                <span title="{{ $product->name }}" class="mt-2 line-clamp-3 px-1 font-semibold">{{ $product->name }}</span>
                                <span class="block text-accent">{{ $product->price }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif


            </div>

            {{-- The summary: one tidy row per part, long names cut off (the full name is in the tooltip). --}}
            <div class="flex-none border-t border-rail pt-3">
            <dl class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-baseline gap-x-3.5 gap-y-1.5 text-base">
                @foreach ($this->lines() as $line)
                    <dt class="text-sm font-semibold tracking-wide text-muted uppercase">{{ $line['part'] }}</dt>
                    <dd class="flex min-w-0" title="{{ $line['label'] }}">
                        <span class="truncate">{{ $line['name'] }}</span>
                        @if ($line['detail'])
                            <span class="flex-none text-muted">&nbsp;· {{ $line['detail'] }}</span>
                        @endif
                    </dd>
                    <dd class="text-right whitespace-nowrap text-accent tabular-nums">{{ \App\Support\Money::format($line['cents']) }}</dd>
                @endforeach
            </dl>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-3.5">
                <p class="font-display text-[26px]">Samen {{ $this->total() }}</p>
                <button type="button" wire:click="addToCart"
                        class="min-h-12.5 rounded-full bg-accent px-6.5 font-semibold text-ink">In winkelmand</button>
            </div>
            @error('set')
                <p role="alert" class="mt-3 font-semibold text-orange">{{ $message }}</p>
            @enderror
            </div>
        </div>

    </div>

    {{-- The two help questions. Later the Python advisor takes over from here. --}}
    <div id="hulp" class="mt-14 flex flex-wrap items-start gap-x-16 gap-y-7">
        <div class="flex-[1_1_260px]">
            <h2 class="font-display text-[clamp(26px,2.6vw,34px)] leading-[1.1]">Weet je niet wat je nodig hebt?</h2>
            <p aria-live="polite" class="mt-3 text-muted">{{ $help }}</p>
        </div>

        <div role="group" aria-label="Schoenmaat" class="flex-[1_1_280px]">
            <h3 class="font-display text-xl">Welke schoenmaat heb je?</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (array_keys(\App\Livewire\BoardBuilder::SHOES) as $answer)
                    <button type="button" wire:click="answer('shoe', '{{ $answer }}')"
                            aria-pressed="{{ $shoe === $answer ? 'true' : 'false' }}" class="{{ $pill }}">{{ $answer }}</button>
                @endforeach
            </div>
        </div>

        <div role="group" aria-label="Waar rijd je" class="flex-[1_1_280px]">
            <h3 class="font-display text-xl">Waar wil je vooral rijden?</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (array_keys(\App\Livewire\BoardBuilder::PLACES) as $answer)
                    <button type="button" wire:click="answer('place', '{{ $answer }}')"
                            aria-pressed="{{ $place === $answer ? 'true' : 'false' }}" class="{{ $pill }}">{{ $answer }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>
