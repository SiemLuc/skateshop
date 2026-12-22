@props(['product', 'faded' => false, 'cutOut' => null])

{{--
    A product on the wall. Expects $product->variants to be loaded.
    Pass cut-out when the parent knows the category; otherwise it is read from $product->category.
--}}
@php
    $variants = $product->variants->whereNotNull('size')->keyBy('size');
    $sizes = \App\Support\Sizes::sort($variants->keys());
    $cutOut ??= $product->category->hasCutOutPhotos();
@endphp

<article {{ $attributes->class(['flex flex-col items-center text-center transition-opacity duration-200', 'opacity-25' => $faded]) }}
         data-product="{{ $product->slug }}" @if ($faded) data-faded @endif>
    <a href="{{ route('products.show', $product) }}" class="group flex w-full flex-col items-center no-underline">
        @if ($product->image_url)
            @if ($cutOut)
                {{-- Hangs loose: the whole board, with a shadow that follows its outline. --}}
                <div class="aspect-[1/2] w-full">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                         class="block size-full object-contain drop-shadow-[0_12px_10px_rgba(0,0,0,0.65)]">
                </div>
            @else
                <div class="aspect-square w-full overflow-hidden rounded-[20px] shadow-[0_14px_24px_rgba(0,0,0,0.5)]">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="block size-full object-cover">
                </div>
            @endif
        @endif

        <h3 class="mt-3.5 px-1.5 font-display text-[21px] leading-[1.25] underline decoration-[#6a6a60] underline-offset-6 group-hover:text-accent">
            {{ $product->name }}
        </h3>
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
