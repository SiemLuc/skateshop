<?php

/*
 * Shop details shown on the site.
 *
 * Everything in [brackets] is a placeholder: this repo is public, so the real
 * details only go in once the owner agrees. Don't make them up.
 *
 * The real details live in ontwerp/prive/shop.php, which is not in git. When that
 * file exists, its keys replace the ones below (see the bottom of this file).
 * Tests never load it, so they always see the placeholders.
 *
 * Photos (logo, shop, team, skaters) are file names in storage/app/public/shop/,
 * also not in git. Without the file, the site shows a grey placeholder.
 */

$shop = [

    'city' => 'Eindhoven',
    'address' => '[Adres]',
    'postal_code' => '[Postcode] Eindhoven',
    'phone' => '[Telefoon]',

    // Day (or range of days) => hours.
    'opening_hours' => [
        '[Dagen]' => '[Openingstijden]',
    ],

    'logo' => 'logo.png',
    'photo' => 'winkel.png',

    'socials' => [
        'Instagram' => '#instagram',
        'Facebook' => '#facebook',
    ],

    // x and y are positions on the sketch map (viewBox 0 0 700 460).
    'parks' => [
        ['name' => '[Naam park 1]', 'x' => 250, 'y' => 190],
        ['name' => '[Naam park 2]', 'x' => 452, 'y' => 130],
        ['name' => '[Naam park 3]', 'x' => 425, 'y' => 335],
    ],

    'team_intro' => "Met z'n tweeën runnen ze de winkel. [Korte tekst over hoe het begon en sinds wanneer.]",

    'team' => [
        ['name' => '[Naam]', 'role' => '[Rol]', 'photo' => null],
        ['name' => '[Naam]', 'role' => '[Rol]', 'photo' => null],
    ],

    'skaters' => [
        ['name' => '[Naam]', 'instagram' => null, 'photo' => null],
        ['name' => '[Naam]', 'instagram' => null, 'photo' => null],
        ['name' => '[Naam]', 'instagram' => null, 'photo' => null],
        ['name' => '[Naam]', 'instagram' => null, 'photo' => null],
    ],

    'sponsors' => ['Sponsor', 'Sponsor', 'Partner'],

];

// Top-level replace, not recursive: a private list of three skaters must replace
// the four placeholders, not merge into them by index.
$private = base_path('ontwerp/prive/shop.php');

if (env('APP_ENV') !== 'testing' && file_exists($private)) {
    $shop = array_replace($shop, require $private);
}

return $shop;
