<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Support\Sizes;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Net aan de muur": pick a category, optionally a size, and see which products fit.
 *
 * Only the choices live in the component (and in the URL, so a filtered wall can be shared).
 * Everything else is derived from the database on each render.
 */
class Wall extends Component
{
    #[Url(as: 'categorie')]
    public string $category = '';

    /** Empty means "Alles". */
    #[Url(as: 'maat')]
    public string $size = '';

    public bool $showAllSizes = false;

    public function pickCategory(string $slug): void
    {
        $this->category = $slug;
        $this->size = '';
        $this->showAllSizes = false;
    }

    public function pickSize(string $size): void
    {
        $this->size = $size;
    }

    public function toggleAllSizes(): void
    {
        $this->showAllSizes = ! $this->showAllSizes;
    }

    /** @return Collection<int, Category> */
    #[Computed]
    public function categories(): Collection
    {
        return Category::whereIn('slug', config('shop.wall', []))->orderBy('position')->get();
    }

    /**
     * The categories that are not on the wall, so they can still be reached from it.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function otherCategories(): Collection
    {
        return Category::whereNotIn('slug', config('shop.wall', []))->orderBy('position')->get();
    }

    #[Computed]
    public function current(): ?Category
    {
        return $this->categories->firstWhere('slug', $this->category)
            ?? $this->categories->first();
    }

    /** @return Collection<int, Product> */
    #[Computed]
    public function products(): Collection
    {
        if (! $this->current) {
            return new Collection;
        }

        return $this->current->products()->with('variants')->orderBy('id')->get();
    }

    /**
     * Every size in this category, sold out or not, in reading order.
     *
     * @return list<string>
     */
    #[Computed]
    public function sizes(): array
    {
        return Sizes::sort(
            $this->products->flatMap->variants->pluck('size')->filter()
        );
    }

    /** @return list<string> */
    #[Computed]
    public function visibleSizes(): array
    {
        $featured = $this->current?->featured_sizes;

        if (! $featured || $this->showAllSizes) {
            return $this->sizes;
        }

        return array_values(array_filter(
            $this->sizes,
            fn (string $size) => in_array($size, $featured, true) || $size === $this->size,
        ));
    }

    public function fits(Product $product): bool
    {
        return $this->size === '' || $product->isAvailable($this->size);
    }

    #[Computed]
    public function hint(): string
    {
        if ($this->size === '') {
            $anySoldOut = $this->products->flatMap->variants->contains(fn ($variant) => ! $variant->isInStock());

            return $anySoldOut ? 'Doorgestreepte maten zijn uitverkocht.' : 'Alles op voorraad.';
        }

        $fitting = $this->products->filter(fn (Product $product) => $this->fits($product))->count();

        return "{$fitting} van de {$this->products->count()} op voorraad in {$this->size}.";
    }

    public function render()
    {
        return view('livewire.wall');
    }
}
