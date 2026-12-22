<?php

namespace App\Livewire;

use App\Cart\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

/** "Winkelmand (2)" in the menu. Re-renders when another component dispatches cart-updated. */
class CartCount extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart)
    {
        return view('livewire.cart-count', ['count' => $cart->count()]);
    }
}
