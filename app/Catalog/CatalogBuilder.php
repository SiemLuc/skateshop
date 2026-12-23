<?php

namespace App\Catalog;

/**
 * Turns the imported list items (one per product and size) into our products with variants.
 *
 * "Krooked Knox Deck Red 8.5" and "Krooked Knox Deck Red 8.25" become one product
 * "Krooked Knox Deck Red" with the variants 8.5 and 8.25. Only items in stock are kept.
 */
final class CatalogBuilder
{
    /** Menu entries on the old site that are not brands. */
    private const NOT_BRANDS = ['eindje', 'brandless'];

    public function __construct(private CategoryGuesser $guesser = new CategoryGuesser) {}

    /**
     * @param  list<array{name: string, image: ?string, price_cents: ?int, size: string, stock: int, description: string}>  $items
     * @param  list<string>  $brands
     * @return array{products: list<array<string, mixed>>, skipped: list<string>}
     */
    public function build(array $items, array $brands): array
    {
        $brands = $this->brandPatterns($brands);
        $groups = [];
        $skipped = [];

        foreach ($items as $item) {
            if ($item['stock'] < 1 || $item['price_cents'] === null) {
                continue;
            }

            $category = $this->guesser->guess($item['name']);

            if ($category === null) {
                $skipped[] = $item['name'];

                continue;
            }

            $size = $this->size($item['size'], $category);
            $name = $this->nameWithoutSize($item['name'], $item['size']);
            $key = mb_strtolower($name).'|'.$category.'|'.$item['price_cents'];

            $groups[$key] ??= [
                'category' => $category,
                'name' => $name,
                'brand' => $this->brand($item['name'], $brands),
                'price_cents' => $item['price_cents'],
                'description' => $item['description'] ?: null,
                'image_url' => $item['image'],
                // Trucks are often sold as a pair: then one item is enough for a board.
                'pack_size' => $category === 'Trucks' && preg_match('/1set\/2trucks|set of 2|2 truck set/i', $item['name']) ? 2 : 1,
                'variants' => [],
            ];

            $groups[$key]['variants'][$size] = ($groups[$key]['variants'][$size] ?? 0) + $item['stock'];
        }

        return ['products' => array_values($groups), 'skipped' => $skipped];
    }

    /**
     * Sizes like the rest of the shop: "xs" => "XS", a deck "8" => "8.0".
     */
    private function size(string $size, string $category): string
    {
        if (preg_match('/^(xxs|xs|s|m|l|xl|xxl)$/i', $size)) {
            return strtoupper($size);
        }

        if (in_array($category, ['Decks', 'Complete'], true) && preg_match('/^\d+$/', $size)) {
            return "{$size}.0";
        }

        return $size;
    }

    /** "Spitfire Conical Wheels 56mm 80a" with size 56 => "Spitfire Conical Wheels 80a". */
    private function nameWithoutSize(string $name, string $size): string
    {
        if (preg_match('/^(\d+)(?:[.,](\d+))?/', $size, $m)) {
            $number = $m[1].(isset($m[2]) ? '[.,]'.$m[2] : '(?:[.,]0+)?');
            // The last time the size appears, with an optional unit after it.
            $name = preg_replace('/\s*(?<![\d.,])'.$number.'(?:\s*(?:mm|inch|"))?(?![\d.,])(?!.*(?<![\d.,])'.$number.'(?![\d.,]))/i', '', $name);
        }

        $name = trim(preg_replace('/\s+/', ' ', $name), ' -');

        return mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
    }

    /**
     * The brand named first, as a whole word. Brands come first in a name, while a later
     * match is often a colour ("polished silver", "dark chocolate"). A collaboration like
     * "100% x Anti Hero" counts as the partner brand. Longer names win at the same spot.
     *
     * @param  array<string, string>  $patterns
     */
    private function brand(string $name, array $patterns): ?string
    {
        $name = preg_replace('/^100%\s*x\s*/i', '', mb_strtolower($name));
        $best = null;
        $bestAt = PHP_INT_MAX;

        foreach ($patterns as $brand => $pattern) {
            if (preg_match($pattern, $name, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $bestAt) {
                [$best, $bestAt] = [$brand, $m[0][1]];
            }
        }

        return $best;
    }

    private function brandName(string $brand): string
    {
        return $brand === mb_strtolower($brand) ? mb_convert_case($brand, MB_CASE_TITLE) : $brand;
    }

    /** @return array<string, string> brand => regex, longest names first */
    private function brandPatterns(array $brands): array
    {
        // The menu writes most brands in lower case: "anti hero" => "Anti Hero", "HUF" stays.
        $brands = array_filter(
            array_map(fn (string $brand) => $this->brandName(html_entity_decode($brand)), $brands),
            fn (string $brand) => ! in_array(mb_strtolower($brand), self::NOT_BRANDS, true),
        );
        usort($brands, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        $patterns = [];
        foreach ($brands as $brand) {
            $patterns[$brand] = '/(?<![a-z0-9])'.preg_quote(mb_strtolower($brand), '/').'(?![a-z0-9])/u';
        }

        return $patterns;
    }
}
