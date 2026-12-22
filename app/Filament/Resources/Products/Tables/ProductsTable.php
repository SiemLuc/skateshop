<?php

namespace App\Filament\Resources\Products\Tables;

use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Categorie')->sortable(),
                TextColumn::make('brand.name')->label('Merk')->placeholder('-'),
                TextColumn::make('price_cents')
                    ->label('Prijs')
                    ->formatStateUsing(fn (int $state) => Money::format($state))
                    ->sortable(),
                TextColumn::make('variants_sum_stock')
                    ->label('Voorraad')
                    ->sum('variants', 'stock')
                    ->badge()
                    ->color(fn (?int $state) => $state ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('category')->label('Categorie')->relationship('category', 'name'),
                SelectFilter::make('brand')->label('Merk')->relationship('brand', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
