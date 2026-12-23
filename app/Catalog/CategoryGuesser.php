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
        // Not a part, even with a part in the name: "Fingerboard Wheels", "Wheel Key Chain", "deck display".
        ['Accessoires', '/fingerboard|key ?chain|keyring|\\bstickers?\\b|wall mount|\\bdisplay\\b/'],
        // Clothing from a wheel or truck brand: "Santa Cruz Speedwheels ... hooded sweater".
        ['Kleding', '/\\bhood(ed|ie|y)?\\b|sweater|\\btee\\b|t-shirt|crewneck|longsleeve|jacket/'],
        // Before bearings: "Bones bearing cleaning unit" and "Speedcream bearing lubricant" are upkeep, not bearings.
        ['Tools', '/\\bclean(ing|er)?\\b|speed ?cream|lubricant|\\blube\\b/'],
        ['Complete', '/\\bcomplete\\b/'],

        ['Bolts', '/\\bbolts?\\b|\\bhardware\\b/'],
        // Before wheels: "surf junior shape Wheel wells Deck" is a deck.
        ['Decks', '/\\bdeck\\b/'],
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
