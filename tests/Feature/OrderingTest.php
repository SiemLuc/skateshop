<?php

namespace Tests\Feature;

use App\Actions\OutOfStock;
use App\Actions\PlaceOrder;
use App\Cart\Cart;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\AddToCart;
use App\Livewire\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Payments\PaymentGateway;
use App\Payments\PaymentStatus;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class OrderingTest extends TestCase
{
    use RefreshDatabase;

    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CatalogSeeder::class);

        // Swap Mollie for the fake wherever the app asks for a PaymentGateway.
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    private function variant(string $product, ?string $size): ProductVariant
    {
        return Product::where('slug', $product)->firstOrFail()->variants()->where('size', $size)->firstOrFail();
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    private function customer(): array
    {
        return ['name' => 'Test Klant', 'email' => 'klant@example.com'];
    }

    public function test_adding_a_size_to_the_cart(): void
    {
        $variant = $this->variant('bocht', '8.25');

        Livewire::test(AddToCart::class, ['product' => $variant->product])
            ->set('variantId', $variant->id)
            ->call('add')
            ->assertDispatched('cart-updated')
            ->assertSee('Toegevoegd');

        $this->assertSame(1, $this->cart()->quantityOf($variant));
    }

    public function test_a_size_must_be_chosen_and_be_in_stock(): void
    {
        $product = Product::where('slug', 'bocht')->firstOrFail();

        Livewire::test(AddToCart::class, ['product' => $product])
            ->call('add')
            ->assertHasErrors('variantId');

        Livewire::test(AddToCart::class, ['product' => $product])
            ->set('variantId', $this->variant('bocht', '8.5')->id) // sold out
            ->call('add')
            ->assertHasErrors('variantId');
    }

    public function test_a_product_without_sizes_is_preselected(): void
    {
        $variant = $this->variant('wax', null);

        Livewire::test(AddToCart::class, ['product' => $variant->product])
            ->assertSet('variantId', $variant->id);
    }

    public function test_the_cart_never_holds_more_than_the_stock(): void
    {
        $variant = $this->variant('bocht', '8.25'); // stock 3

        $this->cart()->add($variant, 10);

        $this->assertSame(3, $this->cart()->quantityOf($variant));
    }

    public function test_reserving_creates_an_order_and_takes_stock(): void
    {
        $variant = $this->variant('bocht', '8.25');
        $this->cart()->add($variant, 2);

        Livewire::test(Checkout::class)
            ->set('name', 'Test Klant')
            ->set('email', 'klant@example.com')
            ->call('reserve')
            ->assertRedirect();

        $order = Order::sole();
        $this->assertSame(OrderStatus::Reserved, $order->status);
        $this->assertSame(PaymentMethod::AtPickup, $order->payment_method);
        $this->assertSame(13000, $order->total_cents);
        $this->assertSame(['Bocht', '8.25', 2], [$order->items[0]->product_name, $order->items[0]->size, $order->items[0]->quantity]);
        $this->assertSame(1, $variant->fresh()->stock);
        $this->assertTrue($this->cart()->isEmpty());
    }

    public function test_a_reservation_page_works_without_a_mollie_key(): void
    {
        // Use the real binding again, with no key, as on a shop that only reserves.
        $this->app->forgetInstance(PaymentGateway::class);
        config(['services.mollie.key' => null]);

        $this->cart()->add($this->variant('bocht', '8.25'));
        Livewire::test(Checkout::class)
            ->set('name', 'Test Klant')
            ->set('email', 'klant@example.com')
            ->call('reserve');

        $this->get(route('orders.show', Order::sole()))->assertOk();
    }

    public function test_checkout_validates_the_customer(): void
    {
        $this->cart()->add($this->variant('bocht', '8.25'));

        Livewire::test(Checkout::class)
            ->set('email', 'geen-email')
            ->call('reserve')
            ->assertHasErrors(['name', 'email']);

        $this->assertSame(0, Order::count());
    }

    public function test_nothing_is_ordered_when_one_item_sold_out_in_the_meantime(): void
    {
        $deck = $this->variant('bocht', '8.25');
        $wax = $this->variant('wax', null);
        $this->cart()->add($wax);
        $this->cart()->add($deck, 3);

        $deck->update(['stock' => 1]); // someone else bought two

        try {
            app(PlaceOrder::class)->handle($this->customer(), PaymentMethod::AtPickup);
            $this->fail('Expected OutOfStock.');
        } catch (OutOfStock) {
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(3, $wax->fresh()->stock, 'The wax must be put back too: all or nothing.');
        $this->assertSame(1, $deck->fresh()->stock);
        $this->assertFalse($this->cart()->isEmpty());
    }

    public function test_paying_online_sends_the_customer_to_the_payment_page(): void
    {
        $this->cart()->add($this->variant('bocht', '8.25'));

        Livewire::test(Checkout::class)
            ->set('name', 'Test Klant')
            ->set('email', 'klant@example.com')
            ->call('payOnline')
            ->assertRedirect('https://mollie.test/checkout/1');

        $order = Order::sole();
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame('tr_fake_1', $order->payment_id);
    }

    public function test_a_paid_payment_marks_the_order_paid_when_the_customer_returns(): void
    {
        $order = $this->onlineOrder();
        $this->gateway->nextStatus = PaymentStatus::Paid;

        $this->get(route('orders.show', $order))->assertOk()->assertSee('Betaald, dank je!');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_a_failed_payment_cancels_the_order_and_restocks_once(): void
    {
        $variant = $this->variant('bocht', '8.25');
        $order = $this->onlineOrder();
        $this->assertSame(2, $variant->fresh()->stock);
        $this->gateway->nextStatus = PaymentStatus::Failed;

        // Mollie may call the webhook more than once.
        $this->post('/webhooks/mollie', ['id' => $order->payment_id])->assertOk();
        $this->post('/webhooks/mollie', ['id' => $order->payment_id])->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_the_webhook_ignores_unknown_payments(): void
    {
        $this->post('/webhooks/mollie', ['id' => 'tr_unknown'])->assertOk();
    }

    private function onlineOrder(): Order
    {
        $this->cart()->add($this->variant('bocht', '8.25'));
        $order = app(PlaceOrder::class)->handle($this->customer(), PaymentMethod::Online);
        $this->gateway->startPayment($order);

        return $order->fresh();
    }
}
