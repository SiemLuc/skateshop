<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', ['brandsByCategory' => $this->brandsByCategory()]);
    }

    /**
     * The "Merken in de winkel" list: a heading per kind of product, with brand names and,
     * when the brand has a page, a link.
     *
     * The list in config('shop.brands') wins when it is set (the private shop file has the
     * real list). Otherwise it comes from the products in the database.
     *
     * @return list<array{name: string, brands: list<array{name: string, url: ?string}>}>
     */
    private function brandsByCategory(): array
    {
        if (is_array($fromConfig = config('shop.brands'))) {
            return collect($fromConfig)
                ->map(fn (array $names, string $kind) => [
                    'name' => $kind,
                    'brands' => array_map(fn (string $name) => ['name' => $name, 'url' => null], $names),
                ])
                ->values()
                ->all();
        }

        return $this->brandsFromProducts();
    }

    /**
     * A brand shows under a category when it has at least one product there.
     * One query for the brands, one for the categories.
     */
    private function brandsFromProducts(): array
    {
        $brands = Brand::query()
            ->join('products', 'products.brand_id', '=', 'brands.id')
            ->select('brands.*', 'products.category_id')
            ->distinct()
            ->orderBy('brands.name')
            ->get()
            ->groupBy('category_id');

        return Category::query()
            ->orderBy('position')
            ->get()
            ->filter(fn (Category $category) => $brands->has($category->id))
            ->map(fn (Category $category) => [
                'name' => $category->name,
                'brands' => $brands[$category->id]
                    ->map(fn (Brand $brand) => ['name' => $brand->name, 'url' => route('brands.show', $brand)])
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
