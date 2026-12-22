@use('App\Enums\OrderStatus')

<x-layout :title="'Bestelling '.$order->reference">
    <x-page-heading>
        @switch($order->status)
            @case(OrderStatus::Reserved) Gereserveerd! @break
            @case(OrderStatus::Paid) Betaald, dank je! @break
            @case(OrderStatus::AwaitingPayment) Wacht op je betaling @break
            @case(OrderStatus::PickedUp) Opgehaald @break
            @default Geannuleerd
        @endswitch
    </x-page-heading>

    <div class="mx-auto max-w-[1280px] px-5 pt-6 pb-24 sm:px-10">
        <p class="max-w-[36em] text-muted">
            @switch($order->status)
                @case(OrderStatus::Reserved)
                    We leggen het voor je klaar. Je betaalt bij het ophalen in de winkel, {{ config('shop.address') }}. [Hoe lang we een reservering bewaren.]
                    @break
                @case(OrderStatus::Paid)
                    We leggen het voor je klaar. Je kunt het ophalen in de winkel, {{ config('shop.address') }}.
                    @break
                @case(OrderStatus::AwaitingPayment)
                    We hebben je betaling nog niet binnen. Ververs deze pagina over een paar tellen.
                    @break
                @case(OrderStatus::Cancelled)
                    De betaling is niet gelukt of afgebroken. Er is niets afgeschreven.
                    @break
                @default
                    Veel plezier ermee!
            @endswitch
        </p>

        <p class="mt-6">Bestelnummer <strong class="font-display">{{ $order->reference }}</strong></p>

        <ul class="mt-8 max-w-2xl divide-y divide-rail border-y border-rail">
            @foreach ($order->items as $item)
                <li class="flex justify-between gap-6 py-4">
                    <span>{{ $item->quantity }}&times; {{ $item->product_name }} @if ($item->size) <span class="text-muted">({{ $item->size }})</span> @endif</span>
                    <span class="font-semibold">{{ $item->subtotal }}</span>
                </li>
            @endforeach
            <li class="flex justify-between gap-6 py-4 font-display text-xl">
                <span>Totaal</span><span class="text-accent">{{ $order->total }}</span>
            </li>
        </ul>
    </div>
</x-layout>
