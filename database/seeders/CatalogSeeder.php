<?php

namespace Database\Seeders;

use App\Catalog\CategoryGuesser;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Categories, plus either the real products from php artisan catalog:import (a file outside
 * git) or the sample catalog from the design (SHOP).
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
            ['Cruiser 80A', 42, '58 60 65x'],
            ['Zacht 78A', 35, '56 60'],
        ],
        'Lagers' => [
            ['Basis', 15, ''],
            ['Snel', 25, ''],
            ['Keramisch', 70, ''],
        ],
        'Bolts' => [
            ['Zwart', 5, ''],
            ['Independent rood/zwart', 7, ''],
            ['Independent goud/zwart', 7, ''],
            ['Independent zilver', 7, ''],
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

    /** Sample description per category, from the product page in the design. */
    private const DESCRIPTIONS = [
        'Decks' => 'Zeven lagen esdoorn, zonder griptape en trucks. Kies een breedte die past bij je schoenmaat.',
        'Complete' => 'Klaar om te rijden: deck, griptape, trucks, wielen en lagers zitten al op elkaar.',
        'Trucks' => 'Per stuk. Voor een compleet board heb je er twee nodig. Kies een asbreedte die past bij je deck.',
        'Wielen' => 'Set van vier wielen, zonder lagers.',
        'Lagers' => 'Set van acht, genoeg voor vier wielen.',
        'Bolts' => 'Set van acht met moeren, om je trucks aan je deck vast te zetten.',
        'Griptape' => 'Eén vel, genoeg voor een deck. Wij plakken hem er in de winkel graag op.',
        'Kleding' => 'Twijfel je over de maat? Kom passen in de winkel.',
        'Schoenen' => 'Twijfel je over de maat? Kom passen in de winkel.',
        'Accessoires' => 'Eén maat.',
        'Tools' => 'Handig om in je tas te hebben.',
        'Bescherming' => 'Kom passen in de winkel, want bescherming werkt alleen als het goed zit.',
    ];

    /**
     * How a part looks on the 3D board, from the design. "Category/Product name" => look.
     * Decks need none: the 3D board reads the deck from its photo.
     * Griptape parts are SVG paths drawn on the sheet (d, fill f, stroke s, stroke width sw).
     */
    private const LOOKS = [
        'Griptape/Zwart' => ['parts' => []],
        'Griptape/Bocht' => ['parts' => [['d' => 'M64 70 C110 70 136 96 136 140', 'f' => 'none', 's' => '#d1d694', 'sw' => 12]]],
        'Griptape/Streep' => ['parts' => [['d' => 'M64 92 H136 M64 110 H136', 'f' => 'none', 's' => '#e2572b', 'sw' => 9]]],
        'Griptape/Grof' => ['parts' => [['d' => 'M76 100 a24 24 0 1 0 48 0 a24 24 0 1 0 -48 0 Z', 'f' => 'none', 's' => '#f0eee4', 'sw' => 8]], 'coarse' => true],
        'Trucks/Standaard' => ['color' => '#b9bab2', 'silver' => true],
        'Trucks/Laag' => ['color' => '#d1d694', 'lift' => -0.003],
        'Trucks/Hoog' => ['color' => '#2c4a52', 'lift' => 0.004],
        'Trucks/Licht' => ['color' => '#f0eee4'],
        'Wielen/Park 101A' => ['color' => '#f0eee4'],
        'Wielen/Straat 99A' => ['color' => '#d1d694'],
        'Wielen/Cruiser 80A' => ['color' => '#c9781a', 'clear' => true, 'wide' => true],
        'Wielen/Zacht 78A' => ['color' => '#2c4a52'],
        'Lagers/Basis' => ['color' => '#e2572b'],
        'Lagers/Snel' => ['color' => '#d1d694'],
        'Lagers/Keramisch' => ['color' => '#f0eee4'],
        'Bolts/Zwart' => ['color' => '#1b1b1c'],
        'Bolts/Independent rood/zwart' => ['color' => '#c4261d'],
        'Bolts/Independent goud/zwart' => ['color' => '#e8b447', 'shiny' => true],
        'Bolts/Independent zilver' => ['color' => '#d3d6da', 'shiny' => true, 'shaft' => '#c9ccd0'],
    ];

    /** Size question per category, from the design. Categories without sizes have none. */
    private const SIZE_QUESTIONS = [
        'Decks' => 'Welke maat rij je?',
        'Complete' => 'Welke maat zoek je?',
        'Trucks' => 'Welke asbreedte zoek je?',
        'Wielen' => 'Welke wielmaat zoek je?',
        'Kleding' => 'Welke maat draag je?',
        'Schoenen' => 'Welke schoenmaat heb je?',
        'Bescherming' => 'Welke maat zoek je?',
    ];

    /** Shown straight away; other sizes go behind "Andere maten". */
    private const FEATURED_SIZES = [
        'Decks' => ['7.75', '8.0', '8.125', '8.25', '8.5'],
        'Complete' => ['7.75', '8.0', '8.125', '8.25', '8.5'],
    ];

    private const BROWSE_LABELS = [
        'Decks' => 'Alle decks bekijken',
        'Complete' => 'Alle complete boards bekijken',
        'Trucks' => 'Alle trucks bekijken',
        'Wielen' => 'Alle wielen bekijken',
        'Lagers' => 'Alle lagers bekijken',
        'Bolts' => 'Alle bolts bekijken',
        'Griptape' => 'Alle griptape bekijken',
        'Kleding' => 'Alle kleding bekijken',
        'Schoenen' => 'Alle schoenen bekijken',
        'Accessoires' => 'Alle accessoires bekijken',
        'Tools' => 'Alle tools bekijken',
        'Bescherming' => 'Alle bescherming bekijken',
    ];

    public function run(): void
    {
        $categories = $this->seedCategories();
        $imported = $this->importedProducts();

        $imported === null
            ? $this->seedSamples($categories)
            : $this->seedImported($imported, $categories);
    }

    /**
     * Products from php artisan catalog:import, when that file exists. Tests never use it,
     * so they always run against the sample catalog.
     *
     * @return list<array<string, mixed>>|null
     */
    private function importedProducts(): ?array
    {
        $file = config('shop.import.file');

        if (app()->environment('testing') || ! $file || ! file_exists($file)) {
            return null;
        }

        return json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR)['products'];
    }

    /** @return array<string, Category> category name => category, in wall order */
    private function seedCategories(): array
    {
        $categories = [];
        $position = 1;

        foreach (array_keys(self::CATALOG) as $name) {
            $categories[$name] = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'position' => $position++,
                    'size_question' => self::SIZE_QUESTIONS[$name] ?? null,
                    'featured_sizes' => self::FEATURED_SIZES[$name] ?? null,
                    'browse_label' => self::BROWSE_LABELS[$name],
                ],
            );
        }

        return $categories;
    }

    /** @param  array<string, Category>  $categories */
    private function seedSamples(array $categories): void
    {
        // Placeholder brands for the sample products. Products are spread over them.
        $brands = collect(['[Merk A]', '[Merk B]', '[Merk C]'])->map(
            fn (string $name) => Brand::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]),
        );
        $productNumber = 0;

        foreach (self::CATALOG as $categoryName => $products) {
            $category = $categories[$categoryName];

            foreach ($products as [$name, $euros, $sizes]) {
                $product = Product::updateOrCreate(
                    ['slug' => $this->productSlug($name, $category)],
                    [
                        'category_id' => $category->id,
                        'brand_id' => $brands[$productNumber++ % $brands->count()]->id,
                        'name' => $name,
                        'description' => self::DESCRIPTIONS[$categoryName] ?? null,
                        'price_cents' => $euros * 100,
                        'image' => $this->imagePath($name, $category),
                        'look' => self::LOOKS["{$categoryName}/{$name}"] ?? null,
                    ],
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
     * The real products from the import. Like the samples, a product that is already
     * there (same slug) is updated, not duplicated.
     *
     * @param  list<array<string, mixed>>  $products
     * @param  array<string, Category>  $categories
     */
    public function seedImported(array $products, array $categories): void
    {
        $slugs = [];

        $guesser = new CategoryGuesser;

        foreach ($products as $item) {
            // Guess again from the name: the rules get better, an older import file keeps its first guess.
            $category = $categories[$guesser->guess($item['name']) ?? $item['category']] ?? null;

            if (! $category) {
                continue;
            }

            $brand = $item['brand']
                ? Brand::firstOrCreate(['slug' => Str::slug($item['brand'])], ['name' => $item['brand']])
                : null;

            // Two products can share a name (same deck at another price): number the second.
            $slug = Str::slug($item['name']);
            $slugs[$slug] = ($slugs[$slug] ?? 0) + 1;
            $slug .= $slugs[$slug] > 1 ? '-'.$slugs[$slug] : '';

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'brand_id' => $brand?->id,
                    'name' => $item['name'],
                    'description' => $item['description'] ?? null,
                    'price_cents' => $item['price_cents'],
                    'pack_size' => $item['pack_size'] ?? 1,
                    'image' => $item['image'] ?? null,
                ],
            );

            // A look written down by hand in config('shop.looks'), like the colour of a bearing's shield.
            // Kept apart from the import file, so a new import does not lose it. Only when there is
            // one, so a look set in the admin is not wiped either.
            if ($look = config('shop.looks', [])[$slug] ?? null) {
                $product->update(['look' => $look]);
            }

            foreach ($item['variants'] as $size => $stock) {

                $product->variants()->updateOrCreate(
                    ['size' => $size === '' ? null : (string) $size],
                    ['stock' => $stock],
                );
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
     * Product photos live in public/images/products/{category}/{name}.webp.
     * Products without a photo yet keep the drawing (.svg) from the old design.
     */
    private function imagePath(string $name, Category $category): string
    {
        $base = "images/products/{$category->slug}/".Str::slug($name);

        return file_exists(public_path("{$base}.webp")) ? "{$base}.webp" : "{$base}.svg";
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
