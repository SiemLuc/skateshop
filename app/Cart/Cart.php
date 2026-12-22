<?php

namespace App\Cart;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The cart lives in the session as [variant id => quantity].
 *
 * Only ids and numbers are stored. Names, prices and stock are read fresh from the
 * database each time, so a price change or a sold-out size shows up straight away.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private Session $session) {}

    public function add(ProductVariant $variant, int $quantity = 1): void
    {
        $this->set($variant, $this->quantityOf($variant) + $quantity);
    }

    /** Sets the quantity, capped at what is in stock. 0 removes the line. */
    public function set(ProductVariant $variant, int $quantity): void
    {
        $items = $this->raw();
        $quantity = min($quantity, $variant->stock);

        if ($quantity > 0) {
            $items[$variant->id] = $quantity;
        } else {
            unset($items[$variant->id]);
        }

        $this->session->put(self::KEY, $items);
    }

    public function remove(int $variantId): void
    {
        $items = $this->raw();
        unset($items[$variantId]);
        $this->session->put(self::KEY, $items);
    }

    public function quantityOf(ProductVariant $variant): int
    {
        return $this->raw()[$variant->id] ?? 0;
    }

    /** @return Collection<int, CartLine> */
    public function lines(): Collection
    {
        $items = $this->raw();

        return ProductVariant::with('product')
            ->whereKey(array_keys($items))
            ->get()
            ->map(fn (ProductVariant $variant) => new CartLine($variant, $items[$variant->id]));
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function totalCents(): int
    {
        return $this->lines()->sum(fn (CartLine $line) => $line->subtotalCents());
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /** @return array<int, int> */
    private function raw(): array
    {
        return $this->session->get(self::KEY, []);
    }
}
