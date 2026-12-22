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
            <x-picture-slot class="aspect-[1200/290] w-full rounded-b-[28px] bg-[#171716] font-display text-2xl sm:text-[32px]">
                Hier het logo
            </x-picture-slot>

            <nav aria-label="Hoofdmenu" class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 py-5">
                <div class="flex flex-wrap gap-x-8 gap-y-1 font-display">
                    <a href="{{ route('home') }}#shop" class="py-2.5 no-underline">Shop</a>
                    <a href="{{ route('home') }}#eerste" class="py-2.5 no-underline">Eerste board</a>
                    <a href="{{ route('home') }}#spots" class="py-2.5 no-underline">Parken en spots</a>
                    <a href="{{ route('home') }}#team" class="py-2.5 no-underline">Team en skaters</a>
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
                    {{ config('shop.address') }}, {{ config('shop.city') }}<br>
                    {{ config('shop.opening_hours') }}
                </address>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
