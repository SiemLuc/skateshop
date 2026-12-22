<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', ['brandsByCategory' => $this->brandsByCategory()]);
    }

    /**
     * Brands per category, worked out from the products: a brand shows under a category
     * when it has at least one product there. One query for the brands, one for the categories.
     *
     * @return list<array{category: Category, brands: Collection<int, Brand>}>
     */
    private function brandsByCategory(): array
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
            ->map(fn (Category $category) => ['category' => $category, 'brands' => $brands[$category->id]])
            ->values()
            ->all();
    }
}
