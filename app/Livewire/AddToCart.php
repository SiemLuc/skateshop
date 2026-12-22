<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Models\Product;
use App\Support\Sizes;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AddToCart extends Component
{
    public Product $product;

    public ?int $variantId = null;

    public bool $added = false;

    public function mount(): void
    {
        // A product without sizes has one variant: pick it, so the button works straight away.
        if ($this->variants->count() === 1 && $this->variants->first()->isInStock()) {
            $this->variantId = $this->variants->first()->id;
        }
    }

    #[Computed]
    public function variants(): Collection
    {
        $variants = $this->product->variants()->get()->keyBy('size');
        $order = Sizes::sort($variants->keys()->filter());

        return $variants->has('') ? $variants->values() : collect($order)->map(fn ($size) => $variants[$size]);
    }

    public function add(Cart $cart): void
    {
        $this->validate(['variantId' => 'required'], ['variantId.required' => 'Kies eerst een maat.']);

        $variant = $this->product->variants()->whereKey($this->variantId)->first();

        if (! $variant?->isInStock()) {
            $this->addError('variantId', 'Deze maat is net uitverkocht.');

            return;
        }

        $cart->add($variant);
        $this->added = true;
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        return view('livewire.add-to-cart');
    }
}
