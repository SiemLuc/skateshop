<?php

namespace App\Support;

/**
 * Guesses how a part looks on the 3D board from its name, for products without a look
 * of their own (like imported ones): "Bones ATF Rough Riders Wheels White 80a" becomes
 * white cruiser wheels, "Independent hardware 1 inch red black" red bolts.
 *
 * A look set in the admin always wins over a guess.
 */
class LookGuesser
{
    /** Colour words, English and Dutch => colour. */
    private const COLOURS = [
        'black|zwart' => '#1b1b1c',
        'white|wit|natural|cream' => '#f0eee4',
        'reds?|rood' => '#c8202a',
        'blue|blauw|navy' => '#2456b8',
        'green|groen' => '#2f9a45',
        'yellow|geel' => '#e8c22a',
        'orange|oranje' => '#e2572b',
        'pink|roze' => '#e46aa5',
        'purple|paars' => '#6b3fa0',
        'gold|goud' => '#c9a227',
        'silver|zilver|chrome|polished|raw' => '#c4c6c8',
        'gr[ae]y|grijs' => '#8a8a86',
    ];

    /** @return array<string, mixed> */
    public static function guess(string $category, string $name): array
    {
        $colour = self::colour($name);

        return match ($category) {
            // Nothing in the name: no guess, so the 3D board reads the colour from the photo.
            'trucks' => array_filter([
                'color' => $colour === '#c4c6c8' ? null : $colour,
                'silver' => $colour === null ? null : $colour === '#c4c6c8',
                'shiny' => preg_match('/\b(polished|chrome)\b/i', $name) ? true : null,
                'matte' => preg_match('/\bmatte?\b/i', $name) ? true : null,
            ], fn ($value) => $value !== null),
            'bushings' => array_filter(['color' => $colour]),

            'wielen' => array_filter([
                'color' => $colour,
                'clear' => (bool) preg_match('/\b(clear|translucent|transparent)\b/i', $name),
                'cone' => (bool) preg_match('/\bconical\b/i', $name),
                // Soft, wide cruiser wheels: "cruiser", "cruisewheels", 78a to 86a.
                'wide' => ! preg_match('/\bconical\b/i', $name)
                    && preg_match('/cruis|\b(7\d|8[0-6])\s?a\b|rough riders/i', $name),
            ]),
            'lagers' => array_filter(['color' => $colour]),
            // A bag of mixed colours ("Rasta"): every colour once per truck.
            'bolts' => ($mix = self::mix($name)) ? ['colors' => $mix] : ($colour === null ? [] : array_filter([
                'color' => $colour,
                'shiny' => $colour !== '#1b1b1c',
                'shaft' => in_array($colour, ['#c9a227', '#c4c6c8'], true) ? $colour : null,
            ])),
            default => [],
        };
    }

    /** Names for a mix of colours => the colours, as in the bag. */
    private const MIXES = [
        'rasta' => ['#2f9a45', '#e8c22a', '#c8202a', '#1b1b1c'],
        'rainbow|multi(colou?r(ed)?)?|mixed|assorted' => ['#c8202a', '#e8c22a', '#2f9a45', '#2456b8'],
    ];

    /** @return list<string>|null */
    private static function mix(string $name): ?array
    {
        foreach (self::MIXES as $words => $colours) {
            if (preg_match("/\\b({$words})\\b/i", $name)) {
                return $colours;
            }
        }

        return null;
    }

    /** The first colour word in the name. */
    private static function colour(string $name): ?string
    {
        $first = null;

        foreach (self::COLOURS as $words => $colour) {
            if (preg_match("/\\b({$words})\\b/i", $name, $match, PREG_OFFSET_CAPTURE)
                && ($first === null || $match[0][1] < $first[0])) {
                $first = [$match[0][1], $colour];
            }
        }

        return $first[1] ?? null;
    }
}
