<?php

namespace Tests\Feature;

use App\Livewire\Wall;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The size filter on "Net aan de muur", against the sample catalog. In the seed data,
 * decks in 8.5: Bocht has it sold out, Coping and Kiezel have it, Nachtbus and Stoeprand don't make it.
 */
class WallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_it_opens_on_the_first_category_with_everything_shown(): void
    {
        Livewire::test(Wall::class)
            ->assertSee('Welke maat rij je?')
            ->assertSeeInOrder(['Bocht', 'Coping', 'Nachtbus', 'Stoeprand', 'Kiezel'])
            ->assertDontSeeHtml('data-faded')
            ->assertSee('Doorgestreepte maten zijn uitverkocht.');
    }

    public function test_picking_a_size_fades_products_without_that_size_in_stock(): void
    {
        $wall = Livewire::test(Wall::class)->call('pickSize', '8.5');

        $this->assertSame(['bocht', 'nachtbus', 'stoeprand'], $this->fadedProducts($wall->html()));
        $wall->assertSee('2 van de 5 op voorraad in 8.5.');
    }

    public function test_a_sold_out_size_counts_as_not_fitting(): void
    {
        // Nachtbus has 8.18 but it is sold out, and no other deck has it.
        Livewire::test(Wall::class)
            ->call('pickSize', '8.18')
            ->assertSee('0 van de 5 op voorraad in 8.18.');
    }

    public function test_only_featured_sizes_show_until_other_sizes_is_opened(): void
    {
        $wall = Livewire::test(Wall::class);

        $this->assertSame(['7.75', '8.0', '8.125', '8.25', '8.5'], $wall->instance()->visibleSizes);

        $wall->call('toggleAllSizes');

        $this->assertSame(
            ['7.5', '7.75', '8.0', '8.06', '8.125', '8.18', '8.25', '8.28', '8.38', '8.5', '8.62', '8.75', '9.0', '10.0'],
            $wall->instance()->visibleSizes,
        );
    }

    public function test_completes_also_show_only_the_main_sizes_first(): void
    {
        $wall = Livewire::test(Wall::class)->call('pickCategory', 'complete');

        $this->assertSame(['7.75', '8.0', '8.125', '8.25', '8.5'], $wall->instance()->current->featured_sizes);
        $wall->assertSee('Andere maten');
    }

    public function test_a_chosen_size_outside_the_featured_list_stays_visible(): void
    {
        $wall = Livewire::test(Wall::class)->call('pickSize', '8.38');

        $this->assertContains('8.38', $wall->instance()->visibleSizes);
        $this->assertNotContains('8.62', $wall->instance()->visibleSizes);
    }

    public function test_switching_category_resets_the_size(): void
    {
        Livewire::test(Wall::class)
            ->call('pickSize', '8.5')
            ->call('pickCategory', 'kleding')
            ->assertSet('size', '')
            ->assertSee('Welke maat draag je?')
            ->assertSeeInOrder(['S', 'M', 'L', 'XL', 'XXL']);
    }

    public function test_categories_without_sizes_show_no_size_buttons(): void
    {
        Livewire::test(Wall::class)
            ->call('pickCategory', 'lagers')
            ->assertDontSeeHtml('aria-label="Maat"')
            ->assertSee('Alles op voorraad.');
    }

    public function test_the_choice_is_read_from_the_url(): void
    {
        Livewire::withQueryParams(['categorie' => 'schoenen', 'maat' => '46'])
            ->test(Wall::class)
            ->assertSee('1 van de 4 op voorraad in 46.');
    }

    public function test_only_board_parts_and_clothes_are_on_the_wall_and_the_rest_is_linked(): void
    {
        $wall = Livewire::test(Wall::class);

        $this->assertSame(
            ['decks', 'complete', 'trucks', 'wielen', 'lagers', 'bolts', 'griptape', 'kleding', 'schoenen'],
            $wall->instance()->categories->pluck('slug')->all(),
        );
        $wall->assertDontSeeHtml("pickCategory('tools')")
            ->assertSee('Ook in de winkel:')
            ->assertSeeHtml('href="'.route('categories.show', 'tools').'"');
    }

    public function test_a_category_off_the_wall_in_the_url_falls_back_to_the_first(): void
    {
        Livewire::withQueryParams(['categorie' => 'tools'])
            ->test(Wall::class)
            ->assertSeeInOrder(['Bocht', 'Coping']);
    }

    /** @return list<string> */
    public function test_decks_hang_loose_and_other_products_are_square_photos(): void
    {
        $wall = Livewire::test(Wall::class);
        $wall->assertSeeHtml('aspect-[1/2]')->assertDontSeeHtml('aspect-square');

        $wall->call('pickCategory', 'kleding');
        $wall->assertSeeHtml('aspect-square')->assertDontSeeHtml('aspect-[1/2]');
    }

    private function fadedProducts(string $html): array
    {
        preg_match_all('/data-product="([^"]+)"\s+data-faded/', $html, $matches);

        return $matches[1];
    }
}
