<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Bestelnummer')->searchable(),
                TextColumn::make('name')->label('Klant')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('payment_method')->label('Betaling'),
                TextColumn::make('total_cents')->label('Totaal')->formatStateUsing(fn (int $state) => Money::format($state)),
                TextColumn::make('created_at')->label('Besteld op')->dateTime('j M, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(OrderStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                OrderActions::markPickedUp(),
                OrderActions::cancel(),
            ]);
    }
}
