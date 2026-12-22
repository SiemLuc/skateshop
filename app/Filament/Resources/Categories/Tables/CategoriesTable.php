<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable(),
                TextColumn::make('products_count')->label('Producten')->counts('products'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
