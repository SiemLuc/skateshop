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

    {{-- One row on the wooden wall; on a narrow screen you swipe through it. --}}
    <div class="wall mt-8 grid auto-cols-[minmax(190px,1fr)] grid-flow-col gap-5 overflow-x-auto rounded-[28px] px-6 pt-9 pb-8 [scrollbar-width:none]">
        @foreach ($this->products as $product)
            <x-product-card :product="$product" :faded="! $this->fits($product)" :cut-out="$product->hasCutOutPhoto($this->current)"
                            wire:key="product-{{ $product->id }}" />
        @endforeach
    </div>

    <div class="mt-10 flex flex-wrap items-center justify-between gap-x-8 gap-y-2">
        <p aria-live="polite" class="text-[#b9b8ad]">{{ $this->hint }}</p>

        @if ($this->current)
            <a href="{{ route('categories.show', $this->current) }}" class="py-2.5 font-semibold">
                {{ $this->current->browse_label ?? 'Alles bekijken' }}
            </a>
        @endif
    </div>
</div>
