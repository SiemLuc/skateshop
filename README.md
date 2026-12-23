# 100% Skateshop — new webshop

A new website for **100% Skateshop**, the local skate shop in Eindhoven. The current site lists the
products; this one is built to sell them, and to help someone who walks in for their first board.

The site is in Dutch, for the shop's customers. Built with Laravel, Livewire and Tailwind.

![The homepage: the shop, its address and opening hours](docs/screenshots/home.jpg)

## What it does

### For customers

**Net aan de muur.** The homepage opens on what just came in: decks, completes, trucks, wheels,
bearings, bolts, griptape, clothes and shoes. Pick your size and everything you can't get in that size
fades out; sizes that are sold out are struck through. Decks show the common sizes (7.75 to 8.5) first
and the rest under "Andere maten". The row scrolls with the arrows, by dragging or by swiping.

![Net aan de muur, with the size filter](docs/screenshots/home-wall.jpg)

**Bouw je eigen board.** Put a board together from what is actually in stock: deck, griptape, trucks,
wheels, bearings and bolts. The board is drawn in 3D from the product photos, with the real deck shape
and print, the griptape, the colour of the bearings and bolts, and stickers you can place and turn.
Filters by brand and size help you choose, and the builder picks the truck width that fits your deck. The whole set goes into the cart in one click. And yes, it can do a kickflip.

![The board builder with a 3D board](docs/screenshots/builder.jpg)

**Zo bouw je je eerste board.** A short guide to the five parts of a skateboard, for beginners and
their parents, with a link to the builder.

![Zo bouw je je eerste board](docs/screenshots/home-first-board.jpg)

**Parken en spots.** A map of the parks and street spots in Eindhoven, with a route link for each.

![Parks and spots on a map](docs/screenshots/home-spots.jpg)

**The rest of the shop.** Every category and brand has its own page, and every product a page where you
pick your size. The homepage also introduces the team and the shop's skaters, and shows its videos.

| Category | Product | Brands |
| --- | --- | --- |
| ![Decks](docs/screenshots/category.jpg) | ![A deck](docs/screenshots/product.jpg) | ![All brands](docs/screenshots/brands.jpg) |

**Ordering.** Reserve online and pay when you pick it up in the shop, or pay online through Mollie. Stock is taken when you order, so two people can't buy the last deck.

| Cart | Reserved |
| --- | --- |
| ![The cart](docs/screenshots/cart.jpg) | ![Order confirmation](docs/screenshots/order.jpg) |

It works on a phone as well as on a laptop.

<img src="docs/screenshots/home-mobile.jpg" alt="The homepage on a phone" width="300">

### For the shop

**Beheer** (`/admin`) is where the shop runs the site: products with a size and stock per size,
categories, brands with their logos, and orders. Most products don't need any extra work: the site
reads the shop's current website, sorts each product into a category and guesses how it looks on the
3D board (deck shape, wheel colour, bolt colour) from its name and photo. The shop can correct any of it.

![Products in the admin](docs/screenshots/admin-products.jpg)

Brand pages and the brand overview:

![A brand page](docs/screenshots/brand.jpg)

## How sizes work

A size is always a variant with its own stock. A deck in 8.25, a shoe in 42 and a hoodie in L work the
same way, and the list of sizes comes from what is in stock, not from the code.

## Planned

- An advisor that suggests a complete setup to a beginner (a separate Python service)

## Run it locally

Requires PHP 8.3+, Composer and Node.js. On Windows, [Laravel Herd](https://herd.laravel.com/windows)
installs all three.

```bash
composer run setup
php artisan db:seed
composer run dev
```

The seeder adds sample products and an admin login for `/admin`: `test@example.com` / `password`
(local only).

The shop's own details (address, opening hours, team, photos) and its product list are not in this
repository. Without them the site shows sample data and `[placeholders]`. To import the products from
the shop's current website, set `CATALOG_IMPORT_URL` in `.env` and run `php artisan catalog:import`.
To pay online, set `MOLLIE_KEY` (a Mollie test key works).

```bash
composer run test
```

## Built with

Laravel 13, Livewire 4 with Alpine.js, Tailwind CSS 4, Filament (admin), Three.js (3D board),
Leaflet with OpenStreetMap (map), Mollie (payments) and SQLite.
