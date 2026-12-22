<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Product')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Naam')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('category_id')
                            ->label('Categorie')
                            ->relationship('category', 'name')
                            ->required(),
                        Select::make('brand_id')
                            ->label('Merk')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload(),
                        // Stored in cents, edited in euros.
                        TextInput::make('price_cents')
                            ->label('Prijs')
                            ->prefix('€')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->formatStateUsing(fn (?int $state) => $state === null ? null : $state / 100)
                            ->dehydrateStateUsing(fn ($state) => (int) round((float) $state * 100)),
                        FileUpload::make('image')
                            ->label('Foto')
                            ->image()
                            ->disk('public')
                            ->directory('products'),
                    ]),

                Section::make('Maten en voorraad')
                    ->description('Eén regel per maat. Laat de maat leeg voor een product zonder maten.')
                    ->schema([
                        Repeater::make('variants')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(2)
                            ->defaultItems(1)
                            ->addActionLabel('Maat toevoegen')
                            ->schema([
                                TextInput::make('size')->label('Maat'),
                                TextInput::make('stock')
                                    ->label('Voorraad')
                                    ->required()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0),
                            ]),
                    ]),
            ]);
    }
}
