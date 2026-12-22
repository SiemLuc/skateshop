<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/categorie/{category}', [CatalogController::class, 'category'])->name('categories.show');
Route::get('/product/{product}', [CatalogController::class, 'product'])->name('products.show');
Route::get('/merken', [CatalogController::class, 'brands'])->name('brands.index');
Route::get('/merk/{brand}', [CatalogController::class, 'brand'])->name('brands.show');

Route::view('/bouw-je-board', 'build')->name('build');
Route::view('/winkelmand', 'cart')->name('cart');
Route::get('/bestelling/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/webhooks/mollie', [OrderController::class, 'mollieWebhook'])->name('webhooks.mollie');
