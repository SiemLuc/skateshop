<?php

namespace Tests\Unit;

use App\Support\TruckWidth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TruckWidthTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function widths(): array
    {
        return [
            'narrow deck' => ['7.5', '139'],
            'edge of 139' => ['8.06', '139'],
            'just over' => ['8.125', '144'],
            'edge of 144' => ['8.38', '144'],
            '8.5' => ['8.5', '149'],
            'edge of 149' => ['8.62', '149'],
            'edge of 159' => ['9.0', '159'],
            'wider than 9' => ['10.0', '169'],
        ];
    }

    #[DataProvider('widths')]
    public function test_it_picks_the_truck_width_for_a_deck(string $deck, string $truck): void
    {
        $this->assertSame($truck, TruckWidth::forDeck($deck));
    }
}
