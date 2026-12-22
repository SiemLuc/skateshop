<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function category(Category $category): View
    {
        return view('catalog.category', [
            'category' => $category,
            'products' => $category->products()->with(['category', 'variants'])->orderBy('name')->get(),
        ]);
    }

    public function product(Product $product): View
    {
        $product->load(['category', 'brand', 'variants']);

        return view('catalog.product', ['product' => $product]);
    }

    public function brands(): View
    {
        return view('catalog.brands', [
            'brands' => Brand::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function brand(Brand $brand): View
    {
        return view('catalog.brand', [
            'brand' => $brand,
            'products' => $brand->products()->with(['category', 'variants'])->orderBy('name')->get(),
        ]);
    }
}
