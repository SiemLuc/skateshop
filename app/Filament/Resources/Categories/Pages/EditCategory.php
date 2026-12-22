<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // The database blocks deleting a category that still has products, so hide the button then.
            DeleteAction::make()->hidden(fn ($record) => $record->products()->exists()),
        ];
    }
}
