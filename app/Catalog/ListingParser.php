<?php

namespace App\Catalog;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Reads the product list pages of the shop's current website (see catalog:import).
 * Each listed item is one product in one size, with its own stock.
 */
final class ListingParser
{
    /**
     * @return list<array{name: string, image: ?string, price_cents: ?int, size: string, stock: int, description: string}>
     */
    public function items(string $html): array
    {
        $xpath = $this->xpath($html);
        $items = [];

        foreach ($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " proddtable ")]') as $block) {
            $name = $this->text($xpath, './/h1[contains(@class, "blogtitle")]/a', $block);

            if ($name === '') {
                continue;
            }

            $price = $this->text($xpath, './/div[@class="shopprice"]', $block);
            $size = $this->text($xpath, './/span[@class="shpsize"]', $block);
            $stock = $this->text($xpath, './/div[@class="shpmeta"]/span[starts-with(normalize-space(.), "Voorraad")]', $block);

            $items[] = [
                'name' => $name,
                'image' => $xpath->query('.//a[contains(@class, "shopthumb")]/img/@src', $block)->item(0)?->nodeValue,
                // "€ 50.00" => 5000
                'price_cents' => preg_match('/(\d+)[.,](\d{2})/', $price, $m) ? (int) $m[1] * 100 + (int) $m[2] : null,
                // "size: xs" => "xs"
                'size' => trim(preg_replace('/^size:\s*/i', '', $size)),
                // "Voorraad: 1" => 1. Sold-out items have no stock line.
                'stock' => preg_match('/\d+/', $stock, $m) ? (int) $m[0] : 0,
                'description' => $this->text($xpath, './/div[@class="shopdescription"]', $block),
            ];
        }

        return $items;
    }

    /** The highest page number in the pagination, or 1. */
    public function lastPage(string $html): int
    {
        preg_match_all('#/webshop/(\d+)/#', $html, $matches);

        return max([1, ...array_map('intval', $matches[1])]);
    }

    /**
     * The brand names in the shop's brand menu (links with "merk=").
     *
     * @return list<string>
     */
    public function brands(string $html): array
    {
        $xpath = $this->xpath($html);
        $names = [];

        foreach ($xpath->query('//a[contains(@href, "merk=")]') as $link) {
            $name = trim(preg_replace('/\s+/', ' ', $link->textContent));

            if ($name !== '') {
                $names[mb_strtolower($name)] = $name;
            }
        }

        return array_values($names);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        // The site's HTML is not strict; ignore the warnings. The XML prolog makes DOM read UTF-8.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }

    private function text(DOMXPath $xpath, string $query, DOMElement $context): string
    {
        $node = $xpath->query($query, $context)->item(0);

        return $node ? trim(preg_replace('/\s+/', ' ', $node->textContent)) : '';
    }
}
