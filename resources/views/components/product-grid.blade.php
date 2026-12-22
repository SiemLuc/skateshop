@props(['products'])

<div class="mx-auto max-w-[1280px] px-5 pt-10 pb-24 sm:px-10">
    @if ($products->isEmpty())
        <p class="text-muted">Hier hangt nog niets.</p>
    @else
        <div class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-x-6 gap-y-12 border-t-10 border-rail">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
</div>
