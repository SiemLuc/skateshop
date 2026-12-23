<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['category_id', 'brand_id', 'name', 'slug', 'description', 'price_cents', 'pack_size', 'image', 'look'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'pack_size' => 'integer',
            'look' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** "€ 65" */
    protected function price(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->price_cents));
    }

    protected function imageUrl(): Attribute
    {
        // Seeded drawings live in public/images; uploads from the admin go to the public disk.
        return Attribute::get(fn () => match (true) {
            ! $this->image => null,
            str_starts_with($this->image, 'images/') => asset($this->image),
            default => Storage::disk('public')->url($this->image),
        });
    }

    /** True when at least one size (or the only, size-less variant) has stock. */
    /**
     * Whether the photo is a cut-out that hangs loose on the wall: the drawings and photos
     * that come with the site (public/images) for decks and completes. Uploaded and imported
     * photos have a background, so they are shown as square photos.
     */
    public function hasCutOutPhoto(?Category $category = null): bool
    {
        $category ??= $this->category;

        return $category->hasCutOutPhotos() && str_starts_with((string) $this->image, 'images/');
    }

    public function isAvailable(?string $size = null): bool
    {
        return $this->variants->contains(
            fn (ProductVariant $variant) => $variant->isInStock() && ($size === null || $variant->size === $size)
        );
    }
}
