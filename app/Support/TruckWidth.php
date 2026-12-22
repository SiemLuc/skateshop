<?php

namespace App\Support;

/**
 * The shop's rule of thumb: which truck axle width (mm) goes with a deck width (inch).
 * Still to be checked with the owner.
 */
final class TruckWidth
{
    /** Deck width up to and including => truck width. Wider than the last goes to WIDEST. */
    private const UP_TO = [
        '8.06' => '139',
        '8.38' => '144',
        '8.62' => '149',
        '9.0' => '159',
    ];

    private const WIDEST = '169';

    public static function forDeck(string $deckWidth): string
    {
        foreach (self::UP_TO as $upTo => $truck) {
            if ((float) $deckWidth <= (float) $upTo) {
                return $truck;
            }
        }

        return self::WIDEST;
    }
}
