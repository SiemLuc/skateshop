<?php

namespace App\Console\Commands;

use App\Catalog\CatalogBuilder;
use App\Catalog\ListingParser;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports the products in stock from the shop's current website, with the owner's permission.
 *
 * It only reads pages robots.txt allows: the numbered list pages ({url}/webshop/{n}/) and the
 * shop page with the brand menu. The result is written outside git (config shop.import.file),
 * the photos to storage/app/public/shop/producten. Then: php artisan migrate:fresh --seed.
 */
class ImportCatalog extends Command
{
    protected $signature = 'catalog:import
        {--delay=1 : Seconds to wait between requests, to go easy on the website}
        {--without-images : Keep the photo URLs instead of downloading them}';

    protected $description = 'Import the products in stock from the shop\'s current website';

    private const IMAGE_DIRECTORY = 'shop/producten';

    public function handle(ListingParser $parser, CatalogBuilder $builder): int
    {
        $base = rtrim((string) config('shop.import.url'), '/');

        if ($base === '') {
            $this->error('Set CATALOG_IMPORT_URL in .env first.');

            return self::FAILURE;
        }

        $brands = $parser->brands($this->fetch("{$base}/shop/"));
        $first = $this->fetch("{$base}/webshop/1/");
        $lastPage = $parser->lastPage($first);
        $items = $parser->items($first);

        $this->info("{$lastPage} pages, ".count($brands).' brands.');
        $this->withProgressBar(range(2, max(2, $lastPage)), function (int $page) use ($parser, $base, $lastPage, &$items) {
            if ($page <= $lastPage) {
                $items = [...$items, ...$parser->items($this->fetch("{$base}/webshop/{$page}/"))];
            }
        });
        $this->newLine();

        ['products' => $products, 'skipped' => $skipped] = $builder->build($items, $brands);

        if (! $this->option('without-images')) {
            $products = $this->downloadImages($products);
        }

        $file = config('shop.import.file');
        File::ensureDirectoryExists(dirname($file));
        File::put($file, json_encode([
            'imported_at' => now()->toIso8601String(),
            'products' => $products,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->table(['Categorie', 'Producten'], collect($products)->countBy('category')->sortKeys()->map(fn ($count, $category) => [$category, $count])->values());
        $this->info(count($products).' products from '.count($items).' list items written to '.$file);

        if ($skipped) {
            $this->warn('Not imported, no category found: '.implode(', ', $skipped));
        }

        $this->line('Now run: php artisan migrate:fresh --seed');

        return self::SUCCESS;
    }

    private function fetch(string $url): string
    {
        sleep((int) $this->option('delay'));

        return $this->http()->get($url)->throw()->body();
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return list<array<string, mixed>>
     */
    private function downloadImages(array $products): array
    {
        $disk = Storage::disk('public');
        $used = [];

        $this->info('Downloading photos (photos already there are kept).');
        $bar = $this->output->createProgressBar(count($products));

        foreach ($products as &$product) {
            $url = $product['image_url'];
            unset($product['image_url']);
            $product['image'] = null;
            $bar->advance();

            if (! $url) {
                continue;
            }

            // One file per product, named after it: a re-import reuses photos already there.
            $name = Str::slug($product['category'].' '.$product['name']);
            $used[$name] = ($used[$name] ?? 0) + 1;
            $name .= $used[$name] > 1 ? '-'.$used[$name] : '';
            $path = self::IMAGE_DIRECTORY.'/'.$name.'.'.(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg');

            try {
                if (! $disk->exists($path)) {
                    $disk->put($path, $this->fetch($url));
                }
                $product['image'] = $path;
            } catch (Throwable $e) {
                $this->warn("\nNo photo for {$product['name']}: {$e->getMessage()}");
            }
        }

        unset($product);
        $bar->finish();
        $this->newLine();

        return $products;
    }

    private function http(): PendingRequest
    {
        return Http::withUserAgent('Mozilla/5.0 (compatible; skateshop-catalog-import)')
            ->timeout(30)
            ->retry(2, 1000);
    }
}
