<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * php artisan catalog:import, against made-up pages in the same HTML structure as the
 * shop's website. No real product data in this repo.
 */
class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://shop.example';

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = storage_path('framework/testing/catalogus.json');
        config(['shop.import.url' => self::URL, 'shop.import.file' => $this->file]);
        Storage::fake('public');

        Http::preventStrayRequests();
        Http::fake([
            self::URL.'/shop/' => Http::response('<nav><a href="/webshop/1/&amp;merk=acme/">acme</a> <a href="/webshop/1/&amp;merk=x/">EINDJE</a></nav>'),
            self::URL.'/webshop/1/' => Http::response($this->page([
                $this->item('Acme Night Deck Blue 8.25', '€ 80.00', '8.25', 2),
                $this->item('Acme Night Deck Blue 8.5', '€ 80.00', '8.5', 1),
                $this->item('Acme Night Deck Blue 8.0', '€ 80.00', '8.0', 0),
            ], lastPage: 2)),
            self::URL.'/webshop/2/' => Http::response($this->page([
                $this->item('acme hollow trucks 144 (1set/2trucks)', '€ 90.00', '144', 1),
                $this->item('Mystery thing', '€ 5.00', '', 3),
            ], lastPage: 2)),
            self::URL.'/img/*' => Http::response('fake image bytes'),
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->file);

        parent::tearDown();
    }

    public function test_it_imports_products_in_stock_grouped_by_size(): void
    {
        $this->artisan('catalog:import', ['--delay' => 0])
            ->expectsOutputToContain('Not imported, no category found: Mystery thing')
            ->assertSuccessful();

        $products = json_decode(File::get($this->file), true)['products'];

        $this->assertCount(2, $products);
        [$deck, $trucks] = $products;

        // One product with a variant per size in stock; 8.0 is sold out.
        $this->assertSame('Acme Night Deck Blue', $deck['name']);
        $this->assertSame('Decks', $deck['category']);
        $this->assertSame('Acme', $deck['brand']);
        $this->assertSame(8000, $deck['price_cents']);
        $this->assertSame(['8.25' => 2, '8.5' => 1], $deck['variants']);

        // Sold as a pair, so one is enough for a board.
        $this->assertSame('Trucks', $trucks['category']);
        $this->assertSame(2, $trucks['pack_size']);

        Storage::disk('public')->assertExists($deck['image']);
    }

    public function test_it_only_reads_pages_without_query_strings(): void
    {
        $this->artisan('catalog:import', ['--delay' => 0])->assertSuccessful();

        // robots.txt of the website disallows URLs with ? or &.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '?') || str_contains($request->url(), '&'));
    }

    public function test_it_needs_a_url(): void
    {
        config(['shop.import.url' => null]);

        $this->artisan('catalog:import')->assertFailed();
    }

    public function test_the_seeder_turns_the_import_into_products(): void
    {
        $this->seed(CatalogSeeder::class);
        $categories = Category::all()->keyBy('name')->all();

        (new CatalogSeeder)->seedImported([[
            'category' => 'Trucks', 'name' => 'Acme hollow trucks', 'brand' => 'Acme', 'price_cents' => 9000,
            'description' => null, 'pack_size' => 2, 'image' => 'shop/producten/trucks.jpg', 'variants' => ['144' => 1, '149' => 2],
        ]], $categories);

        $product = Product::where('slug', 'acme-hollow-trucks')->firstOrFail();
        $this->assertSame('Acme', $product->brand->name);
        $this->assertSame(2, $product->pack_size);
        $this->assertSame(['144' => 1, '149' => 2], $product->variants()->pluck('stock', 'size')->all());
        $this->assertFalse($product->hasCutOutPhoto());
    }

    public function test_the_seeder_adds_a_look_from_the_config(): void
    {
        $this->seed(CatalogSeeder::class);
        $categories = Category::all()->keyBy('name')->all();
        config(['shop.looks' => ['acme-bearings' => ['color' => '#2a3fb0']]]);

        $item = ['category' => 'Lagers', 'brand' => 'Acme', 'price_cents' => 2000, 'image' => null, 'variants' => ['' => 3]];
        (new CatalogSeeder)->seedImported([$item + ['name' => 'Acme bearings'], $item + ['name' => 'Acme other bearings']], $categories);

        $this->assertSame(['color' => '#2a3fb0'], Product::where('slug', 'acme-bearings')->first()->look);
        $this->assertNull(Product::where('slug', 'acme-other-bearings')->first()->look);
    }

    /** @param  list<string>  $items */
    private function page(array $items, int $lastPage): string
    {
        $pages = implode('', array_map(fn ($n) => '<a class="page" href="'.self::URL."/webshop/{$n}/#title\">{$n}</a>", range(1, $lastPage)));

        return "<html><body><ul>{$pages}</ul>".implode('<div class="divider lineunder"></div>', $items).'</body></html>';
    }

    private function item(string $name, string $price, string $size, int $stock): string
    {
        $slug = md5($name);
        $stockLine = $stock > 0 ? "<span class=\"float\">Voorraad: {$stock}</span>" : '';
        $sizeLine = $size !== '' ? "<div class=\"shopsize\"><span class=\"shpsize\"><span>size: </span> {$size} </span></div>" : '';

        return <<<HTML
            <div class="proddtable tabborder" id="1">
                <div class="divider"><h1 class="blogtitle"><a href="#">{$name}</a></h1></div>
                <div class="shopthumbwrap"><a class="shopthumb" href="#"><img title="{$name}" src="https://shop.example/img/{$slug}.jpg" /></a></div>
                <div class="divider"><div class="shopdescription"></div></div>
                <div class="divider"><div class="shpmeta">{$stockLine}<div class="shopprice"><span>{$price}</span></div>{$sizeLine}</div></div>
            </div>
            HTML;
    }
}
