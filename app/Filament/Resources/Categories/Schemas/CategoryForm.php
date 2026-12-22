<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Naam')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('position')
                    ->label('Plek op de muur')
                    ->helperText('Lager staat verder naar links.')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('size_question')
                    ->label('Maatvraag')
                    ->placeholder('Welke maat rij je?'),
                TagsInput::make('featured_sizes')
                    ->label('Maten die meteen zichtbaar zijn')
                    ->helperText('Leeg laten om alle maten te tonen. De rest staat achter "Andere maten".'),
                TextInput::make('browse_label')
                    ->label('Linktekst onder de rail')
                    ->placeholder('Alle decks bekijken'),
            ]);
    }
}
