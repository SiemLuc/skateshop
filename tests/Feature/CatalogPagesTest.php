<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CatalogSeeder::class);
    }

    public function test_category_page_lists_its_products(): void
    {
        $this->get('/categorie/decks')
            ->assertOk()
            ->assertSee('Decks')
            ->assertSee('Kiezel')
            ->assertDontSee('Hoodie Bocht');
    }

    public function test_product_page_shows_price_brand_and_sizes(): void
    {
        $product = Product::where('slug', 'bocht')->firstOrFail();

        $this->get('/product/bocht')
            ->assertOk()
            ->assertSee('€ 65')
            ->assertSee($product->brand->name)
            ->assertSeeInOrder(['8.0', '8.06', '8.125', '8.25', '8.5'])
            ->assertSee('In de winkelmand');
    }

    public function test_product_page_shows_the_description_as_text(): void
    {
        Product::where('slug', 'bocht')->update(['description' => "Eerste regel\n<b>Tweede</b> regel"]);

        $this->get('/product/bocht')
            ->assertSee("Eerste regel\n&lt;b&gt;Tweede&lt;/b&gt; regel", escape: false);
    }

    public function test_brand_pages_list_brands_and_their_products(): void
    {
        $brand = Brand::firstOrFail();

        $this->get('/merken')->assertOk()->assertSee($brand->name);

        $this->get("/merk/{$brand->slug}")
            ->assertOk()
            ->assertSee($brand->products()->first()->name);
    }

    public function test_a_brand_shows_its_logo_or_else_its_first_letter(): void
    {
        [$withLogo, $without] = Brand::orderBy('name')->take(2)->get();
        $withLogo->update(['logo' => 'brands/acme.png']);

        $this->get('/merken')
            ->assertOk()
            ->assertSee('/storage/brands/acme.png')
            ->assertSee(mb_strtoupper(mb_substr($without->name, 0, 1)));

        $this->get("/merk/{$withLogo->slug}")->assertSee('Logo van '.$withLogo->name);
    }

    public function test_unknown_slugs_are_404(): void
    {
        $this->get('/product/bestaat-niet')->assertNotFound();
        $this->get('/categorie/bestaat-niet')->assertNotFound();
    }
}
