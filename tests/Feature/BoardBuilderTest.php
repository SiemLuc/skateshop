<?php

namespace Tests\Feature;

use App\Livewire\BoardBuilder;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            array_column($builder->instance()->lines, 'label'),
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
        $this->assertNotContains('Hoodie Bocht, '.$hoodie->size, array_column($builder->instance()->lines, 'label'));
    }
}
