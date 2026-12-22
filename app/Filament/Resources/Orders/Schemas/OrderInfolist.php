<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Bestelling')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reference')->label('Bestelnummer'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('payment_method')->label('Betaling'),
                        TextEntry::make('total_cents')->label('Totaal')->formatStateUsing(fn (int $state) => Money::format($state)),
                        TextEntry::make('created_at')->label('Besteld op')->dateTime('j F Y, H:i'),
                        TextEntry::make('payment_id')->label('Mollie-betaling')->placeholder('-'),
                    ]),
                Section::make('Klant')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Naam'),
                        TextEntry::make('email')->label('E-mail')->copyable(),
                        TextEntry::make('phone')->label('Telefoon')->placeholder('-'),
                    ]),
                RepeatableEntry::make('items')
                    ->label('Artikelen')
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('product_name')->label('Product'),
                        TextEntry::make('size')->label('Maat')->placeholder('-'),
                        TextEntry::make('quantity')->label('Aantal'),
                        TextEntry::make('price_cents')->label('Prijs per stuk')->formatStateUsing(fn (int $state) => Money::format($state)),
                    ]),
            ]);
    }
}
