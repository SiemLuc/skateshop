@props(['products'])

<div class="mx-auto max-w-[1280px] px-5 pt-10 pb-24 sm:px-10">
    @if ($products->isEmpty())
        <p class="text-muted">Hier hangt nog niets.</p>
    @else
        <div class="wall grid grid-cols-[repeat(auto-fill,minmax(190px,1fr))] gap-x-5 gap-y-10 rounded-[28px] px-6 pt-9 pb-8">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
</div>
