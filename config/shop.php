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

    // Public skate spots, from the design. lat and lng put them on the map (from OpenStreetMap). x and y are positions on the sketch map
    // (viewBox 0 0 700 460); side is where the label goes: start = right of the pin, end = left.
    'spots' => [
        [
            'label' => 'SHP',
            'name' => 'Stadhuisplein',
            'kind' => 'Straatspot, buiten',
            'text' => 'Het plein bij het stadhuis, midden in het centrum.',
            'address' => 'Stadhuisplein 1, 5611 EM Eindhoven',
            'lat' => 51.43515, 'lng' => 5.48047,
            'x' => 491, 'y' => 237, 'side' => 'start',
        ],
        [
            'label' => 'Area 51',
            'name' => 'Area 51 skatepark',
            'kind' => 'Skatepark, binnen',
            'text' => 'Groot indoor skatepark op Strijp-S. Check hun site voor de openingstijden.',
            'address' => 'Ketelhuisplein 18, 5617 AE Eindhoven',
            'lat' => 51.44797, 'lng' => 5.45652,
            'x' => 297, 'y' => 72, 'side' => 'start',
        ],
        [
            'label' => 'Kasteellaan',
            'name' => 'Skatepark Kasteellaan',
            'kind' => 'Skatepark, buiten',
            'text' => 'Buitenpark in het Messiaenpark.',
            'address' => 'Kasteellaan 28, 5653 JT Eindhoven',
            'lat' => 51.42363, 'lng' => 5.44476,
            'x' => 209, 'y' => 388, 'side' => 'start',
        ],
        [
            'label' => 'Piazza',
            'name' => 'Piazza',
            'kind' => 'Straatspot, buiten',
            'text' => 'Flatground in het centrum, vooral voor de late avond.',
            'address' => 'Piazza 1, 5611 AE Eindhoven',
            'lat' => 51.4416, 'lng' => 5.4771,
            'x' => 464, 'y' => 153, 'side' => 'end',
        ],
    ],

    // Null: the brands come from the products in the database.
    // Or a list per kind of product: ['Decks' => ['Merk', ...], ...].
    'brands' => null,

    // A string, or a list of paragraphs.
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

    // A url of null shows the text without a link.
    'videos' => [
        'featured' => [
            'title' => '[Titel van de nieuwe video]',
            // A file in storage/app/public/shop/, like the other photos.
            'image' => null,
            'text' => '[Wie hem maakte en waar hij over gaat.]',
            'url' => null,
            'crew' => [
                ['name' => '[Naam]', 'instagram' => null],
                ['name' => '[Naam]', 'instagram' => null],
                ['name' => '[Naam]', 'instagram' => null],
            ],
        ],
        'film' => [
            'title' => '[Titel van de shopfilm]',
            'image' => null,
            'text' => '[Wie hem maakte, met wie en hoe lang.]',
            'url' => null,
            'all_url' => null,
            'parts' => [
                ['name' => '[Naam]', 'length' => '[0:00]', 'url' => null],
                ['name' => '[Naam]', 'length' => '[0:00]', 'url' => null],
                ['name' => '[Naam]', 'length' => '[0:00]', 'url' => null],
            ],
        ],
        'more' => [
            ['title' => '[Titel video]', 'url' => null],
            ['title' => '[Titel video]', 'url' => null],
        ],
    ],

    /*
     * Stickers to put on the board in the builder. Each has a name, its width on the board in cm
     * and one file in storage/app/public/shop/stickers, or a file per colour:
     * ['name' => '[Sticker]', 'width' => 10, 'files' => ['rood' => 'sticker-rood.png', 'blauw' => ...]]
     */
    'stickers' => [],

    /*
     * Looks for the 3D board by product slug, for what the name does not say. The seeder puts
     * them on the product; the admin can still change them. Example: 'acme-bearings' => ['color' => '#2a3fb0']
     */
    'looks' => [],

    /*
     * The categories on "Net aan de muur", in their usual order. The wall shows what is new in
     * board parts and clothes; small stuff like wax and tools is in the shop.
     */
    'wall' => ['decks', 'complete', 'trucks', 'wielen', 'lagers', 'bolts', 'griptape', 'kleding', 'schoenen'],

    // php artisan catalog:import reads the product list of the shop's current website.
    // The URL lives in .env; the result goes to a file outside git, with the photos in
    // storage/app/public/shop/producten. The CatalogSeeder uses that file when it exists.
    'import' => [
        'url' => env('CATALOG_IMPORT_URL'),
        'file' => base_path('ontwerp/prive/catalogus.json'),
    ],

];

// Top-level replace, not recursive: a private list of three skaters must replace
// the four placeholders, not merge into them by index.
$private = base_path('ontwerp/prive/shop.php');

if (env('APP_ENV') !== 'testing' && file_exists($private)) {
    $shop = array_replace($shop, require $private);
}

return $shop;
