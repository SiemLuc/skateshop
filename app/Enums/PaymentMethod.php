<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case AtPickup = 'at_pickup';
    case Online = 'online';

    public function getLabel(): string
    {
        return match ($this) {
            self::AtPickup => 'Bij ophalen',
            self::Online => 'Online',
        };
    }
}
