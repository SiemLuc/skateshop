<?php

namespace App\Support;

class Money
{
    /**
     * 6500 => "€ 65", 6550 => "€ 65,50". Whole euros drop the cents, like in the design.
     */
    public static function format(int $cents): string
    {
        $decimals = $cents % 100 === 0 ? 0 : 2;

        return '€ '.number_format($cents / 100, $decimals, ',', '.');
    }
}
