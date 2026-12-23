<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use App\Support\TruckWidth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * "Bouw je eigen board": pick one product and size per part, see it on the 3D board,
 * and put the whole set in the cart.
 *
 * The component only keeps the chosen variant id per part (and the two help answers).
 * Products, sizes, stock and prices are read from the database on each render.
 * After every change it sends the board to the browser as a "board-changed" event;
 * Alpine passes that on to the 3D board.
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

    /** Where the 3D camera goes when a tab opens. */
    public const CAMERA = [
        'decks' => 'onder',
        'griptape' => 'boven',
        'trucks' => 'truck',
        'wielen' => 'wiel',
        'lagers' => 'wiel',
        'bolts' => 'bout',
    ];

    /** Help question 1. Shoe size => [deck width, truck width]. */
    public const SHOES = [
        't/m 37' => ['7.75', '139'],
        '38 tot 41' => ['8.0', '139'],
        '42 tot 44' => ['8.25', '144'],
        '45 en groter' => ['8.5', '149'],
    ];

    /**
     * Help question 2. Where you ride => [wheel product slug, wheel size, why].
     * This is the spot where the Python advisor will plug in later.
     */
    public const PLACES = [
        'Skatepark' => ['park-101a', '54', 'Hard en snel, fijn op glad beton.'],
        'Op straat' => ['straat-99a', '52', 'Klein en licht, fijn voor trucs.'],
        'Rondrijden' => ['zacht-78a', '60', 'Groot en zacht, fijn op ruw asfalt.'],
    ];

    /** How many pieces of a part go on one board. */
    private const PIECES_PER_BOARD = ['trucks' => 2];

    /**
     * Used on the 3D board when a product has no look of its own yet,
     * like newly imported products. Edit the look in the admin.
     */
    private const DEFAULT_LOOKS = [
        'trucks' => ['color' => '#b9bab2', 'silver' => true],
        'wielen' => ['color' => '#f0eee4'],
        'lagers' => ['color' => '#b9bab2'],
        'bolts' => ['color' => '#1b1b1c'],
    ];

    /** The size to start with, when a product has it in stock. */
    private const START_SIZES = ['decks' => '8.25', 'wielen' => '54'];

    private const SIZE_LABELS = ['decks' => 'Breedte in inch', 'trucks' => 'Asbreedte', 'wielen' => 'Hoogte in mm'];

    private const NOTES = [
        'decks' => 'Je trucks passen we automatisch aan.',
        'griptape' => 'Eén vel, genoeg voor een deck. Wij plakken hem er in de winkel graag op.',
        'wielen' => 'Set van vier wielen, zonder lagers.',
        'lagers' => 'Set van acht, genoeg voor vier wielen.',
        'bolts' => 'Set van acht met moeren, om je trucks aan je deck vast te zetten.',
    ];

    /** The tab that is open. */
    public string $part = 'decks';

    /** @var array<string, int> part slug => chosen product_variant id */
    public array $picks = [];

    /** Answers to the help questions: a key of SHOES and of PLACES. */
    public ?string $shoe = null;

    public ?string $place = null;

    public function mount(): void
    {
        foreach ($this->parts as $slug => $category) {
            if ($first = $category->products->first()) {
                $this->pick($slug, $this->variantFor($first, self::START_SIZES[$slug] ?? null));
            }
        }

        $this->fitTrucks();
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

        if (! $product) {
            return;
        }

        // A new truck starts at the width that goes with the deck.
        $size = $this->part === 'trucks' ? $this->recommendedTruck() : $this->chosen($this->part)?->size;
        $this->pick($this->part, $this->variantFor($product, $size));

        if ($this->part === 'decks') {
            $this->fitTrucks();
        }

        $this->changed();
    }

    public function pickSize(string $size): void
    {
        $variant = $this->chosen($this->part)?->product->variants
            ->first(fn (ProductVariant $variant) => $variant->size === $size && $variant->isInStock());

        if (! $variant) {
            return;
        }

        $this->pick($this->part, $variant);

        if ($this->part === 'decks') {
            $this->fitTrucks();
        }

        $this->changed();
    }

    /** Answer a help question. With both answers, a matching deck, trucks and wheels go on the board. */
    public function answer(string $question, string $answer): void
    {
        match (true) {
            $question === 'shoe' && isset(self::SHOES[$answer]) => $this->shoe = $answer,
            $question === 'place' && isset(self::PLACES[$answer]) => $this->place = $answer,
            default => null,
        };

        if (! $this->shoe || ! $this->place) {
            return;
        }

        [$deckWidth] = self::SHOES[$this->shoe];
        [$wheelSlug, $wheelSize] = self::PLACES[$this->place];

        // Keep the chosen deck when it has the width; otherwise the first deck that does.
        $decks = $this->parts['decks']->products ?? collect();
        $deck = collect([$this->chosen('decks')?->product])->merge($decks)->filter()
            ->first(fn (Product $product) => $this->hasInStock($product, $deckWidth));
        if ($deck) {
            $this->pick('decks', $this->variantFor($deck, $deckWidth));
        }

        $wheel = ($this->parts['wielen'] ?? null)?->products->firstWhere('slug', $wheelSlug);
        if ($wheel) {
            $this->pick('wielen', $this->variantFor($wheel, $wheelSize));
        }

        $this->fitTrucks();
        $this->changed();
    }

    /** Put the whole set in the cart (two trucks, or one pair) and go to the cart. */
    public function addToCart(Cart $cart)
    {
        $set = [];

        foreach (array_keys($this->parts) as $slug) {
            $variant = $this->chosen($slug);
            $quantity = $variant ? $this->quantity($slug, $variant) : 0;

            if (! $variant || $variant->stock < $quantity) {
                $this->addError('set', 'Niet alles is nog op voorraad. Kies een ander onderdeel of een andere maat.');

                return null;
            }

            $set[] = [$variant, $quantity];
        }

        foreach ($set as [$variant, $quantity]) {
            $cart->add($variant, $quantity);
        }

        $this->dispatch('cart-updated');

        return $this->redirectRoute('cart');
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
    public function lines(): array
    {
        $lines = [];

        foreach (array_keys($this->parts) as $slug) {
            if ($variant = $this->chosen($slug)) {
                $quantity = $this->quantity($slug, $variant);

                $lines[] = [
                    'label' => ($quantity > 1 ? "{$quantity} × " : '').$variant->product->name.($variant->size ? ", {$variant->size}" : ''),
                    'quantity' => $quantity,
                    'cents' => $variant->product->price_cents * $quantity,
                ];
            }
        }

        return $lines;
    }

    public function total(): string
    {
        return Money::format(array_sum(array_column($this->lines(), 'cents')));
    }

    /**
     * What board.set() in resources/js/board3d.js needs, or null when a part is missing.
     * Ids change with the product, so the 3D board only rebuilds the part that changed.
     */
    public function board(): ?array
    {
        $parts = collect(array_keys(self::PARTS))->mapWithKeys(fn ($slug) => [$slug => $this->chosen($slug)]);

        if ($parts->contains(null)) {
            return null;
        }

        $look = fn (string $slug) => ($parts[$slug]->product->look ?? []) + (self::DEFAULT_LOOKS[$slug] ?? []);
        $id = fn (string $slug) => $slug.'-'.$parts[$slug]->product_id;

        return [
            // The 3D board finds the deck in its photo. A path, so the photo is always same-origin.
            'deck' => ['id' => $id('decks'), 'inch' => (float) $parts['decks']->size,
                // Without a photo: a plain wooden deck.
                ...($parts['decks']->product->image_url
                    ? ['photo' => parse_url($parts['decks']->product->image_url, PHP_URL_PATH)]
                    : ['base' => '#c9a66b', 'parts' => []])],
            'grip' => ['id' => $id('griptape'), 'parts' => $look('griptape')['parts'] ?? [], 'coarse' => $look('griptape')['coarse'] ?? false],
            // Sizes below 100 are a brand's own numbers (Ace 44): draw the width that fits the deck.
            'truck' => ['id' => $id('trucks'), 'mm' => (float) $parts['trucks']->size >= 100
                ? (float) $parts['trucks']->size
                : (float) TruckWidth::forDeck($parts['decks']->size), ...$look('trucks')],
            'wheel' => ['id' => $id('wielen'), 'mm' => (float) $parts['wielen']->size, ...$look('wielen')],
            'bearing' => ['id' => $id('lagers'), 'color' => $look('lagers')['color']],
            'bolt' => ['id' => $id('bolts'), ...$look('bolts')],
        ];
    }

    public function render()
    {
        return view('livewire.board-builder', [
            'tabs' => array_intersect_key(self::PARTS, $this->parts),
            'sizeLabel' => self::SIZE_LABELS[$this->part] ?? null,
            'note' => $this->part === 'trucks' ? $this->truckNote() : self::NOTES[$this->part] ?? '',
            'help' => $this->helpText(),
        ]);
    }

    private function pick(string $slug, ?ProductVariant $variant): void
    {
        if ($variant) {
            $this->picks[$slug] = $variant->id;
        }
    }

    private function changed(): void
    {
        $this->dispatch('board-changed', board: $this->board());
    }

    private function recommendedTruck(): ?string
    {
        $deck = $this->chosen('decks')?->size;

        return $deck ? TruckWidth::forDeck($deck) : null;
    }

    /** Move the trucks to the width that goes with the deck, or the closest in stock. */
    private function fitTrucks(): void
    {
        if ($trucks = $this->chosen('trucks')) {
            $this->pick('trucks', $this->variantFor($trucks->product, $this->recommendedTruck()));
        }
    }

    /** Two trucks per board: two single trucks, or one item when they are sold as a pair. */
    private function quantity(string $slug, ProductVariant $variant): int
    {
        $pieces = self::PIECES_PER_BOARD[$slug] ?? 1;

        return (int) ceil($pieces / max(1, $variant->product->pack_size));
    }

    private function truckNote(): string
    {
        $deck = $this->chosen('decks')?->size;
        $truck = $this->chosen('trucks')?->size;

        if (! $deck || ! $truck) {
            return 'Voor een compleet board heb je er twee nodig.';
        }

        // The rule of thumb is in mm (139, 144 ...). Some brands use their own numbers (Ace 44, 55).
        if ((float) $truck < 100) {
            return "Deze trucks gebruiken een eigen maat. Vraag in de winkel welke past bij je deck van {$deck}.";
        }

        $want = TruckWidth::forDeck($deck);

        return match ((float) $truck <=> (float) $want) {
            0 => "Deze breedte past bij je deck van {$deck}.",
            1 => "Breder dan we aanraden. Bij een deck van {$deck} past {$want}.",
            -1 => "Smaller dan we aanraden. Bij een deck van {$deck} past {$want}.",
        };
    }

    private function helpText(): string
    {
        if (! $this->shoe && ! $this->place) {
            return 'Beantwoord twee vragen en we zetten een passende set op je board.';
        }
        if (! $this->shoe) {
            return 'Kies nu je schoenmaat.';
        }
        if (! $this->place) {
            return 'Kies nu waar je wilt rijden.';
        }

        [$deck, $truck] = self::SHOES[$this->shoe];
        [$wheelSlug, $wheelSize, $why] = self::PLACES[$this->place];
        $wheel = ($this->parts['wielen'] ?? null)?->products->firstWhere('slug', $wheelSlug)?->name ?? 'passende';

        return "We raden een deck van {$deck} aan, met trucks van {$truck} en {$wheel} wielen van {$wheelSize} mm. {$why}";
    }

    private function hasInStock(Product $product, string $size): bool
    {
        return $product->variants->contains(fn (ProductVariant $variant) => $variant->size === $size && $variant->isInStock());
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
