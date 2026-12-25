<?php

use App\Http\Controllers\Site\CartController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ForYouController;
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

    Route::get('/for-you', [ForYouController::class, 'index'])->name('for-you');
    Route::get('/for-you/demande/{token}', [ForYouController::class, 'show'])->name('for-you.request');
    Route::post('/for-you/demande/{token}', [ForYouController::class, 'answer'])->middleware('throttle:10,1,for-you-answer')->name('for-you.answer');
    Route::get('/for-you/demande/{token}/image/{index}', [ForYouController::class, 'image'])->whereNumber('index')->name('for-you.image');
    Route::get('/for-you/{slug}', [ForYouController::class, 'create'])->name('for-you.create');
    Route::post('/for-you/{slug}', [ForYouController::class, 'store'])->middleware('throttle:10,1,for-you')->block(20, 20)->name('for-you.store');

    Route::get('/panier', [CartController::class, 'show'])->name('cart');
    Route::post('/panier', [CartController::class, 'add'])->name('cart.add');
    Route::post('/panier/{variant}', [CartController::class, 'update'])->whereNumber('variant')->name('cart.update');

    Route::get('/commande', [CheckoutController::class, 'show'])->name('checkout');
    // block : un double clic ne crée pas deux commandes.
    Route::post('/commande', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->block(10, 10)->name('checkout.store');
    Route::get('/commande/{token}', [CheckoutController::class, 'order'])->name('order');
});
