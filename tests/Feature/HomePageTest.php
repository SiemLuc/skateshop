<?php

namespace Tests\Feature;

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
}
