<x-layout :title="$product->name">
    <x-page-heading :back="route('categories.show', $product->category)" :back-label="$product->category->name">
        {{ $product->name }}
    </x-page-heading>

    <div class="mx-auto flex max-w-[1280px] flex-wrap items-start gap-x-16 gap-y-10 px-5 pt-10 pb-24 sm:px-10">
        <div class="flex flex-[1_1_320px] justify-center rounded-[28px] bg-surface p-10">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="max-h-[460px] w-auto">
            @endif
        </div>

        <div class="flex-[1_1_320px]">
            @if ($product->brand)
                <a href="{{ route('brands.show', $product->brand) }}" class="font-semibold">{{ $product->brand->name }}</a>
            @endif

            <p class="mt-2 font-display text-3xl text-accent">{{ $product->price }}</p>

            @if ($product->description)
                {{-- whitespace-pre-line keeps the line breaks typed in the admin, without allowing HTML. --}}
                <p class="mt-4 max-w-[34em] whitespace-pre-line text-muted">{{ $product->description }}</p>
            @endif

            <livewire:add-to-cart :product="$product" />
        </div>
    </div>
</x-layout>
