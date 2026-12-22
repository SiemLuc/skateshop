<x-layout title="Merken">
    <x-page-heading>Merken</x-page-heading>

    <ul class="mx-auto grid max-w-[1280px] grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-4 px-5 pt-10 pb-24 sm:px-10">
        @foreach ($brands as $brand)
            <li>
                <a href="{{ route('brands.show', $brand) }}" class="block rounded-3xl bg-surface p-6 no-underline">
                    <span class="block font-display text-2xl">{{ $brand->name }}</span>
                    <span class="text-muted">{{ $brand->products_count }} {{ $brand->products_count === 1 ? 'product' : 'producten' }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</x-layout>
