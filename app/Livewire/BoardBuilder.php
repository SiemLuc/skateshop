<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * "Bouw je eigen board": pick one product and size per part.
 *
 * The component only keeps the chosen variant id per part. Products, sizes, stock and
 * prices are read from the database on each render, so they are never stale.
 */
class BoardBuilder extends Component
{
    /** Category slug => what the part is called on a tab. In build order. */
    public const PARTS = [
        'decks' => 'Deck',
        'griptape' => 'Griptape',
        'trucks' => 'Trucks',
        'wielen' => 'Wielen',
        'lagers' => 'Lagers',
        'bolts' => 'Bolts',
    ];

    /** How many of a part go on one board: a truck is sold per piece. */
    private const QUANTITY = ['trucks' => 2];

    /** The size to start with, when a product has it in stock. */
    private const START_SIZES = ['decks' => '8.25', 'trucks' => '144', 'wielen' => '54'];

    private const SIZE_LABELS = ['decks' => 'Breedte in inch', 'trucks' => 'Asbreedte', 'wielen' => 'Hoogte in mm'];

    private const NOTES = [
        'decks' => 'Zeven lagen esdoorn, zonder griptape en trucks. Kies een breedte die past bij je schoenmaat.',
        'griptape' => 'Eén vel, genoeg voor een deck. Wij plakken hem er in de winkel graag op.',
        'trucks' => 'Per stuk. Voor een compleet board heb je er twee nodig. Kies een asbreedte die past bij je deck.',
        'wielen' => 'Set van vier wielen, zonder lagers.',
        'lagers' => 'Set van acht, genoeg voor vier wielen.',
        'bolts' => 'Set van acht met moeren, om je trucks aan je deck vast te zetten.',
    ];

    /** The tab that is open. */
    public string $part = 'decks';

    /** @var array<string, int> part slug => chosen product_variant id */
    public array $picks = [];

    public function mount(): void
    {
        foreach ($this->parts as $slug => $category) {
            $first = $category->products->first();

            if ($first) {
                $this->picks[$slug] = $this->variantFor($first, self::START_SIZES[$slug] ?? null)?->id;
            }
        }

        $this->picks = array_filter($this->picks);
    }

    public function openPart(string $slug): void
    {
        if (isset(self::PARTS[$slug])) {
            $this->part = $slug;
        }
    }

    /** Pick another product for the open part, keeping the size as close as possible. */
    public function pickProduct(int $productId): void
    {
        $product = ($this->parts[$this->part] ?? null)?->products->firstWhere('id', $productId);

        if ($product) {
            $this->picks[$this->part] = $this->variantFor($product, $this->chosen($this->part)?->size)?->id;
        }
    }

    public function pickSize(string $size): void
    {
        $variant = $this->chosen($this->part)?->product->variants
            ->first(fn (ProductVariant $variant) => $variant->size === $size && $variant->isInStock());

        if ($variant) {
            $this->picks[$this->part] = $variant->id;
        }
    }

    /**
     * The categories that make up a board, with products and variants, in build order.
     * One query per table, however many parts there are.
     *
     * @return array<string, Category>
     */
    #[Computed]
    public function parts(): array
    {
        $categories = Category::query()
            ->whereIn('slug', array_keys(self::PARTS))
            ->with(['products' => fn ($query) => $query->orderBy('id'), 'products.variants'])
            ->get()
            ->keyBy('slug');

        // Let a variant reach its product without another query.
        $categories->each(fn (Category $category) => $category->products->each(
            fn (Product $product) => $product->variants->each->setRelation('product', $product),
        ));

        return collect(self::PARTS)
            ->map(fn ($label, $slug) => $categories->get($slug))
            ->filter()
            ->all();
    }

    /**
     * The chosen variant of a part. The id comes from the browser, so it only counts
     * when it really belongs to one of that part's products.
     */
    public function chosen(string $slug): ?ProductVariant
    {
        $id = $this->picks[$slug] ?? null;

        return ($this->parts[$slug] ?? null)?->products
            ->flatMap->variants
            ->firstWhere('id', $id);
    }

    /** @return list<array{label: string, quantity: int, cents: int}> */
    #[Computed]
    public function lines(): array
    {
        $lines = [];

        foreach (array_keys($this->parts) as $slug) {
            if ($variant = $this->chosen($slug)) {
                $quantity = self::QUANTITY[$slug] ?? 1;

                $lines[] = [
                    'label' => ($quantity > 1 ? "{$quantity} × " : '').$variant->product->name.($variant->size ? ", {$variant->size}" : ''),
                    'quantity' => $quantity,
                    'cents' => $variant->product->price_cents * $quantity,
                ];
            }
        }

        return $lines;
    }

    #[Computed]
    public function total(): string
    {
        return Money::format(array_sum(array_column($this->lines, 'cents')));
    }

    public function render()
    {
        return view('livewire.board-builder', [
            'tabs' => array_intersect_key(self::PARTS, $this->parts),
            'sizeLabel' => self::SIZE_LABELS[$this->part] ?? null,
            'note' => self::NOTES[$this->part] ?? '',
        ]);
    }

    /**
     * The in-stock variant of a product closest to the wanted size. Sizes on board parts
     * are numbers (8.25, 144, 54), so "closest" is the smallest difference.
     */
    private function variantFor(Product $product, ?string $wantedSize): ?ProductVariant
    {
        $inStock = $product->variants->filter->isInStock();

        if ($wantedSize === null || $inStock->contains('size', $wantedSize)) {
            return $inStock->firstWhere('size', $wantedSize) ?? $inStock->first();
        }

        return $inStock
            ->sortBy(fn (ProductVariant $variant) => abs((float) $variant->size - (float) $wantedSize))
            ->first();
    }
}
