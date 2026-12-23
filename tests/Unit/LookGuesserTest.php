<?php

namespace Tests\Unit;

use App\Support\LookGuesser;
use PHPUnit\Framework\TestCase;

class LookGuesserTest extends TestCase
{
    public function test_the_first_colour_in_the_name_counts(): void
    {
        $this->assertSame(
            ['color' => '#c8202a', 'shiny' => true],
            LookGuesser::guess('bolts', 'Independent precision mounting hardware 1 inch phillips red black'),
        );
        $this->assertSame(['color' => '#1b1b1c'], LookGuesser::guess('bolts', 'Mounting hardware 7/8 inch allen black'));
    }

    public function test_gold_bolts_are_gold_all_the_way(): void
    {
        $this->assertSame(
            ['color' => '#c9a227', 'shiny' => true, 'shaft' => '#c9a227'],
            LookGuesser::guess('bolts', 'Independent precision mounting hardware 1 inch phillips gold black'),
        );
    }

    public function test_a_bag_of_mixed_bolts_gets_all_its_colours(): void
    {
        $this->assertSame(
            ['colors' => ['#2f9a45', '#e8c22a', '#c8202a', '#1b1b1c']],
            LookGuesser::guess('bolts', 'Smucks Phillips Hardware Rasta 1 Inch'),
        );
        $this->assertCount(4, LookGuesser::guess('bolts', 'Acme multicolor hardware')['colors']);
    }

    public function test_wheels_get_colour_and_shape(): void
    {
        $this->assertSame(['color' => '#f0eee4', 'wide' => true], LookGuesser::guess('wielen', 'Bones ATF Rough Riders Wheels White 80a'));
        $this->assertSame(['cone' => true], LookGuesser::guess('wielen', 'Spitfire 80HD Conical Full cruiser Wheels 80a'));
        $this->assertSame([], LookGuesser::guess('wielen', 'Spitfire Formula Four Radial Full (super wide shape) Wheels 99a'));
    }

    public function test_trucks_take_colour_and_shine_from_the_name(): void
    {
        $this->assertSame(['silver' => true, 'shiny' => true], LookGuesser::guess('trucks', 'Thunder polished trucks'));
        $this->assertSame(['color' => '#1b1b1c', 'silver' => false, 'matte' => true], LookGuesser::guess('trucks', 'Paris v3 longboard trucks black matte'));
        // Nothing in the name: no guess, the 3D board reads the photo.
        $this->assertSame([], LookGuesser::guess('trucks', 'Independent stage 4 trucks'));
    }

    public function test_bearings_take_a_colour_from_the_name(): void
    {
        $this->assertSame(['color' => '#c8202a'], LookGuesser::guess('lagers', 'Bones Reds bearings'));
        $this->assertSame([], LookGuesser::guess('griptape', 'Mob griptape black'));
    }
}
