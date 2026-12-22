<x-layout :title="$category->name">
    <x-page-heading :back="route('home').'#shop'" back-label="Naar de muur">{{ $category->name }}</x-page-heading>

    <x-product-grid :products="$products" />
</x-layout>
