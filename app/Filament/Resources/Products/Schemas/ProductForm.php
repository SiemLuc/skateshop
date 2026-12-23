<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    /** Categories whose products are drawn by the 3D board from the look fields. Decks use their photo. */
    private const LOOK_CATEGORIES = ['trucks', 'wielen', 'lagers', 'bolts'];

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
                            ->required()
                            // The 3D section below depends on it.
                            ->live(),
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
                        TextInput::make('pack_size')
                            ->label('Stuks per verpakking')
                            ->helperText('Trucks per set van twee: 2. Dan gaat er één in de winkelmand bij "Bouw je eigen board".')
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        FileUpload::make('image')
                            ->label('Foto')
                            ->helperText('Decks: recht van boven, rechtop, op een effen achtergrond. Het 3D-board haalt het deck uit de foto.')
                            ->image()
                            ->disk('public')
                            ->directory('products'),
                        Textarea::make('description')
                            ->label('Omschrijving')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                // The look column is JSON; "look.color" edits one key inside it.
                Section::make('Op het 3D-board')
                    ->description('Kleur en vorm in "Bouw je eigen board". De maat komt uit de variant.')
                    ->columns(2)
                    ->visible(fn (Get $get) => in_array(self::categorySlug($get), self::LOOK_CATEGORIES, true))
                    ->schema([
                        ColorPicker::make('look.color')
                            ->label('Kleur')
                            ->required(),
                        Select::make('look.lift')
                            ->label('Hoogte')
                            ->options(['-0.003' => 'Laag', '0' => 'Normaal', '0.004' => 'Hoog'])
                            ->default('0')
                            ->formatStateUsing(fn ($state) => $state === null ? '0' : (string) (float) $state)
                            ->dehydrateStateUsing(fn ($state) => (float) $state)
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'trucks'),
                        Toggle::make('look.silver')
                            ->label('Zilver metaal')
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'trucks'),
                        Toggle::make('look.clear')
                            ->label('Doorzichtig')
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'wielen'),
                        Toggle::make('look.wide')
                            ->label('Breed, zoals een cruiserwiel')
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'wielen'),
                        Toggle::make('look.shiny')
                            ->label('Glanzend')
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'bolts'),
                        ColorPicker::make('look.shaft')
                            ->label('Kleur van de schroef')
                            ->visible(fn (Get $get) => self::categorySlug($get) === 'bolts'),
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

    /**
     * The slug of the category picked in the form. once() keeps the lookup for the rest of
     * the request, so the visible() checks share one query.
     */
    private static function categorySlug(Get $get): ?string
    {
        $slugs = once(fn () => Category::pluck('slug', 'id')->all());

        return $slugs[$get('category_id')] ?? null;
    }
}
