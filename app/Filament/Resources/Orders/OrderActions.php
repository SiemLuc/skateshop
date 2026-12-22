<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;

/** The two things staff do with an order, used in the table and on the order page. */
class OrderActions
{
    public static function markPickedUp(): Action
    {
        return Action::make('markPickedUp')
            ->label('Opgehaald')
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::Reserved, OrderStatus::Paid], true))
            ->requiresConfirmation()
            ->modalDescription(fn (Order $record) => $record->status === OrderStatus::Reserved
                ? "Heeft de klant {$record->total} betaald in de winkel?"
                : 'De klant heeft de bestelling opgehaald.')
            ->action(fn (Order $record) => $record->update(['status' => OrderStatus::PickedUp]));
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Annuleren')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->visible(fn (Order $record) => $record->status->isOpen())
            ->requiresConfirmation()
            ->modalDescription(fn (Order $record) => 'De artikelen gaan terug op voorraad.'
                .($record->status === OrderStatus::Paid ? ' Betaal het bedrag zelf terug via Mollie.' : ''))
            ->action(fn (Order $record) => $record->cancel());
    }
}
