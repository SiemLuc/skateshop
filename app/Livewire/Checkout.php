<?php

namespace App\Livewire;

use App\Actions\OutOfStock;
use App\Actions\PlaceOrder;
use App\Cart\Cart;
use App\Cart\CartLine;
use App\Enums\PaymentMethod;
use App\Models\ProductVariant;
use App\Payments\PaymentGateway;
use App\Support\Money;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Checkout extends Component
{
    #[Validate('required|string|max:100', message: 'Vul je naam in.')]
    public string $name = '';

    #[Validate('required|email|max:150', message: 'Vul een geldig e-mailadres in.')]
    public string $email = '';

    #[Validate('nullable|string|max:30')]
    public string $phone = '';

    /** @return Collection<int, CartLine> */
    #[Computed]
    public function lines(): Collection
    {
        return app(Cart::class)->lines();
    }

    #[Computed]
    public function total(): string
    {
        return Money::format($this->lines->sum(fn (CartLine $line) => $line->subtotalCents()));
    }

    public function setQuantity(int $variantId, int $quantity, Cart $cart): void
    {
        $variant = ProductVariant::find($variantId);

        $variant ? $cart->set($variant, max(0, $quantity)) : $cart->remove($variantId);

        unset($this->lines);
        $this->dispatch('cart-updated');
    }

    /** Reserve now, pay when picking up in the shop. */
    public function reserve(PlaceOrder $placeOrder)
    {
        $order = $this->place($placeOrder, PaymentMethod::AtPickup);

        return $order ? $this->redirectRoute('orders.show', $order) : null;
    }

    /** Pay online with Mollie (test mode with a test key). */
    public function payOnline(PlaceOrder $placeOrder, PaymentGateway $gateway)
    {
        $order = $this->place($placeOrder, PaymentMethod::Online);

        return $order ? $this->redirect($gateway->startPayment($order)) : null;
    }

    private function place(PlaceOrder $placeOrder, PaymentMethod $method)
    {
        $customer = $this->validate();

        try {
            $order = $placeOrder->handle([...$customer, 'phone' => $customer['phone'] ?: null], $method);
        } catch (OutOfStock $e) {
            $this->addError('cart', $e->getMessage().' Pas je winkelmand aan.');
            unset($this->lines);

            return null;
        }

        $this->dispatch('cart-updated');

        return $order;
    }

    public function render()
    {
        return view('livewire.checkout');
    }
}
