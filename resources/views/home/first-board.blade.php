<section id="eerste" class="mx-auto max-w-[1280px] px-5 pt-24 pb-26 sm:px-10">
    <div class="flex flex-wrap items-end justify-between gap-x-16 gap-y-5">
        <h2 class="max-w-[9em] font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Zo bouw je je eerste board</h2>

        <div class="flex-[0_1_400px]">
            <p class="mb-4 text-muted">
                Vijf onderdelen, plus boutjes om je trucks vast te zetten. Kom je er niet uit? Loop binnen, dan zetten we hem samen in elkaar.
            </p>
            <a href="#shop" class="inline-block rounded-full bg-accent px-6.5 py-3.25 font-semibold text-ink no-underline hover:text-ink">
                Stel je board samen
            </a>
        </div>
    </div>

    {{-- Exploded board, top to bottom: griptape, deck, trucks, wheels, bearings. --}}
    <svg viewBox="120 10 960 490" role="img" aria-label="Skateboard uit elkaar, van boven naar beneden: griptape, deck, trucks, wielen en lagers" class="mx-auto mt-10 block w-full max-w-[1040px]">
        <path d="M150 28 Q200 76 270 76 H930 Q1000 76 1050 28" fill="none" stroke="#6a6a60" stroke-width="14" stroke-linecap="round" />
        <path d="M150 28 Q200 76 270 76 H930 Q1000 76 1050 28" fill="none" stroke="#c9c8bd" stroke-width="3" stroke-dasharray="1 8" stroke-linecap="round" />
        <path d="M150 94 Q200 142 270 142 H930 Q1000 142 1050 94" fill="none" stroke="#d1d694" stroke-width="26" stroke-linecap="round" />
        @foreach ([330, 870] as $x)
            <g stroke="#6a6a60" stroke-width="2.5" stroke-dasharray="3 9" stroke-linecap="round">
                <path d="M{{ $x }} 92 V122" /><path d="M{{ $x }} 164 V198" /><path d="M{{ $x }} 262 V286" /><path d="M{{ $x }} 384 V412" />
            </g>
            <path d="M{{ $x - 68 }} 208 h136 l-34 40 h-68 Z" fill="#e9e8e2" stroke="#e9e8e2" stroke-width="8" stroke-linejoin="round" />
            <circle cx="{{ $x }}" cy="336" r="44" fill="#e2572b" />
            <circle cx="{{ $x }}" cy="336" r="17" fill="#0e0e0d" />
            <circle cx="{{ $x }}" cy="452" r="30" fill="none" stroke="#8fb0b5" stroke-width="9" />
            <circle cx="{{ $x }}" cy="452" r="19" fill="none" stroke="#e9e8e2" stroke-width="7" stroke-dasharray="7 7.9" />
            <circle cx="{{ $x }}" cy="452" r="9" fill="none" stroke="#8fb0b5" stroke-width="6" />
        @endforeach
    </svg>

    <ol class="mt-12 grid list-none grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-x-8 gap-y-9 p-0">
        <li>
            <svg width="64" height="44" viewBox="0 0 64 44" aria-hidden="true" class="block">
                <rect x="3" y="6" width="58" height="32" rx="5" fill="#33332f" stroke="#6a6a60" stroke-width="2" />
                <g stroke="#c9c8bd" stroke-width="2.5" stroke-dasharray="0.5 7" stroke-linecap="round">
                    <path d="M10 14 H56" /><path d="M13 22 H56" /><path d="M10 30 H56" />
                </g>
            </svg>
            <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] text-muted">Griptape</h3>
            <p class="mt-1.5 text-muted">Schuurpapier voor bovenop je deck, zodat je schoenen grip hebben.</p>
        </li>
        <li>
            <svg width="64" height="44" viewBox="0 0 64 44" aria-hidden="true" class="block">
                <path d="M5 12 Q12 28 22 28 H42 Q52 28 59 12" fill="none" stroke="#d1d694" stroke-width="8" stroke-linecap="round" />
            </svg>
            <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] text-accent">Deck</h3>
            <p class="mt-1.5 text-muted">De plank waar je op staat. Je schoenmaat helpt bij het kiezen van de breedte.</p>
        </li>
        <li>
            <svg width="64" height="44" viewBox="0 0 64 44" aria-hidden="true" class="block">
                <path d="M16 10 H48 L39 24 H25 Z M6 32 H58" fill="#e9e8e2" stroke="#e9e8e2" stroke-width="6" stroke-linejoin="round" stroke-linecap="round" />
            </svg>
            <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] text-chalk">Trucks</h3>
            <p class="mt-1.5 text-muted">De assen waarmee je stuurt. Neem ze ongeveer even breed als je deck.</p>
        </li>
        <li>
            <svg width="64" height="44" viewBox="0 0 64 44" aria-hidden="true" class="block">
                <circle cx="22" cy="22" r="14" fill="none" stroke="#e2572b" stroke-width="12" />
            </svg>
            <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] text-[#f08a63]">Wielen</h3>
            <p class="mt-1.5 text-muted">Klein en hard voor straat en park, groter en zachter voor ruw asfalt.</p>
        </li>
        <li>
            <svg width="64" height="44" viewBox="0 0 64 44" aria-hidden="true" class="block">
                <circle cx="22" cy="22" r="18" fill="none" stroke="#8fb0b5" stroke-width="5" />
                <circle cx="22" cy="22" r="11.5" fill="none" stroke="#e9e8e2" stroke-width="4" stroke-dasharray="4 5" />
                <circle cx="22" cy="22" r="5" fill="none" stroke="#8fb0b5" stroke-width="4" />
            </svg>
            <h3 class="mt-3.5 font-display text-[23px] leading-[1.2] text-[#8fb0b5]">Lagers</h3>
            <p class="mt-1.5 text-muted">Zitten in je wielen en laten ze draaien. Twee per wiel, dus acht in totaal.</p>
        </li>
    </ol>
</section>
