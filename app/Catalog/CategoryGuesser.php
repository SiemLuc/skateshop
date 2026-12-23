<?php

namespace App\Catalog;

/**
 * Picks one of our categories from a product name, like "Thunder Polished Trucks 149" => Trucks.
 * The imported list pages don't say the category, so the name is all there is.
 *
 * Order matters: the first rule that matches wins. "Cruiser wheels" must be Wielen, but
 * "Complete with softer wheels" is a complete board.
 */
final class CategoryGuesser
{
    /** [category, pattern], tried in this order. */
    private const RULES = [
        ['Complete', '/\\bcomplete\\b/'],
        ['Bolts', '/\\bbolts?\\b|\\bhardware\\b/'],
        ['Wielen', '/wheels?\\b/'],
        ['Lagers', '/\\bbearings?\\b/'],
        ['Trucks', '/\\btrucks?\\b(?!brands)|\\(1set\\/2trucks\\)/'],
        ['Complete', '/\\bcruiser\\b|longboard|lonboard|surfskate|\\bpenny\\b/'],
        ['Griptape', '/\\bgrip(tape)?\\b/'],
        ['Decks', '/\\bdeck\\b/'],
        ['Tools', '/\\btool\\b|\\bwax\\b|risers?|bushings?|cushions|nipples|pivot cups?|kingpin|axle nuts|shockpads|shoe ?goo|lubricant|\\brails?\\b/'],
        // Before protection: "187 Killer Pads" is a brand that also makes backpacks.
        ['Accessoires', '/backpack|skatepack|\\bbag\\b/'],
        ['Bescherming', '/helmet|\\bpads?\\b|guards?\\b|protection|saver series/'],
        ['Schoenen', '/\\bshoes?\\b|\\bsneakers?\\b|old skool|half cab|sk8-hi|slip-on/'],
        // Headwear before clothing: a "fleece strapback cap" is a cap.
        ['Accessoires', '/beanie|\\bcap\\b|snapback|strapback|boonie|\\bhat\\b/'],
        ['Kleding', '/sweat|hood|\\btee\\b|shirt|longsleeve|\\bpants?\\b|jacket|shorts|jeans|\\bcrew\\b|pullover|trousers|chino|cargo|anorak|\\bvest\\b|fleece|windbreaker/'],
        ['Accessoires', '/socks|belt|bag|backpack|skatepack|gloves|bottle|sunglasses|shades|wallet|key|sticker|\\bpins?\\b|patch|mug|scarf|towel|fingerboard|freshe?ner|pouch|plush|charm|bowl|tail ?devil/'],
    ];

    public function guess(string $name): ?string
    {
        $name = mb_strtolower($name);

        foreach (self::RULES as [$category, $pattern]) {
            if (preg_match($pattern, $name)) {
                return $category;
            }
        }

        return null;
    }
}
