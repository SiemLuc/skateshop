<?php

namespace App\Actions;

use App\Cart\Cart;
use App\Cart\CartLine;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Turns the cart into an order and takes the items off the shelf, all or nothing.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  array{name: string, email: string, phone?: ?string}  $customer
     *
     * @throws OutOfStock when another customer got there first
     */
    public function handle(array $customer, PaymentMethod $method): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new InvalidArgumentException('The cart is empty.');
        }

        $order = DB::transaction(function () use ($lines, $customer, $method) {
            foreach ($lines as $line) {
                // Decrement only if there is enough. Checking and writing in one query means two
                // customers can't both buy the last board: the second update matches no row.
                $taken = ProductVariant::whereKey($line->variant->id)
                    ->where('stock', '>=', $line->quantity)
                    ->decrement('stock', $line->quantity);

                if ($taken === 0) {
                    throw new OutOfStock($line->variant->product->name, $line->variant->size);
                }
            }

            $order = Order::create([
                ...$customer,
                'status' => $method === PaymentMethod::Online ? OrderStatus::AwaitingPayment : OrderStatus::Reserved,
                'payment_method' => $method,
                'total_cents' => $lines->sum(fn (CartLine $line) => $line->subtotalCents()),
            ]);

            $order->items()->createMany($lines->map(fn (CartLine $line) => [
                'product_variant_id' => $line->variant->id,
                'product_name' => $line->variant->product->name,
                'size' => $line->variant->size,
                'price_cents' => $line->variant->product->price_cents,
                'quantity' => $line->quantity,
            ]));

            return $order;
        });

        $this->cart->clear();

        return $order;
    }
}
