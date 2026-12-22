<x-layout :title="$brand->name">
    <x-page-heading :back="route('brands.index')" back-label="Alle merken">{{ $brand->name }}</x-page-heading>

    @if ($brand->description)
        <p class="mx-auto mt-4 max-w-[1280px] px-5 text-muted sm:px-10">{{ $brand->description }}</p>
    @endif

    <x-product-grid :products="$products" />
</x-layout>
