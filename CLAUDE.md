# Skateshop

Webshop voor een lokale skateshop. Demo- en portfolioproject.

## Stack
- Laravel 13, Livewire 4 (Alpine.js zit daarin), Tailwind 4, SQLite
- Geen React. Livewire voor alles wat de database nodig heeft, Alpine voor kleine dingen in de browser
- Later: een Python-service (FastAPI, Qdrant, Agno) die een beginner een setup adviseert. Nog niet beginnen

## Ontwerp
`docs/ontwerp-homepage.html` is de bron voor opmaak, teksten, kleuren en voorbeelddata. Neem de
opmaak over in Blade en Tailwind, niet de code zelf. De voorbeeldproducten en de tekeningen (SVG-paden)
staan onderin het script in `SHOP`.

- Donker thema. Achtergrond `#0e0e0d`, vlak `#1b1b19`, tekst `#e9e8e2`, accent `#d1d694`, oranje `#e2572b`, blauw `#2c4a52`
- Koppen in Russo One, tekst in Barlow
- Moet goed werken op een telefoon

Secties, van boven naar beneden:
1. Grote plek voor het logo, menu
2. Foto van de winkel, adres, openingstijden, socials
3. "Net aan de muur": 11 categorieën, maatfilter, producten aan een rail. Uitverkochte maten doorgestreept, producten zonder de gekozen maat vervagen
4. "Zo bouw je je eerste board": griptape, deck, trucks, wielen en lagers. Griptape en lagers zijn aparte onderdelen
5. "Parken in Eindhoven": kaart en knoppen per park
6. "Ons team" (de twee eigenaren) en "Onze skaters"
7. Footer met sponsors, socials en adres

Deckmaten: toon 7.75, 8.0, 8.125, 8.25 en 8.5, en de rest achter "Andere maten".

## Datamodel
- `categories`: name, slug, position
- `products`: category_id, name, slug, price_cents (integer, geen float), image
- `product_variants`: product_id, size (string, mag leeg zijn), stock

Een maat is altijd een variant met eigen voorraad. Zo werken een deck in 8.18, een schoen in 42 en een
hoodie in L hetzelfde. De lijst met maten komt uit de varianten en staat nergens vast in de code.

## Volgorde
1. Migraties, modellen en relaties, seeder met de voorbeelddata
2. Homepage met de vaste secties in Blade
3. De muur als Livewire-component, met tests voor het maatfilter
4. Productpagina en merken
5. Beheer met Filament
6. Bestellen: eerst reserveren en ophalen, daarna een testbetaling met Mollie

## Afspraken
- Code en commits in het Engels, teksten op de site in het Nederlands
- Een test bij elke belangrijke functie
- Deze repo is openbaar: geen naam, logo, foto's, socials of productdata van de echte winkel tot de eigenaar akkoord is
- Geheimen alleen in `.env`
- Verzin geen adres, openingstijden, namen of parken. Gebruik [haakjes] tot het echte gegeven er is
