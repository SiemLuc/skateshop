<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'position', 'size_question', 'featured_sizes', 'browse_label'])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'featured_sizes' => 'array',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Decks and complete boards are cut-out photos (transparent background) that hang
     * loose on the wall. Everything else is a square photo.
     */
    public function hasCutOutPhotos(): bool
    {
        return in_array($this->slug, ['decks', 'complete'], true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
