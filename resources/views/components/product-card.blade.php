@props(['product', 'faded' => false])

{{-- A product hanging on the rail. Expects $product->variants to be loaded. --}}
@php
    $variants = $product->variants->whereNotNull('size')->keyBy('size');
    $sizes = \App\Support\Sizes::sort($variants->keys());
@endphp

<article {{ $attributes->class(['flex flex-col items-center text-center transition-opacity duration-200', 'opacity-25' => $faded]) }}
         data-product="{{ $product->slug }}" @if ($faded) data-faded @endif>
    <div aria-hidden="true" class="h-7 w-1 bg-rail"></div>

    <a href="{{ route('products.show', $product) }}" class="group flex flex-col items-center no-underline">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="block max-h-[400px] w-auto">
        @endif

        <h3 class="mt-6 font-display text-[21px] leading-[1.25] group-hover:text-accent">{{ $product->name }}</h3>
    </a>

    <p class="mt-1 mb-2.5 font-semibold text-accent">{{ $product->price }}</p>

    @if ($sizes)
        <div class="flex flex-wrap justify-center gap-x-3 text-base font-medium">
            @foreach ($sizes as $size)
                @if ($variants[$size]->isInStock())
                    <span>{{ $size }}</span>
                @else
                    <s class="text-[#96958a]" aria-label="{{ $size }} uitverkocht">{{ $size }}</s>
                @endif
            @endforeach
        </div>
    @endif
</article>
