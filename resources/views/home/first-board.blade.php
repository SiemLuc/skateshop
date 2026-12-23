{{-- How a board is put together: the parts apart, then one card per part with a photo. --}}
@php
    $parts = [
        ['name' => 'Griptape', 'colour' => 'text-muted', 'photo' => 'griptape/zwart.webp',
            'text' => 'Schuurpapier voor bovenop je deck, zodat je schoenen grip hebben.'],
        ['name' => 'Deck', 'colour' => 'text-accent', 'photo' => 'decks/bocht.webp',
            'text' => 'De plank waar je op staat. Je schoenmaat helpt bij het kiezen van de breedte.'],
        ['name' => 'Trucks', 'colour' => 'text-chalk', 'photo' => 'trucks/standaard.webp',
            'text' => 'De assen waarmee je stuurt. Neem ze ongeveer even breed als je deck.'],
        ['name' => 'Wielen', 'colour' => 'text-[#f08a63]', 'photo' => 'wielen/park-101a.webp',
            'text' => 'Klein en hard voor straat en park, groter en zachter voor ruw asfalt.'],
        ['name' => 'Lagers', 'colour' => 'text-[#8fb0b5]', 'photo' => 'lagers/basis.webp',
            'text' => 'Zitten in je wielen en laten ze draaien. Twee per wiel, dus acht in totaal.'],
    ];
@endphp

<section id="eerste" class="mx-auto max-w-[1280px] px-5 pt-24 pb-26 sm:px-10">
    <div class="flex flex-wrap items-end justify-between gap-x-16 gap-y-5">
        <h2 class="max-w-[9em] font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Zo bouw je je eerste board</h2>

        <div class="flex-[0_1_400px]">
            <p class="mb-4 text-muted">
                Vijf onderdelen, plus boutjes om je trucks vast te zetten. Kom je er niet uit? Loop binnen, dan zetten we hem samen in elkaar.
            </p>
            <a href="{{ route('build') }}" class="inline-flex min-h-12.5 items-center rounded-full bg-accent px-6.5 font-semibold text-ink no-underline hover:text-ink">
                Stel je board samen
            </a>
        </div>
    </div>

    <img src="{{ asset('images/products/board-uit-elkaar.webp') }}"
         alt="Skateboard uit elkaar, van boven naar beneden: griptape, boutjes, deck, trucks, wielen en lagers"
         loading="lazy" class="mx-auto mt-8 block aspect-[1600/820] w-full max-w-[1160px]">

    <ol class="mt-12 grid list-none grid-cols-[repeat(auto-fit,minmax(min(190px,42%),1fr))] gap-x-[clamp(16px,2.5vw,32px)] gap-y-8 p-0">
        @foreach ($parts as $part)
            <li>
                <div class="wall aspect-[4/3] overflow-hidden rounded-[20px]">
                    <img src="{{ asset('images/products/'.$part['photo']) }}" alt="" loading="lazy" class="block size-full object-cover">
                </div>
                <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] {{ $part['colour'] }}">{{ $part['name'] }}</h3>
                <p class="mt-1.5 text-muted">{{ $part['text'] }}</p>
            </li>
        @endforeach
    </ol>
</section>
