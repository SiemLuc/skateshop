<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Hoofdmenu',
                'Skateshop in Eindhoven',
                'Net aan de muur',
                'Zo bouw je je eerste board',
                'Parken in Eindhoven',
                'Ons team',
                'Onze skaters',
                '<footer',
            ], escape: false);
    }

    public function test_shop_details_come_from_config(): void
    {
        config([
            'shop.address' => 'Teststraat 1',
            'shop.parks' => [['name' => 'Testpark', 'x' => 1, 'y' => 1]],
        ]);

        $this->get('/')
            ->assertSee('Teststraat 1')
            ->assertSee('Testpark');
    }
}
