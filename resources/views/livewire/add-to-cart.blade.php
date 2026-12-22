<form wire:submit="add" class="mt-8">
    @if ($this->variants->first()?->size !== null)
        <fieldset>
            <legend class="font-medium">Kies je maat</legend>

            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($this->variants as $variant)
                    <label wire:key="variant-{{ $variant->id }}" @class([
                        'flex min-h-[46px] items-center rounded-full border-[1.5px] px-4 text-[17px] font-semibold',
                        'cursor-pointer border-[#6a6a60] has-checked:border-accent has-checked:bg-accent has-checked:text-ink has-focus-visible:outline-2 has-focus-visible:outline-accent' => $variant->isInStock(),
                        'border-rail text-[#96958a] line-through' => ! $variant->isInStock(),
                    ])>
                        <input type="radio" wire:model="variantId" value="{{ $variant->id }}" class="sr-only" @disabled(! $variant->isInStock())>
                        {{ $variant->size }}
                        @unless ($variant->isInStock())
                            <span class="sr-only">uitverkocht</span>
                        @endunless
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endif

    @error('variantId')
        <p class="mt-3 text-orange">{{ $message }}</p>
    @enderror

    @if ($this->variants->contains(fn ($variant) => $variant->isInStock()))
        <button type="submit" class="mt-6 rounded-full bg-accent px-6.5 py-3.25 font-semibold text-ink">
            In de winkelmand
        </button>
    @else
        <p class="mt-6 font-semibold text-muted">Uitverkocht</p>
    @endif

    @if ($added)
        <p class="mt-4" role="status">
            Toegevoegd. <a href="{{ route('cart') }}">Naar de winkelmand</a>
        </p>
    @endif
</form>
