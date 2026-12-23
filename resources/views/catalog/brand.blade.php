<x-layout :title="$brand->name">
    <x-page-heading :back="route('brands.index')" back-label="Alle merken">{{ $brand->name }}</x-page-heading>

    @if ($brand->logo_url)
        <div class="mx-auto mt-4 max-w-[1280px] px-5 sm:px-10">
            <span class="inline-grid h-20 w-40 place-items-center rounded-2xl bg-chalk p-3">
                <img src="{{ $brand->logo_url }}" alt="Logo van {{ $brand->name }}" class="block max-h-full max-w-full object-contain">
            </span>
        </div>
    @endif

    @if ($brand->description)

        <p class="mx-auto mt-4 max-w-[1280px] px-5 text-muted sm:px-10">{{ $brand->description }}</p>
    @endif

    <x-product-grid :products="$products" />
</x-layout>
