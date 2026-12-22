<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    /** Pay at pickup: stock is held until the customer comes by. */
    case Reserved = 'reserved';
    /** Online: stock is held while the customer is at Mollie. */
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Reserved => 'Gereserveerd',
            self::AwaitingPayment => 'Wacht op betaling',
            self::Paid => 'Betaald',
            self::PickedUp => 'Opgehaald',
            self::Cancelled => 'Geannuleerd',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Reserved, self::Paid => 'warning',
            self::AwaitingPayment => 'gray',
            self::PickedUp => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** Statuses that still hold stock and can be cancelled. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Reserved, self::AwaitingPayment, self::Paid], true);
    }
}
