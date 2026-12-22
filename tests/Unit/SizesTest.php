<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\Sizes;
use PHPUnit\Framework\TestCase;

class SizesTest extends TestCase
{
    public function test_numeric_sizes_sort_as_numbers_not_strings(): void
    {
        $this->assertSame(['7.5', '8.0', '8.125', '8.25', '10.0'], Sizes::sort(['10.0', '8.25', '7.5', '8.125', '8.0']));
    }

    public function test_letter_sizes_sort_in_clothing_order(): void
    {
        $this->assertSame(['XS', 'S', 'M', 'L', 'XL', 'XXL'], Sizes::sort(['XL', 'S', 'XXL', 'M', 'XS', 'L']));
    }

    public function test_duplicates_are_removed(): void
    {
        $this->assertSame(['8.0', '8.5'], Sizes::sort(['8.5', '8.0', '8.5']));
    }

    public function test_money_drops_cents_for_whole_euros(): void
    {
        $this->assertSame('€ 65', Money::format(6500));
        $this->assertSame('€ 12,50', Money::format(1250));
        $this->assertSame('€ 1.200', Money::format(120000));
    }
}
