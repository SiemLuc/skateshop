<x-layout title="Merken">
    <x-page-heading>Merken</x-page-heading>

    <ul class="mx-auto grid max-w-[1280px] grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-4 px-5 pt-10 pb-24 sm:px-10">
        @foreach ($brands as $brand)
            <li>
                <a href="{{ route('brands.show', $brand) }}" class="flex h-full items-center gap-4 rounded-3xl bg-surface p-4 no-underline">
                    {{-- Logos are mostly dark on transparent, so they sit on a light tile. No logo: the first letter. --}}
                    @if ($brand->logo_url)
                        <span class="grid size-16 flex-none place-items-center rounded-2xl bg-chalk p-2">
                            <img src="{{ $brand->logo_url }}" alt="" loading="lazy" class="block max-h-full max-w-full object-contain">
                        </span>
                    @else
                        <span aria-hidden="true" class="grid size-16 flex-none place-items-center rounded-2xl bg-rail font-display text-3xl text-accent">
                            {{ mb_strtoupper(mb_substr($brand->name, 0, 1)) }}
                        </span>
                    @endif
                    <span class="min-w-0">
                        <span class="block font-display text-xl leading-tight">{{ $brand->name }}</span>
                        <span class="text-muted">{{ $brand->products_count }} {{ $brand->products_count === 1 ? 'product' : 'producten' }}</span>
                    </span>
                </a>

            </li>
        @endforeach
    </ul>
</x-layout>
