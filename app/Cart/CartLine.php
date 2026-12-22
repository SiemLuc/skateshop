<?php

namespace App\Cart;

use App\Models\ProductVariant;
use App\Support\Money;

final readonly class CartLine
{
    public function __construct(
        public ProductVariant $variant,
        public int $quantity,
    ) {}

    public function subtotalCents(): int
    {
        return $this->variant->product->price_cents * $this->quantity;
    }

    public function subtotal(): string
    {
        return Money::format($this->subtotalCents());
    }

    /** More in the cart than on the shelf, because someone else bought it in the meantime. */
    public function exceedsStock(): bool
    {
        return $this->quantity > $this->variant->stock;
    }
}
