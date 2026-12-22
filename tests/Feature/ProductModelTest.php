<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    private function makeDeck(): Product
    {
        $category = Category::create(['name' => 'Decks', 'slug' => 'decks', 'position' => 1]);

        $product = $category->products()->create([
            'name' => 'Bocht',
            'slug' => 'bocht',
            'price_cents' => 6500,
        ]);

        $product->variants()->createMany([
            ['size' => '8.0', 'stock' => 3],
            ['size' => '8.5', 'stock' => 0],
        ]);

        return $product;
    }

    public function test_product_belongs_to_category_and_has_variants(): void
    {
        $product = $this->makeDeck();

        $this->assertSame('decks', $product->category->slug);
        $this->assertSame(['8.0', '8.5'], $product->variants->pluck('size')->all());
        $this->assertTrue($product->variants->firstWhere('size', '8.0')->isInStock());
        $this->assertFalse($product->variants->firstWhere('size', '8.5')->isInStock());
    }

    public function test_product_without_sizes_has_one_variant_with_null_size(): void
    {
        $category = Category::create(['name' => 'Lagers', 'slug' => 'lagers', 'position' => 5]);
        $product = $category->products()->create(['name' => 'Basis', 'slug' => 'basis', 'price_cents' => 1500]);
        $product->variants()->create(['size' => null, 'stock' => 10]);

        $this->assertNull($product->variants()->sole()->size);
    }

    public function test_deleting_a_product_deletes_its_variants(): void
    {
        $product = $this->makeDeck();

        $product->delete();

        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $product = $this->makeDeck();

        $this->expectException(QueryException::class);

        $product->category->delete();
    }

    public function test_a_product_cannot_have_the_same_size_twice(): void
    {
        $product = $this->makeDeck();

        $this->expectException(QueryException::class);

        $product->variants()->create(['size' => '8.0', 'stock' => 1]);
    }
}
