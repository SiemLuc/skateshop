<?php

namespace App\Support;

/**
 * Sorts sizes the way a skater reads them.
 *
 * Sizes are strings, so a plain sort puts "10.0" before "8.0" and "XL" before "S".
 * Letter sizes follow clothing order; everything else is sorted as a number.
 */
class Sizes
{
    private const LETTERS = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

    /**
     * @param  iterable<string>  $sizes
     * @return list<string>
     */
    public static function sort(iterable $sizes): array
    {
        $sizes = collect($sizes)->unique()->values()->all();

        usort($sizes, fn (string $a, string $b) => self::rank($a) <=> self::rank($b));

        return $sizes;
    }

    private static function rank(string $size): float
    {
        $letter = array_search($size, self::LETTERS, true);

        return $letter !== false ? $letter : (float) $size;
    }
}
