@php
    $current = $this->chosen($part);
    $products = $this->parts[$part]?->products ?? collect();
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
        </div>

        <div class="min-w-0 flex-[1_1_min(380px,100%)] rounded-[clamp(24px,3vw,40px)] bg-surface p-[clamp(20px,2.2vw,30px)]">
            <div role="group" aria-label="Onderdeel" class="flex gap-x-5.5 overflow-x-auto [scrollbar-width:none]">
                @foreach ($tabs as $slug => $label)
                    <button type="button" wire:key="tab-{{ $slug }}" wire:click="openPart('{{ $slug }}')"
                            x-on:click="$dispatch('board-camera', '{{ \App\Livewire\BoardBuilder::CAMERA[$slug] }}')"
                            aria-pressed="{{ $slug === $part ? 'true' : 'false' }}"
                            class="min-h-11.5 border-b-4 border-transparent font-display text-lg whitespace-nowrap text-[#a9a89d] aria-pressed:border-accent aria-pressed:text-chalk">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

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
                        <span class="wall block aspect-square overflow-hidden">
                            <img src="{{ $product->image_url }}" alt=""
                                 @class(['block size-full', 'object-contain p-1' => $product->hasCutOutPhoto($this->parts[$part]), 'object-cover' => ! $product->hasCutOutPhoto($this->parts[$part])])>
                        </span>
                        <span class="mt-2 block font-semibold">{{ $product->name }}</span>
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

            <ul class="mt-4 border-t border-rail pt-3.5 text-[17px]">
                @foreach ($this->lines() as $line)
                    <li class="flex justify-between gap-4 py-0.75">
                        <span>{{ $line['label'] }}</span>
                        <span class="whitespace-nowrap text-accent">{{ \App\Support\Money::format($line['cents']) }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4.5 flex flex-wrap items-center justify-between gap-3.5">
                <p class="font-display text-[26px]">Samen {{ $this->total() }}</p>
                <button type="button" wire:click="addToCart"
                        class="min-h-12.5 rounded-full bg-accent px-6.5 font-semibold text-ink">In winkelmand</button>
            </div>
            @error('set')
                <p role="alert" class="mt-3 font-semibold text-orange">{{ $message }}</p>
            @enderror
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
