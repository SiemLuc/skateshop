<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Cart\Cart;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_customers_without_admin_rights_are_refused(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_admins_can_open_every_screen(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->actingAs($this->admin());

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/categories', '/admin/brands'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/products/'.Product::first()->getRouteKey().'/edit')->assertOk();
    }

    public function test_editing_a_price_in_euros_stores_cents(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->actingAs($this->admin());
        $product = Product::where('slug', 'bocht')->firstOrFail();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertSchemaStateSet(['price_cents' => 65])
            ->fillForm(['price_cents' => '67.50'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(6750, $product->fresh()->price_cents);
    }

    public function test_cancelling_an_order_puts_the_stock_back(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->actingAs($this->admin());
        $variant = Product::where('slug', 'bocht')->firstOrFail()->variants()->where('size', '8.25')->firstOrFail();
        app(Cart::class)->add($variant, 2);
        $order = app(PlaceOrder::class)->handle(['name' => 'Klant', 'email' => 'klant@example.com'], PaymentMethod::AtPickup);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$order])
            ->callTableAction('cancel', $order);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);
    }
}
