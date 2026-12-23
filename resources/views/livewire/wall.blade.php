<div>
    <div role="group" aria-label="Soort product" class="mt-8 flex flex-wrap gap-x-7 gap-y-1">
        @foreach ($this->categories as $category)
            <button type="button" wire:key="category-{{ $category->id }}"
                    wire:click="pickCategory('{{ $category->slug }}')"
                    aria-pressed="{{ $category->is($this->current) ? 'true' : 'false' }}"
                    class="min-h-[46px] border-b-4 border-transparent font-display text-[19px] text-[#a9a89d] aria-pressed:border-accent aria-pressed:text-chalk">
                {{ $category->name }}
            </button>
        @endforeach
    </div>

    <div class="mt-7 min-h-[124px]">
        @if ($this->sizes)
            <span class="font-medium">{{ $this->current->size_question }}</span>

            <div role="group" aria-label="Maat" class="mt-2 flex flex-wrap gap-2">
                @foreach (['', ...$this->visibleSizes] as $size)
                    <button type="button" wire:key="size-{{ $size }}"
                            wire:click="pickSize('{{ $size }}')"
                            aria-pressed="{{ $size === $this->size ? 'true' : 'false' }}"
                            class="min-h-[46px] rounded-full border-[1.5px] border-[#6a6a60] px-4 text-[17px] font-semibold aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-ink">
                        {{ $size === '' ? 'Alles' : $size }}
                    </button>
                @endforeach

                @if ($this->current->featured_sizes)
                    <button type="button" wire:click="toggleAllSizes"
                            aria-expanded="{{ $showAllSizes ? 'true' : 'false' }}"
                            class="min-h-[46px] px-3 text-[17px] font-semibold text-accent underline underline-offset-4">
                        {{ $showAllSizes ? 'Minder maten' : 'Andere maten' }}
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- One row on the wooden wall: swipe, drag with the mouse or use the arrows. --}}
    <div x-data="rail" class="relative mt-8">
        <div x-show="! (atStart && atEnd)" x-cloak class="mb-3 flex justify-end gap-2">
            <button type="button" x-on:click="go(-1)" x-bind:disabled="atStart" aria-label="Vorige producten"
                    class="grid size-11 place-items-center rounded-full border border-[#4a4944] text-chalk hover:border-accent hover:text-accent disabled:pointer-events-none disabled:opacity-30">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
            </button>
            <button type="button" x-on:click="go(1)" x-bind:disabled="atEnd" aria-label="Volgende producten"
                    class="grid size-11 place-items-center rounded-full border border-[#4a4944] text-chalk hover:border-accent hover:text-accent disabled:pointer-events-none disabled:opacity-30">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>

        <div x-ref="track" x-on:scroll.passive="edges()"
             x-on:pointerdown="grab($event)" x-on:pointermove.window="pull($event)" x-on:pointerup.window="drop()"
             x-on:dragstart.prevent
             class="wall grid snap-x snap-mandatory scroll-px-6 auto-cols-[minmax(190px,240px)] grid-flow-col justify-start gap-5 overflow-x-auto rounded-[28px] px-6 pt-9 pb-8 select-none [scrollbar-width:none] *:snap-start md:cursor-grab md:active:cursor-grabbing">
            @foreach ($this->products as $product)
                <x-product-card :product="$product" :faded="! $this->fits($product)" :cut-out="$product->hasCutOutPhoto($this->current)"
                                wire:key="product-{{ $product->id }}" />
            @endforeach
        </div>
    </div>


    <div class="mt-10 flex flex-wrap items-center justify-between gap-x-8 gap-y-2">
        <p aria-live="polite" class="text-[#b9b8ad]">{{ $this->hint }}</p>

        @if ($this->current)
            <a href="{{ route('categories.show', $this->current) }}" class="py-2.5 font-semibold">
                {{ $this->current->browse_label ?? 'Alles bekijken' }}
            </a>
        @endif
    </div>

    @if ($this->otherCategories->isNotEmpty())
        <p class="mt-4 text-[#b9b8ad]">
            Ook in de winkel:
            @foreach ($this->otherCategories as $other)
                <a href="{{ route('categories.show', $other) }}" wire:key="other-{{ $other->id }}"
                   class="font-semibold text-chalk underline decoration-accent underline-offset-4 hover:text-accent">{{ $other->name }}</a>{{ $loop->last ? '.' : ',' }}
            @endforeach
        </p>
    @endif

</div>
