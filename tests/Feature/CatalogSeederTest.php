<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_twelve_categories_in_wall_order(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(
            ['Decks', 'Complete', 'Trucks', 'Wielen', 'Lagers', 'Bolts', 'Griptape', 'Kleding', 'Schoenen', 'Accessoires', 'Tools', 'Bescherming'],
            Category::orderBy('position')->pluck('name')->all(),
        );
    }

    public function test_sold_out_sizes_have_zero_stock(): void
    {
        $this->seed(CatalogSeeder::class);

        $bocht = Product::where('slug', 'bocht')->firstOrFail();

        $this->assertSame(6500, $bocht->price_cents);
        $this->assertSame(0, $bocht->variants()->where('size', '8.5')->value('stock'));
        $this->assertSame(3, $bocht->variants()->where('size', '8.0')->value('stock'));
    }

    public function test_products_without_sizes_get_one_variant_without_size(): void
    {
        $this->seed(CatalogSeeder::class);

        $variant = Product::where('slug', 'wax')->firstOrFail()->variants()->sole();

        $this->assertNull($variant->size);
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertTrue(Product::where('slug', 'bocht-griptape')->exists());
        $this->assertTrue(Product::where('slug', 'hoog-schoenen')->exists());
    }

    public function test_running_it_twice_does_not_duplicate_anything(): void
    {
        $this->seed(CatalogSeeder::class);
        $counts = [Category::count(), Product::count()];

        $this->seed(CatalogSeeder::class);

        $this->assertSame($counts, [Category::count(), Product::count()]);
        $this->assertSame(49, Product::count());
    }
}
