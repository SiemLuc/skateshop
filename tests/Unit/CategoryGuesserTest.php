<?php

namespace Tests\Unit;

use App\Catalog\CategoryGuesser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CategoryGuesserTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function names(): array
    {
        return [
            'deck' => ['Acme Team Logo Deck 8.25', 'Decks'],
            'cruiser wheels are wheels' => ['Acme Cruiser Wheels 58mm 80a', 'Wielen'],
            'complete with wheels is a complete' => ['Acme Mini Complete with softer wheels', 'Complete'],
            'cruiser board' => ['Acme Cruiser 32 inch', 'Complete'],
            'trucks sold as a pair' => ['Acme Hollow 144 (1set/2trucks)', 'Trucks'],
            'nuts that fit all trucks are tools' => ['Acme set of 2 kingpin nuts (fits all truckbrands)', 'Tools'],
            'hardware' => ['Acme mounting hardware 1 inch', 'Bolts'],
            'riser pads are tools' => ['Acme Riser Pad 0.25 inch', 'Tools'],
            'knee pads' => ['Acme Knee Pads', 'Bescherming'],
            'a cap with fleece is a cap' => ['Acme fleece strapback cap', 'Accessoires'],
            'hoodie' => ['Acme hooded sweater black', 'Kleding'],
            'unknown' => ['Acme magazine issue 12', null],
        ];
    }

    #[DataProvider('names')]
    public function test_it_guesses_the_category_from_the_name(string $name, ?string $category): void
    {
        $this->assertSame($category, (new CategoryGuesser)->guess($name));
    }
}
