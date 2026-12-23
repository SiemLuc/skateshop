<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests shouldn't need a frontend build.
        $this->withoutVite();
    }

    public function test_it_shows_every_section_in_design_order(): void
    {
        // The brands section only shows when there are products with a brand.
        $this->seed(CatalogSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Hoofdmenu',
                'Skateshop in Eindhoven',
                'Net aan de muur',
                'Merken in de winkel',
                'Zo bouw je je eerste board',
                'Parken en spots',
                'Ons team',
                'Onze skaters',
                'Video’s',
                '<footer',
            ], escape: false);
    }

    public function test_shop_details_come_from_config(): void
    {
        config([
            'shop.address' => 'Teststraat 1',
            'shop.spots' => [[
                'label' => 'TP', 'name' => 'Testpark', 'kind' => 'Skatepark', 'text' => 'Tekst',
                'address' => 'Parkweg 1', 'x' => 1, 'y' => 1, 'side' => 'start',
            ]],
        ]);

        $this->get('/')
            ->assertSee('Teststraat 1')
            ->assertSee('Testpark');
    }

    public function test_tests_see_the_placeholders_not_the_private_details(): void
    {
        // config/shop.php skips ontwerp/prive/shop.php when testing, even if it exists.
        $this->assertSame('[Adres]', config('shop.address'));

        $this->get('/')->assertSee('[Openingstijden]');
    }

    public function test_opening_hours_are_a_list_per_day(): void
    {
        config(['shop.opening_hours' => ['Maandag' => '10:00 tot 18:00', 'Zondag' => 'Gesloten']]);

        $this->get('/')->assertSeeInOrder(['<dt>Maandag</dt>', '<dd>10:00 tot 18:00</dd>', '<dt>Zondag</dt>', '<dd>Gesloten</dd>'], escape: false);
    }

    public function test_a_real_phone_number_becomes_a_tel_link(): void
    {
        config(['shop.phone' => '012 345 6789']);

        $this->get('/')->assertSee('href="tel:+31123456789"', escape: false);
    }

    public function test_shop_photos_show_when_the_file_exists_and_a_placeholder_otherwise(): void
    {
        Storage::fake('public');

        $this->get('/')->assertSee('Foto van de winkel');

        Storage::disk('public')->putFileAs('shop', UploadedFile::fake()->image('winkel.png'), 'winkel.png');

        $this->get('/')
            ->assertDontSee('Foto van de winkel')
            ->assertSee(Storage::disk('public')->url('shop/winkel.png'));
    }

    public function test_each_spot_has_a_route_link(): void
    {
        $this->get('/')->assertSee(
            'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Piazza, Piazza 1, 5611 AE Eindhoven'),
            escape: false,
        );
    }

    public function test_brands_are_listed_under_the_categories_they_have_products_in(): void
    {
        $decks = Category::create(['name' => 'Decks', 'slug' => 'decks', 'position' => 1]);
        $wheels = Category::create(['name' => 'Wielen', 'slug' => 'wielen', 'position' => 2]);
        Category::create(['name' => 'Tools', 'slug' => 'tools', 'position' => 3]);

        $deckBrand = Brand::create(['name' => 'Deckmerk', 'slug' => 'deckmerk']);
        $both = Brand::create(['name' => 'Allesmerk', 'slug' => 'allesmerk']);

        foreach ([[$decks, $deckBrand], [$decks, $both], [$wheels, $both], [$wheels, $both]] as $i => [$category, $brand]) {
            Product::create([
                'category_id' => $category->id, 'brand_id' => $brand->id,
                'name' => "Product {$i}", 'slug' => "product-{$i}", 'price_cents' => 1000,
            ]);
        }

        $html = $this->get('/')->getContent();
        preg_match_all('#<dt[^>]*>(.+?)</dt>\s*<dd[^>]*>(.+?)</dd>#s', $html, $rows, PREG_SET_ORDER);

        $listed = collect($rows)
            ->filter(fn ($row) => in_array($row[1], ['Decks', 'Wielen', 'Tools'], true))
            ->mapWithKeys(fn ($row) => [$row[1] => trim(preg_replace('/\s+/', ' ', strip_tags($row[2])))])
            ->all();

        // Sorted by name, each brand once per category, and Tools (no brands) left out.
        $this->assertSame(['Decks' => 'Allesmerk, Deckmerk', 'Wielen' => 'Allesmerk'], $listed);
    }

    public function test_the_video_crew_is_folded_away_behind_a_button(): void
    {
        config(['shop.videos.featured.crew' => [
            ['name' => 'Skater Een', 'instagram' => 'een'],
            ['name' => 'Skater Twee', 'instagram' => null],
        ]]);

        $this->get('/')
            ->assertSee('2 skaters in deze video')
            ->assertSee('<ul id="crew" x-show="crew" x-cloak', escape: false)
            ->assertSee('href="https://www.instagram.com/een/"', escape: false)
            ->assertSee('Skater Twee');
    }

    public function test_a_brand_list_in_config_replaces_the_one_from_the_database(): void
    {
        $this->seed(CatalogSeeder::class);
        config(['shop.brands' => ['Decks' => ['Eerste', 'Tweede']]]);

        $this->get('/')
            ->assertSee('Eerste')
            ->assertSee('Tweede')
            ->assertDontSee('[Merk A]');
    }

    public function test_the_team_intro_can_be_several_paragraphs(): void
    {
        config(['shop.team_intro' => ['Eerste alinea.', 'Tweede alinea.']]);

        $this->get('/')->assertSeeInOrder(['>Eerste alinea.</p>', '>Tweede alinea.</p>'], escape: false);
    }

    public function test_a_video_shows_its_image_when_the_file_exists(): void
    {
        Storage::fake('public');
        config(['shop.videos.featured.image' => 'video.jpg']);

        $this->get('/')->assertSee('Beeld uit de video');

        Storage::disk('public')->putFileAs('shop', UploadedFile::fake()->image('video.jpg'), 'video.jpg');

        $this->get('/')->assertSee(Storage::disk('public')->url('shop/video.jpg'));
    }
}
