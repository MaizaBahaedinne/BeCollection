<?php

use App\Http\Controllers\Site\CartController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ShopController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fr');

Route::prefix('{locale}')->where(['locale' => 'fr|ar|en'])->middleware(SetLocale::class)->group(function () {
    Route::get('/', [ShopController::class, 'home'])->name('home');
    Route::get('/articles', [ShopController::class, 'catalog'])->name('catalog');
    Route::get('/rayon/{department}', [ShopController::class, 'department'])->whereIn('department', ['femme', 'homme', 'enfant', 'accessoires'])->name('department');
    Route::get('/categorie/{slug}', [ShopController::class, 'category'])->name('category');
    Route::get('/article/{slug}', [ShopController::class, 'product'])->name('product');
    Route::get('/magasins', [ShopController::class, 'stores'])->name('stores');

    Route::get('/panier', [CartController::class, 'show'])->name('cart');
    Route::post('/panier', [CartController::class, 'add'])->name('cart.add');
    Route::post('/panier/{variant}', [CartController::class, 'update'])->whereNumber('variant')->name('cart.update');

    Route::get('/commande', [CheckoutController::class, 'show'])->name('checkout');
    // block : un double clic ne crée pas deux commandes.
    Route::post('/commande', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->block(10, 10)->name('checkout.store');
    Route::get('/commande/{token}', [CheckoutController::class, 'order'])->name('order');
});
