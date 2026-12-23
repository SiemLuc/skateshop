<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\BoardBuilder;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Bouw je eigen board", against the sample catalog. The first product per part:
 * Bocht deck € 65, Zwart griptape € 8, Standaard trucks € 35, Park 101A wheels € 38,
 * Basis bearings € 15, Zwart bolts € 5.
 */
class BoardBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_the_page_loads(): void
    {
        $this->withoutVite()->get('/bouw-je-board')->assertOk()->assertSeeLivewire(BoardBuilder::class);
    }

    public function test_it_starts_with_the_first_product_of_each_part_in_the_usual_sizes(): void
    {
        $builder = Livewire::test(BoardBuilder::class);

        $this->assertSame(
            ['Bocht, 8.25', 'Zwart', '2 × Standaard, 144', 'Park 101A, 54', 'Basis', 'Zwart'],
            array_column($builder->instance()->lines(), 'label'),
        );

        // Trucks are sold per piece, so two of them: 65 + 8 + 2 × 35 + 38 + 15 + 5.
        $builder->assertSee('Samen € 201');
    }

    public function test_another_product_keeps_the_closest_size_in_stock(): void
    {
        // Coping has 8.25 sold out; 8.38 is the closest in stock.
        $coping = Product::where('slug', 'coping')->firstOrFail();

        $builder = Livewire::test(BoardBuilder::class)->call('pickProduct', $coping->id);

        $this->assertSame('8.38', $builder->instance()->chosen('decks')->size);
    }

    public function test_a_sold_out_size_cannot_be_picked(): void
    {
        // Bocht has 8.5 sold out.
        $builder = Livewire::test(BoardBuilder::class)->call('pickSize', '8.5');

        $this->assertSame('8.25', $builder->instance()->chosen('decks')->size);
    }

    public function test_sizes_and_products_apply_to_the_open_part(): void
    {
        $builder = Livewire::test(BoardBuilder::class)
            ->call('openPart', 'wielen')
            ->call('pickSize', '52');

        $this->assertSame('52', $builder->instance()->chosen('wielen')->size);
        $this->assertSame('8.25', $builder->instance()->chosen('decks')->size);
    }

    public function test_a_variant_from_another_part_is_ignored(): void
    {
        // The browser sends the picks back, so someone could put a hoodie in the deck slot.
        $hoodie = Product::where('slug', 'hoodie-bocht')->firstOrFail()->variants()->first();

        $builder = Livewire::test(BoardBuilder::class)->set('picks.decks', $hoodie->id);

        $this->assertNull($builder->instance()->chosen('decks'));
        $this->assertNotContains('Hoodie Bocht, '.$hoodie->size, array_column($builder->instance()->lines(), 'label'));
    }

    public function test_trucks_follow_the_deck_width(): void
    {
        $builder = Livewire::test(BoardBuilder::class)->call('pickSize', '8.0');

        $this->assertSame('139', $builder->instance()->chosen('trucks')->size);

        $builder->call('openPart', 'trucks')->assertSee('Deze breedte past bij je deck van 8.0.');
    }

    public function test_it_says_when_the_trucks_do_not_fit_the_deck(): void
    {
        Livewire::test(BoardBuilder::class)
            ->call('openPart', 'trucks')
            ->call('pickSize', '149')
            ->assertSee('Breder dan we aanraden. Bij een deck van 8.25 past 144.');
    }

    public function test_a_new_truck_starts_at_the_width_for_the_deck(): void
    {
        // Licht has 139 sold out, 144 and 149 in stock; the 8.25 deck wants 144.
        $licht = Product::where('slug', 'licht')->firstOrFail();

        $builder = Livewire::test(BoardBuilder::class)
            ->call('openPart', 'trucks')
            ->call('pickProduct', $licht->id);

        $this->assertSame('144', $builder->instance()->chosen('trucks')->size);
    }

    public function test_the_whole_set_goes_in_the_cart_with_two_trucks(): void
    {
        Livewire::test(BoardBuilder::class)
            ->call('addToCart')
            ->assertDispatched('cart-updated')
            ->assertRedirect(route('cart'));

        $cart = app(Cart::class);
        $this->assertSame(7, $cart->count());
        $this->assertSame(2, $cart->quantityOf(Product::where('slug', 'standaard')->firstOrFail()->variants()->where('size', '144')->firstOrFail()));
    }

    public function test_nothing_goes_in_the_cart_when_a_part_ran_out(): void
    {
        $builder = Livewire::test(BoardBuilder::class);

        // Only one truck left, but a board needs two.
        $builder->instance()->chosen('trucks')->update(['stock' => 1]);

        $builder->call('addToCart')
            ->assertHasErrors('set')
            ->assertNoRedirect();

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_two_help_answers_put_a_matching_set_on_the_board(): void
    {
        $builder = Livewire::test(BoardBuilder::class)
            ->call('answer', 'shoe', '45 en groter')
            ->assertSee('Kies nu waar je wilt rijden.')
            ->call('answer', 'place', 'Op straat');

        // Bocht has 8.5 sold out, so the first deck that has it: Coping.
        $this->assertSame(
            ['Coping, 8.5', 'Zwart', '2 × Standaard, 149', 'Straat 99A, 52', 'Basis', 'Zwart'],
            array_column($builder->instance()->lines(), 'label'),
        );
        $builder->assertSee('We raden een deck van 8.5 aan, met trucks van 149 en Straat 99A wielen van 52 mm.');
    }

    public function test_changes_are_sent_to_the_3d_board(): void
    {
        $builder = Livewire::test(BoardBuilder::class);
        $board = $builder->instance()->board();

        $this->assertSame('/images/products/decks/bocht.webp', $board['deck']['photo']);
        $this->assertSame(8.25, $board['deck']['inch']);
        $this->assertSame(144.0, $board['truck']['mm']);
        $this->assertTrue($board['truck']['silver']);

        $builder->call('pickSize', '8.0')
            ->assertDispatched('board-changed', fn ($event, $params) => (float) $params['board']['deck']['inch'] === 8.0
                && (float) $params['board']['truck']['mm'] === 139.0);
    }

    public function test_trucks_sold_as_a_pair_count_once(): void
    {
        Product::where('slug', 'standaard')->update(['pack_size' => 2]);

        $builder = Livewire::test(BoardBuilder::class);

        $this->assertContains('Standaard, 144', array_column($builder->instance()->lines(), 'label'));
        // 65 + 8 + 35 + 38 + 15 + 5
        $builder->assertSee('Samen € 166');
    }

    public function test_truck_sizes_that_are_not_in_mm_get_their_own_note(): void
    {
        $truck = Product::where('slug', 'standaard')->firstOrFail();
        $truck->variants()->where('size', '144')->update(['size' => '44']);
        $truck->variants()->where('size', '!=', '44')->update(['stock' => 0]);

        $builder = Livewire::test(BoardBuilder::class)->call('openPart', 'trucks');

        $builder->assertSee('Deze trucks gebruiken een eigen maat.');
        // The 3D board draws the width that fits the 8.25 deck.
        $this->assertSame(144.0, $builder->instance()->board()['truck']['mm']);
    }

    public function test_the_brand_filter_shows_only_that_brand(): void
    {
        $brand = Product::where('slug', 'bocht')->firstOrFail()->brand_id;

        $builder = Livewire::test(BoardBuilder::class)->call('toggleFilter', 'brands', (string) $brand);
        $products = $builder->instance()->products();

        $this->assertNotEmpty($products);
        $this->assertLessThan(Product::whereRelation('category', 'slug', 'decks')->count(), $products->count());
        $this->assertTrue($products->every(fn (Product $product) => $product->brand_id === $brand));

        // Again switches it off.
        $builder->call('toggleFilter', 'brands', (string) $brand);
        $this->assertSame(Product::whereRelation('category', 'slug', 'decks')->count(), $builder->instance()->products()->count());
    }

    public function test_the_size_filter_skips_products_without_that_size_in_stock(): void
    {
        // Bocht has 8.5 sold out.
        $builder = Livewire::test(BoardBuilder::class)->call('toggleFilter', 'sizes', '8.5');
        $products = $builder->instance()->products();

        $this->assertNotContains('bocht', $products->pluck('slug'));
        $this->assertTrue($products->every(fn (Product $product) => $product->isAvailable('8.5')));
        $this->assertContains('8.5', $builder->instance()->filterOptions()['sizes']);
    }

    public function test_filters_belong_to_one_part_and_can_be_cleared(): void
    {
        $builder = Livewire::test(BoardBuilder::class)
            ->call('toggleFilter', 'sizes', '8.5')
            ->call('openPart', 'wielen');

        $this->assertSame(Product::whereRelation('category', 'slug', 'wielen')->count(), $builder->instance()->products()->count());

        $builder->call('openPart', 'decks')->call('clearFilters');
        $this->assertSame([], $builder->get('filters'));
    }

    public function test_a_product_picked_while_filtering_comes_in_the_filtered_size(): void
    {
        $other = Product::whereRelation('category', 'slug', 'decks')->where('slug', '!=', 'bocht')
            ->get()->first(fn (Product $product) => $product->isAvailable('8.0'));

        $builder = Livewire::test(BoardBuilder::class)
            ->call('toggleFilter', 'sizes', '8.0')
            ->call('pickProduct', $other->id);

        $this->assertSame('8.0', $builder->instance()->chosen('decks')->size);
    }

    public function test_bushings_are_an_extra_in_the_trucks_tab_and_only_change_the_rubbers(): void
    {
        $trucks = Product::whereRelation('category', 'slug', 'trucks')->firstOrFail();
        $bushings = Product::create([
            'category_id' => $trucks->category_id, 'name' => 'Cylinder bushings blue medium 92a (2 truck set)',
            'slug' => 'bushings-blue', 'price_cents' => 1200, 'image' => 'shop/producten/bushings.jpg',
        ]);
        $bushings->variants()->create(['size' => null, 'stock' => 3]);

        $builder = Livewire::test(BoardBuilder::class)->call('openPart', 'trucks');

        // Not between the trucks, and picking it as a truck does nothing.
        $this->assertNotContains($bushings->id, $builder->instance()->products()->pluck('id'));
        $builder->call('pickProduct', $bushings->id);
        $this->assertNotSame($bushings->id, $builder->instance()->chosen('trucks')->product_id);

        $builder->assertSee('Bushings')->call('pickBushings', $bushings->id);
        $board = $builder->instance()->board();
        $this->assertSame('standaard', $builder->instance()->chosen('trucks')->product->slug);
        $this->assertSame('#2456b8', $board['truck']['bushingColor']);
        $this->assertContains('Cylinder bushings blue medium 92a (2 truck set)', array_column($builder->instance()->lines(), 'label'));
        $builder->assertSee('Samen € 213');

        // Again takes them off.
        $builder->call('pickBushings', $bushings->id);
        $this->assertNull($builder->instance()->chosen('bushings'));
    }

    public function test_a_line_can_be_cut_in_the_griptape(): void
    {
        $builder = Livewire::test(BoardBuilder::class)->call('openPart', 'griptape')->assertSee('Streep');

        $builder->call('cutGrip', 'nose')
            ->assertDispatched('board-changed', fn ($event, $params) => $params['board']['grip']['cut'] === 'nose');
        $this->assertContains('Zwart, streep bij de nose', array_column($builder->instance()->lines(), 'label'));

        // Anything else means no line.
        $builder->call('cutGrip', 'overal');
        $this->assertNull($builder->instance()->board()['grip']['cut']);
    }

    public function test_a_griptape_colour_is_used_instead_of_its_photo(): void
    {
        $grip = Product::whereRelation('category', 'slug', 'griptape')->firstOrFail();
        $red = Product::create([
            'category_id' => $grip->category_id, 'name' => 'Acme grip sheets (4 pack)', 'slug' => 'acme-grip',
            'price_cents' => 2995, 'image' => 'shop/producten/acme-grip.jpg', 'look' => ['color' => '#93403f'],
        ]);
        $red->variants()->create(['size' => null, 'stock' => 2]);

        $board = Livewire::test(BoardBuilder::class)->call('openPart', 'griptape')->call('pickProduct', $red->id)->instance()->board();

        $this->assertSame('#93403f', $board['grip']['color']);
        $this->assertArrayNotHasKey('photo', $board['grip']);
    }

    public function test_stickers_come_from_the_config_when_their_file_exists(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('shop/stickers/logo-rood.png', 'png');
        config(['shop.stickers' => [
            ['name' => '[Logo]', 'width' => 15, 'files' => ['rood' => 'logo-rood.png', 'blauw' => 'logo-blauw.png']],
        ]]);

        $builder = Livewire::test(BoardBuilder::class)->assertSee('Stickers');

        // Blue has no file, so only red.
        $this->assertSame(
            [['key' => 'logo-rood', 'name' => '[Logo] rood', 'url' => '/storage/shop/stickers/logo-rood.png', 'width' => 0.15]],
            $builder->instance()->stickers(),
        );
    }

    public function test_without_stickers_there_is_no_sticker_section(): void
    {
        config(['shop.stickers' => []]);

        Livewire::test(BoardBuilder::class)->assertDontSee('Kies een sticker');
    }

    public function test_a_part_without_a_look_is_drawn_from_its_name(): void
    {
        // Like an imported product: no look, no size, the size in the name.
        $wheel = Product::where('slug', 'park-101a')->firstOrFail();
        $wheel->update(['name' => 'Cruisewheels green 61mm 78a', 'look' => null]);
        $wheel->variants()->update(['size' => null]);
        Product::where('slug', 'zwart')->whereRelation('category', 'slug', 'griptape')->update(['look' => null]);

        $board = Livewire::test(BoardBuilder::class)->instance()->board();

        $this->assertSame(61.0, $board['wheel']['mm']);
        $this->assertSame('#2f9a45', $board['wheel']['color']);
        $this->assertTrue($board['wheel']['wide']);
        // A griptape without a drawing shows its photo.
        $this->assertStringStartsWith('/images/', $board['grip']['photo']);
    }
}
