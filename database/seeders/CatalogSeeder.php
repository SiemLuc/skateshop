<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample catalog from docs/ontwerp-homepage.html (SHOP).
 *
 * Sizes are written like in the design: a trailing "x" means sold out.
 * An empty size string means the product has no sizes.
 */
class CatalogSeeder extends Seeder
{
    private const STOCK_PER_SIZE = 3;

    /** @var array<string, list<array{0: string, 1: int, 2: string}>> name => [product name, price in euros, sizes] */
    private const CATALOG = [
        'Decks' => [
            ['Bocht', 65, '8.0 8.06 8.125 8.25 8.5x'],
            ['Coping', 70, '8.25x 8.38 8.5 8.75'],
            ['Nachtbus', 65, '7.75 8.0 8.18x 8.28'],
            ['Stoeprand', 60, '8.125 8.38x 8.62 9.0'],
            ['Kiezel', 70, '7.5 8.25 8.5 8.75x 10.0'],
        ],
        'Complete' => [
            ['Starter', 90, '7.75 8.0 8.25'],
            ['Bocht compleet', 120, '8.0 8.25 8.5x'],
            ['Mini', 80, '7.0 7.25x 7.5'],
            ['Cruiser', 130, '8.5 9.0'],
        ],
        'Trucks' => [
            ['Standaard', 35, '139 144 149 159x'],
            ['Laag', 38, '139 144x 149'],
            ['Hoog', 38, '144 149 159 169'],
            ['Licht', 45, '139x 144 149'],
        ],
        'Wielen' => [
            ['Park 101A', 38, '51 52 53x 54'],
            ['Straat 99A', 38, '52 53 54'],
            ['Conisch', 42, '54 56 58x'],
            ['Zacht 78A', 35, '56 60'],
        ],
        'Lagers' => [
            ['Basis', 15, ''],
            ['Snel', 25, ''],
            ['Keramisch', 70, ''],
        ],
        'Griptape' => [
            ['Zwart', 8, ''],
            ['Bocht', 12, ''],
            ['Streep', 12, ''],
            ['Grof', 10, ''],
        ],
        'Kleding' => [
            ['Shirt Bocht', 30, 'S M L XLx XXL'],
            ['Hoodie Bocht', 65, 'S Mx L XL'],
            ['Longsleeve', 38, 'M L XL'],
            ['Wijde broek', 75, 'S M Lx XL'],
            ['Jas', 95, 'M L'],
        ],
        'Schoenen' => [
            ['Laag zwart', 80, '39 40 41 42x 43 44'],
            ['Laag groen', 85, '38 40 42 43'],
            ['Hoog', 90, '41x 42 43 45'],
            ['Hoog oranje', 90, '40 41 44 46'],
        ],
        'Accessoires' => [
            ['Pet', 30, ''],
            ['Muts', 25, ''],
            ['Sokken', 12, ''],
            ['Rugzak', 60, ''],
            ['Riem', 20, ''],
        ],
        'Tools' => [
            ['T-tool', 12, ''],
            ['Boutjes', 5, ''],
            ['Risers', 6, ''],
            ['Wax', 6, ''],
        ],
        'Bescherming' => [
            ['Helm groen', 45, 'XS S M Lx'],
            ['Helm zwart', 45, 'S M L'],
            ['Kniebeschermers', 35, 'S M L'],
            ['Polsbeschermers', 25, 'Sx M L'],
        ],
    ];

    public function run(): void
    {
        $position = 1;

        foreach (self::CATALOG as $categoryName => $products) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'position' => $position++],
            );

            foreach ($products as [$name, $euros, $sizes]) {
                $product = Product::updateOrCreate(
                    ['slug' => $this->productSlug($name, $category)],
                    ['category_id' => $category->id, 'name' => $name, 'price_cents' => $euros * 100],
                );

                foreach ($this->parseSizes($sizes) as $size => $stock) {
                    $product->variants()->updateOrCreate(
                        // PHP turns numeric keys like '42' into ints, so cast back to string.
                        ['size' => $size === '' ? null : (string) $size],
                        ['stock' => $stock],
                    );
                }
            }
        }
    }

    /**
     * "8.0 8.25x" => ['8.0' => 3, '8.25' => 0]. No sizes => ['' => 3].
     *
     * @return array<string, int>
     */
    private function parseSizes(string $sizes): array
    {
        if ($sizes === '') {
            return ['' => self::STOCK_PER_SIZE];
        }

        $result = [];

        foreach (explode(' ', $sizes) as $size) {
            $soldOut = str_ends_with($size, 'x');
            $result[rtrim($size, 'x')] = $soldOut ? 0 : self::STOCK_PER_SIZE;
        }

        return $result;
    }

    /**
     * Some names appear in two categories (a "Bocht" deck and "Bocht" griptape),
     * so a taken slug gets the category slug added.
     */
    private function productSlug(string $name, Category $category): string
    {
        $slug = Str::slug($name);

        $takenByOther = Product::where('slug', $slug)
            ->where('category_id', '!=', $category->id)
            ->exists();

        return $takenByOther ? "{$slug}-{$category->slug}" : $slug;
    }
}
