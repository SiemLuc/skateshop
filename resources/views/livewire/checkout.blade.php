<div class="mx-auto max-w-[1280px] px-5 pt-10 pb-24 sm:px-10">
    @if ($this->lines->isEmpty())
        <p class="text-muted">Je winkelmand is leeg.</p>
        <a href="{{ route('home') }}#shop" class="mt-4 inline-block font-semibold">Naar de muur</a>
    @else
        <div class="flex flex-wrap items-start gap-x-16 gap-y-12">
            <ul class="flex-[1.4_1_420px] divide-y divide-rail border-y border-rail">
                @foreach ($this->lines as $line)
                    <li wire:key="line-{{ $line->variant->id }}" class="flex flex-wrap items-center gap-x-6 gap-y-3 py-5">
                        <img src="{{ $line->variant->product->image_url }}" alt="" class="h-20 w-20 object-contain">

                        <div class="min-w-40 flex-1">
                            <a href="{{ route('products.show', $line->variant->product) }}" class="font-display text-xl no-underline">{{ $line->variant->product->name }}</a>
                            @if ($line->variant->size)
                                <p class="text-muted">Maat {{ $line->variant->size }}</p>
                            @endif
                            @if ($line->exceedsStock())
                                <p class="text-orange">Nog {{ $line->variant->stock }} op voorraad.</p>
                            @endif
                        </div>

                        <label class="flex items-center gap-2">
                            <span class="sr-only">Aantal</span>
                            <input type="number" min="0" max="{{ $line->variant->stock }}" value="{{ $line->quantity }}"
                                   wire:change="setQuantity({{ $line->variant->id }}, $event.target.value)"
                                   class="w-20 rounded-xl border-[1.5px] border-[#6a6a60] bg-transparent px-3 py-2">
                        </label>

                        <span class="w-24 text-right font-semibold text-accent">{{ $line->subtotal() }}</span>

                        <button type="button" wire:click="setQuantity({{ $line->variant->id }}, 0)" class="text-muted underline">
                            Verwijder
                        </button>
                    </li>
                @endforeach
            </ul>

            <form wire:submit="reserve" class="flex-[1_1_320px] rounded-[28px] bg-surface p-6 sm:p-8">
                <p class="flex justify-between font-display text-2xl">
                    <span>Totaal</span><span class="text-accent">{{ $this->total }}</span>
                </p>

                @error('cart')
                    <p class="mt-4 text-orange" role="alert">{{ $message }}</p>
                @enderror

                <div class="mt-6 space-y-4">
                    @foreach (['name' => ['Naam', 'text', 'name'], 'email' => ['E-mail', 'email', 'email'], 'phone' => ['Telefoon (optioneel)', 'tel', 'tel']] as $field => [$label, $type, $autocomplete])
                        <label class="block">
                            <span class="font-medium">{{ $label }}</span>
                            <input type="{{ $type }}" wire:model="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                   class="mt-1 block w-full rounded-xl border-[1.5px] border-[#6a6a60] bg-ink px-4 py-3">
                            @error($field) <span class="mt-1 block text-orange">{{ $message }}</span> @enderror
                        </label>
                    @endforeach
                </div>

                <button type="submit" class="mt-8 w-full rounded-full bg-accent px-6 py-3.5 font-semibold text-ink">
                    Reserveren, betalen bij ophalen
                </button>
                <button type="button" wire:click="payOnline" class="mt-3 w-full rounded-full border-[1.5px] border-outline px-6 py-3.5 font-semibold">
                    Nu online betalen
                </button>

                <p class="mt-4 text-base text-muted">
                    Je haalt je bestelling op in de winkel, {{ config('shop.address') }}.
                </p>
            </form>
        </div>
    @endif
</div>
