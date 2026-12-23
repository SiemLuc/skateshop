@php
    ['featured' => $featured, 'film' => $film, 'more' => $more] = config('shop.videos');
    $play = '<svg width="18" height="20" viewBox="0 0 18 20" aria-hidden="true" class="block flex-none"><path d="M2 2 L16 10 L2 18 Z" fill="currentColor" stroke="currentColor" stroke-width="3" stroke-linejoin="round" /></svg>';
    $darkButton = 'inline-flex min-h-12.5 items-center gap-3 rounded-full bg-ink px-6.5 font-semibold text-chalk no-underline hover:text-accent';
@endphp

<section id="videos" class="mx-auto max-w-[1280px] px-5 pb-26 sm:px-10">
    <h2 class="mb-8 font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Video’s</h2>

    {{-- The new shop video. The crew list folds open with Alpine: it is browser-only state. --}}
    <div x-data="{ crew: false }"
         class="mb-6 flex flex-wrap items-center gap-x-[clamp(32px,5vw,64px)] gap-y-7 rounded-[clamp(28px,3.75vw,48px)] bg-accent p-[clamp(24px,3.75vw,48px)] text-ink">
        <x-shop-photo :file="$featured['image'] ?? null" :alt="'Beeld uit '.$featured['title']"
                      class="aspect-video w-full min-w-0 flex-[1.7_1_min(460px,100%)] rounded-3xl bg-ink text-[#b9b8ad]">
            Beeld uit de video
        </x-shop-photo>

        <div class="min-w-0 flex-[1_1_min(320px,100%)]">
            <p class="font-semibold">De nieuwe shopvideo</p>
            <h3 class="mt-1.5 font-display text-[clamp(34px,3.9vw,50px)] leading-[1.05]">{{ $featured['title'] }}</h3>
            <p class="mt-4 mb-6 max-w-[28em] font-medium">{{ $featured['text'] }}</p>
            @if ($featured['url'])
                <a href="{{ $featured['url'] }}" target="_blank" rel="noopener" class="{{ $darkButton }}">{!! $play !!}Bekijk op YouTube</a>
            @endif
        </div>

        @if ($featured['crew'])
            <div class="flex-[1_1_100%] border-t-[1.5px] border-ink/35 pt-3.5">
                <button type="button" x-on:click="crew = ! crew" x-bind:aria-expanded="String(crew)" aria-expanded="false" aria-controls="crew"
                        class="flex min-h-12 w-full items-center justify-between gap-4 text-left font-display text-[22px]">
                    {{ count($featured['crew']) }} skaters in deze video
                    <svg width="22" height="14" viewBox="0 0 22 14" aria-hidden="true" class="block flex-none transition-transform"
                         x-bind:class="crew && 'rotate-180'">
                        <path d="M2 2 L11 12 L20 2" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <ul id="crew" x-show="crew" x-cloak class="mt-2.5 grid grid-cols-[repeat(auto-fill,minmax(min(230px,100%),1fr))] gap-x-7 gap-y-1">
                    @foreach ($featured['crew'] as $skater)
                        <li>
                            @if ($skater['instagram'])
                                <a href="https://www.instagram.com/{{ $skater['instagram'] }}/" target="_blank" rel="noopener"
                                   aria-label="{{ $skater['name'] }} op Instagram" class="block py-2.5 text-ink no-underline hover:text-ink">
                                    <span class="block font-display text-xl leading-[1.25]">{{ $skater['name'] }}</span>
                                    <span class="block font-medium underline underline-offset-3 [overflow-wrap:anywhere]">{{ '@'.$skater['instagram'] }}</span>
                                </a>
                            @else
                                <span class="block py-2.5 font-display text-xl leading-[1.25]">{{ $skater['name'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- The shop's own film, with a list of parts. --}}
    <div class="flex flex-wrap gap-x-[clamp(32px,5vw,64px)] gap-y-9 rounded-[clamp(28px,3.75vw,48px)] bg-orange p-[clamp(24px,3.75vw,48px)] text-ink">
        <div class="min-w-0 flex-[1.15_1_min(420px,100%)]">
            <x-shop-photo :file="$film['image'] ?? null" :alt="'Beeld uit '.$film['title']"
                          class="aspect-video w-full rounded-3xl bg-ink text-[#b9b8ad]">
                Beeld uit de video
            </x-shop-photo>
            <h3 class="mt-6.5 font-display text-[clamp(34px,4.6vw,60px)] leading-none">{{ $film['title'] }}</h3>
            <p class="mt-4 mb-6 max-w-[32em] font-medium">{{ $film['text'] }}</p>
            <div class="flex flex-wrap gap-2.5">
                @if ($film['url'])
                    <a href="{{ $film['url'] }}" target="_blank" rel="noopener" class="{{ $darkButton }}">{!! $play !!}Bekijk de intro</a>
                @endif
                @if ($film['all_url'])
                    <a href="{{ $film['all_url'] }}" target="_blank" rel="noopener"
                       class="inline-flex min-h-11.75 items-center rounded-full border-[1.5px] border-ink px-6 font-semibold text-ink no-underline hover:text-ink">Alle video’s</a>
                @endif
            </div>
        </div>

        @if ($film['parts'])
            <div class="min-w-0 flex-[1_1_min(360px,100%)]">
                <h4 class="mb-3 font-display text-2xl">Alle parts</h4>
                <ol>
                    @foreach ($film['parts'] as $part)
                        <li>
                            <{{ $part['url'] ? 'a' : 'div' }} @if ($part['url']) href="{{ $part['url'] }}" target="_blank" rel="noopener" @endif
                                class="flex min-h-15 items-center gap-4 border-t-[1.5px] border-ink/35 py-2 text-ink no-underline hover:text-ink">
                                {!! $play !!}
                                <span class="min-w-0 flex-1 font-display text-[clamp(18px,1.7vw,21px)] leading-[1.2]">{{ $part['name'] }}</span>
                                <span class="font-semibold">{{ $part['length'] }}</span>
                            </{{ $part['url'] ? 'a' : 'div' }}>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>

    @if ($more)
        <h3 class="mt-11 mb-4 font-display text-2xl">Ook te zien</h3>
        <ul class="flex flex-wrap gap-3.5">
            @foreach ($more as $video)
                <li class="flex-[1_1_240px]">
                    <{{ $video['url'] ? 'a' : 'div' }} @if ($video['url']) href="{{ $video['url'] }}" target="_blank" rel="noopener" @endif
                        class="flex h-full min-h-19 items-center gap-4 rounded-[20px] bg-surface px-5.5 py-3.5 leading-[1.3] font-semibold text-chalk no-underline">
                        <span class="text-accent">{!! $play !!}</span>
                        {{ $video['title'] }}
                    </{{ $video['url'] ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    @endif
</section>
