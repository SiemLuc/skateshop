@props(['title' => 'Skateshop in Eindhoven'])

<!DOCTYPE html>
<html lang="nl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen">
        <header class="mx-auto max-w-[1280px] px-5 sm:px-10">
            {{-- Phone: logo and cart share the first line, the links wrap below (order-3). --}}
            <nav aria-label="Hoofdmenu" class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 py-4">
                <a href="{{ route('home') }}" aria-label="Naar home" class="flex-none no-underline">
                    <x-shop-photo :file="config('shop.logo')" fit="object-contain" class="h-8 w-33 rounded-lg font-display text-sm md:h-12 md:w-49">
                        [Logo]
                    </x-shop-photo>
                </a>

                {{-- Under 1280px the menu gets its own row (and scrolls sideways on a phone); wider, it sits between the logo and the cart. --}}
                <div class="order-3 flex w-full gap-x-5 overflow-x-auto font-display text-lg whitespace-nowrap [scrollbar-width:none] xl:order-none xl:w-auto xl:flex-1 xl:gap-x-6 xl:text-base">

                    <a href="{{ route('home') }}#shop" class="py-2.5 no-underline">Shop</a>
                    <a href="{{ route('build') }}" class="py-2.5 no-underline">Bouw je board</a>
                    <a href="{{ route('home') }}#spots" class="py-2.5 no-underline">Parken en spots</a>
                    <a href="{{ route('home') }}#team" class="py-2.5 no-underline">Team en skaters</a>
                    <a href="{{ route('home') }}#videos" class="py-2.5 no-underline">Video’s</a>
                    <a href="{{ route('brands.index') }}" class="py-2.5 no-underline">Merken</a>
                </div>
                <livewire:cart-count />
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="border-t-10 border-rail">
            <div class="mx-auto flex max-w-[1280px] flex-wrap justify-between gap-x-16 gap-y-8 px-5 pt-11 pb-14 sm:px-10">
                <div class="flex flex-wrap gap-4">
                    @foreach (config('shop.sponsors') as $sponsor)
                        <x-picture-slot class="h-16 w-35 rounded-xl bg-surface text-[15px]">{{ $sponsor }}</x-picture-slot>
                    @endforeach
                </div>

                <div class="flex flex-col font-semibold">
                    @foreach (config('shop.socials') as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="py-1.5">{{ $network }}</a>
                    @endforeach
                </div>

                <address class="text-muted not-italic">
                    {{ config('shop.address') }}<br>
                    {{ config('shop.postal_code') }}
                </address>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
