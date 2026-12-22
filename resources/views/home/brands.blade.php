@if ($brandsByCategory)
    <section id="merken" class="mx-auto max-w-[1280px] px-5 pt-22 sm:px-10">
        <h2 class="mb-7 font-display text-[clamp(34px,4vw,52px)] leading-[1.05]">Merken in de winkel</h2>

        <dl class="border-b border-rail">
            @foreach ($brandsByCategory as ['name' => $kind, 'brands' => $brands])
                <div class="flex flex-wrap gap-x-8 gap-y-1 border-t border-rail py-5">
                    <dt class="flex-[0_0_150px] font-display text-[21px] leading-[1.4] text-accent">{{ $kind }}</dt>
                    <dd class="min-w-0 flex-[1_1_280px] text-xl leading-[1.6]">
                        @foreach ($brands as $brand)
                            @if ($brand['url'])
                                <a href="{{ $brand['url'] }}" class="no-underline hover:underline">{{ $brand['name'] }}</a>@if (! $loop->last), @endif
                            @else
                                {{ $brand['name'] }}@if (! $loop->last), @endif
                            @endif
                        @endforeach
                    </dd>
                </div>
            @endforeach
        </dl>

        <p class="mt-4.5 text-[#b9b8ad]">En nog veel meer. Vraag ernaar in de winkel.</p>
    </section>
@endif
