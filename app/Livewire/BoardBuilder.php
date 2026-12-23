<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\LookGuesser;
use App\Support\Money;
use App\Support\Sizes;
use App\Support\TruckWidth;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Where to cut a thin line out of the griptape, so you see at a glance which end is the nose.
     * A key of GRIP_CUTS, or null for none.
     */
    public ?string $gripCut = null;

    public const GRIP_CUTS = ['tail' => 'Bij de tail', 'midden' => 'In het midden', 'nose' => 'Bij de nose'];

    /**
     * Brand and size filters per part, like ['decks' => ['brands' => ['3'], 'sizes' => ['8.25']]].
     * Within a filter any value matches; brand and size together must both match.
     *
     * @var array<string, array{brands?: list<string>, sizes?: list<string>}>
     */
    public array $filters = [];

    public function mount(): void
    {
        foreach ($this->parts as $slug => $category) {
            if ($first = $category->products->first(fn (Product $product) => ! $this->isBushing($product))) {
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

    /** Switch a brand (id) or size on or off in the filter of the open part. */
    public function toggleFilter(string $kind, string $value): void
    {
        if (! in_array($kind, ['brands', 'sizes'], true)) {
            return;
        }

        $values = $this->filters[$this->part][$kind] ?? [];

        $this->filters[$this->part][$kind] = in_array($value, $values, true)
            ? array_values(array_diff($values, [$value]))
            : [...$values, $value];
    }

    public function clearFilters(): void
    {
        unset($this->filters[$this->part]);
    }

    /** The products of the open part that pass its filters. */
    public function products(): Collection
    {
        $brands = $this->filters[$this->part]['brands'] ?? [];
        $sizes = $this->filters[$this->part]['sizes'] ?? [];

        return ($this->parts[$this->part]->products ?? collect())
            ->reject(fn (Product $product) => $this->isBushing($product))
            ->when($brands,
                fn (Collection $products) => $products->filter(
                    fn (Product $product) => in_array((string) $product->brand_id, $brands, true),
                ))
            ->when($sizes, fn (Collection $products) => $products->filter(
                fn (Product $product) => $product->variants->contains(
                    fn (ProductVariant $variant) => in_array($variant->size, $sizes, true) && $variant->isInStock(),
                ),
            ))
            ->values();
    }

    /**
     * What the filters of the open part can choose from: the brands of its products
     * and the sizes in stock. Both come from the database.
     *
     * @return array{brands: array<int, string>, sizes: list<string>}
     */
    public function filterOptions(): array
    {
        $products = $this->parts[$this->part]->products ?? collect();

        return [
            'brands' => $products->pluck('brand')->filter()->unique('id')->sortBy('name')->pluck('name', 'id')->all(),
            'sizes' => Sizes::sort($products->flatMap->variants->filter->isInStock()->pluck('size')->filter()),
        ];
    }

    /** Pick another product for the open part, keeping the size as close as possible. */
    public function pickProduct(int $productId): void
    {
        $product = ($this->parts[$this->part] ?? null)?->products->firstWhere('id', $productId);

        if (! $product || $this->isBushing($product)) {
            return;
        }

        // A size in the filter comes first. A new truck starts at the width that goes with the deck.
        $size = collect($this->filters[$this->part]['sizes'] ?? [])
            ->first(fn (string $size) => $this->hasInStock($product, $size))
            ?? ($this->part === 'trucks' ? $this->recommendedTruck() : $this->chosen($this->part)?->size);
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

    /**
     * Bushings are sold with the trucks, so they are in that tab. They are not a truck:
     * picking a set only changes the rubbers in the trucks. Picking it again takes it off.
     */
    public function pickBushings(int $productId): void
    {
        $product = $this->bushings()->firstWhere('id', $productId);

        if (! $product) {
            return;
        }

        if ($this->chosen('bushings')?->product_id === $product->id) {
            unset($this->picks['bushings']);
        } else {
            $this->pick('bushings', $this->variantFor($product, null));
        }

        $this->changed();
    }

    /** The bushings in the trucks category. */
    public function bushings(): Collection
    {
        return ($this->parts['trucks']->products ?? collect())->filter(fn (Product $product) => $this->isBushing($product))->values();
    }

    /** Put the whole set in the cart (two trucks, or one pair) and go to the cart. */
    public function addToCart(Cart $cart)
    {
        $set = [];

        foreach ($this->slugs() as $slug) {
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
            ->with(['products' => fn ($query) => $query->orderBy('id'), 'products.variants', 'products.brand'])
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
        // Bushings live in the trucks category; a truck is never a bushing and the other way round.
        $category = $slug === 'bushings' ? 'trucks' : $slug;

        return ($this->parts[$category] ?? null)?->products
            ->filter(fn (Product $product) => $category !== 'trucks' || $this->isBushing($product) === ($slug === 'bushings'))
            ->flatMap->variants
            ->firstWhere('id', $id);
    }

    /** @return list<array{label: string, quantity: int, cents: int}> */
    public function lines(): array
    {
        $lines = [];

        foreach ($this->slugs() as $slug) {
            if ($variant = $this->chosen($slug)) {
                $quantity = $this->quantity($slug, $variant);
                // Size, count and cut line, shown under the name in the summary.
                $detail = implode(' · ', array_filter([
                    $variant->size,
                    $quantity > 1 ? "{$quantity} stuks" : null,
                    $slug === 'griptape' && $this->gripCut ? 'streep '.mb_strtolower(self::GRIP_CUTS[$this->gripCut]) : null,
                ]));

                $lines[] = [
                    'label' => ($quantity > 1 ? "{$quantity} × " : '').$variant->product->name.($variant->size ? ", {$variant->size}" : '')
                        .($slug === 'griptape' && $this->gripCut ? ', streep '.mb_strtolower(self::GRIP_CUTS[$this->gripCut]) : ''),
                    'part' => self::PARTS[$slug] ?? 'Bushings',
                    'name' => $variant->product->name,
                    'detail' => $detail,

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

        // A look from the admin first, then what the name tells, then the defaults.
        $look = fn (string $slug) => ($parts[$slug]->product->look ?? [])
            + LookGuesser::guess($slug, $parts[$slug]->product->name)
            + (self::DEFAULT_LOOKS[$slug] ?? []);
        $id = fn (string $slug) => $slug.'-'.$parts[$slug]->product_id;
        // A path, so the photo is always same-origin and the 3D board may read its pixels.
        $photo = fn (string $slug) => ($url = $parts[$slug]->product->image_url) ? parse_url($url, PHP_URL_PATH) : null;
        $grip = $look('griptape');

        return [
            // The 3D board finds the deck in its photo and takes over its shape.
            'deck' => ['id' => $id('decks'), 'inch' => $this->number($parts['decks'], 6, 11, 8.25),
                // Without a photo: a plain wooden deck.
                ...($photo('decks') ? ['photo' => $photo('decks')] : ['base' => '#c9a66b', 'parts' => []])],
            // A drawn griptape (the seeded ones), or else the photo of the sheet.
            // A colour from the admin or config('shop.looks') wins over the photo: for a photo of a package.
            'grip' => ['id' => $id('griptape'), 'parts' => $grip['parts'] ?? [], 'coarse' => $grip['coarse'] ?? false, 'cut' => $this->gripCut,
                'color' => $grip['color'] ?? null,
                ...(empty($grip['parts']) && empty($grip['color']) && $photo('griptape') ? ['photo' => $photo('griptape')] : [])],

            // Sizes below 100 are a brand's own numbers (Ace 44): draw the width that fits the deck.
            'truck' => ['id' => $id('trucks'), 'mm' => (float) $parts['trucks']->size >= 100
                ? (float) $parts['trucks']->size
                : (float) TruckWidth::forDeck($parts['decks']->size), ...$look('trucks'),
                // Neither the admin nor the name tells the colour: the 3D board reads it from the photo.
                ...(! $parts['trucks']->product->look && ! array_intersect_key(LookGuesser::guess('trucks', $parts['trucks']->product->name), ['color' => 1, 'silver' => 1])
                    ? ['photo' => $photo('trucks')] : []),
                ...$this->bushingLook()],
            // The print and the colour come from the photo; a colour set in the admin goes first.

            'wheel' => ['id' => $id('wielen'), 'mm' => $this->number($parts['wielen'], 45, 75, 54), ...$look('wielen'),
                'named' => isset($parts['wielen']->product->look['color']),
                ...($photo('wielen') && ! str_starts_with($parts['wielen']->product->image, 'images/') ? ['photo' => $photo('wielen')] : [])],

            'bearing' => ['id' => $id('lagers'), 'color' => $look('lagers')['color']],
            'bolt' => ['id' => $id('bolts'), ...$look('bolts')],
        ];
    }

    /** Cut a line in the griptape, or none with null (or an unknown place). */
    public function cutGrip(?string $where): void
    {
        $this->gripCut = isset(self::GRIP_CUTS[$where]) ? $where : null;

        $this->changed();
    }

    /**
     * The stickers from config('shop.stickers') whose file exists, one per colour.
     *
     * @return list<array{key: string, name: string, url: string, width: float}>
     */
    public function stickers(): array
    {
        $stickers = [];

        foreach (config('shop.stickers', []) as $sticker) {
            foreach ($sticker['files'] ?? [] as $colour => $file) {
                $path = 'shop/stickers/'.$file;

                if (Storage::disk('public')->exists($path)) {
                    $stickers[] = [
                        'key' => pathinfo($file, PATHINFO_FILENAME),
                        'name' => trim($sticker['name'].' '.$colour),
                        // A path, so the 3D board may read the pixels (same origin).
                        'url' => parse_url(Storage::disk('public')->url($path), PHP_URL_PATH),
                        // In metres on the 3D board.
                        'width' => ($sticker['width'] ?? 10) / 100,
                    ];
                }
            }
        }

        return $stickers;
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

    /**
     * A size as a number for the 3D board: the variant's size, or else a number in the
     * product name ("cruisewheels white 61mm"), when it lies between min and max.
     */
    private function number(ProductVariant $variant, float $min, float $max, float $default): float
    {
        preg_match_all('/\d+(?:\.\d+)?/', $variant->size.' '.$variant->product->name, $numbers);

        return (float) collect($numbers[0])->first(fn (string $number) => $number >= $min && $number <= $max, $default);
    }

    /** The colour of the chosen bushings, from the name or else from the photo. */
    private function bushingLook(): array
    {
        $product = $this->chosen('bushings')?->product;

        if (! $product) {
            return [];
        }

        $colour = $product->look['color'] ?? LookGuesser::guess('bushings', $product->name)['color'] ?? null;
        $url = $product->image_url;

        return ['bushing' => $product->id, ...($colour ? ['bushingColor' => $colour] : ($url ? ['bushingPhoto' => parse_url($url, PHP_URL_PATH)] : []))];
    }

    /** The parts that make a board, plus the bushings when picked. */
    private function slugs(): array
    {
        return [...array_keys($this->parts), ...($this->chosen('bushings') ? ['bushings'] : [])];
    }

    private function isBushing(Product $product): bool
    {
        return (bool) preg_match('/\bbushings?\b/i', $product->name);
    }

    private function hasInStock(

        Product $product, string $size): bool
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
