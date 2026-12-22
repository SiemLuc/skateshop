<?php

namespace App\Actions;

use RuntimeException;

class OutOfStock extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly ?string $size)
    {
        parent::__construct(trim("{$productName} {$size}").' is niet meer genoeg op voorraad.');
    }
}
