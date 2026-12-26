<?php

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\CartController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ForYouController;
use App\Http\Controllers\Site\GoogleController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ShopController;
use App\Http\Middleware\CheckCustomerSession;
use App\Http\Middleware\RequireCustomer;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fr');
Route::get('/sitemap.xml', [PageController::class, 'sitemap']);
Route::get('/llms.txt', [PageController::class, 'llms']);
Route::get('/compte/google/retour', [GoogleController::class, 'callback'])->middleware('throttle:20,1,google');

Route::prefix('{locale}')->where(['locale' => 'fr|ar|en'])->middleware([SetLocale::class, CheckCustomerSession::class])->group(function () {
    Route::get('/', [ShopController::class, 'home'])->name('home');
    Route::get('/articles', [ShopController::class, 'catalog'])->name('catalog');
    Route::get('/rayon/{department}', [ShopController::class, 'department'])->whereIn('department', ['femme', 'homme', 'enfant', 'accessoires'])->name('department');
    Route::get('/categorie/{slug}', [ShopController::class, 'category'])->name('category');
    Route::get('/article/{slug}', [ShopController::class, 'product'])->name('product');
    Route::get('/magasins', [ShopController::class, 'stores'])->name('stores');

    Route::get('/promotions', [ShopController::class, 'promotions'])->name('promotions');
    Route::get('/questions', [PageController::class, 'faq'])->name('faq');
    Route::get('/infos/{page}', [PageController::class, 'legal'])->whereIn('page', PageController::LEGAL)->name('page');

    Route::get('/for-you', [ForYouController::class, 'index'])->name('for-you');
    Route::get('/for-you/demande/{token}', [ForYouController::class, 'show'])->name('for-you.request');
    Route::post('/for-you/demande/{token}', [ForYouController::class, 'answer'])->middleware('throttle:10,1,for-you-answer')->name('for-you.answer');
    Route::get('/for-you/demande/{token}/image/{index}', [ForYouController::class, 'image'])->whereNumber('index')->name('for-you.image');
    Route::get('/for-you/{slug}', [ForYouController::class, 'create'])->name('for-you.create');
    Route::post('/for-you/{slug}', [ForYouController::class, 'store'])->middleware('throttle:10,1,for-you')->block(20, 20)->name('for-you.store');

    Route::controller(AccountController::class)->prefix('compte')->group(function () {
        Route::get('/connexion', 'loginForm')->name('account.login');
        Route::post('/connexion', 'login')->middleware('throttle:20,1,login');
        Route::get('/inscription', 'registerForm')->name('account.register');
        Route::post('/inscription', 'register')->middleware('throttle:10,1,register');
        Route::get('/mot-de-passe', 'forgotForm')->name('account.forgot');
        Route::post('/mot-de-passe', 'forgot')->middleware('throttle:3,1,forgot');
        Route::get('/nouveau-mot-de-passe/{customer}', 'resetForm')->name('account.reset');
        Route::post('/nouveau-mot-de-passe/{customer}', 'reset')->middleware('throttle:10,1,reset');
        Route::get('/confirmer/{customer}', 'verify')->name('account.verify');
        Route::get('/google', [GoogleController::class, 'redirect'])->name('account.google');

        Route::middleware(RequireCustomer::class)->group(function () {
            Route::get('/', 'show')->name('account');
            Route::post('/', 'update')->name('account.update');
            Route::post('/acces', 'updateLogin')->middleware('throttle:10,1,access')->name('account.access');
            Route::post('/confirmer', 'resend')->middleware('throttle:3,1,resend')->name('account.resend');
            Route::post('/deconnexion', 'logout')->name('account.logout');
            Route::post('/ajouter/{type}/{token}', 'claim')->whereIn('type', ['order', 'custom'])->name('account.claim');
        });
    });

    Route::get('/panier', [CartController::class, 'show'])->name('cart');
    Route::post('/panier', [CartController::class, 'add'])->name('cart.add');
    Route::post('/panier/code', [CartController::class, 'code'])->middleware('throttle:15,1,promo-code')->name('cart.code');
    Route::post('/panier/{variant}', [CartController::class, 'update'])->whereNumber('variant')->name('cart.update');

    Route::get('/commande', [CheckoutController::class, 'show'])->name('checkout');
    // block : un double clic ne crée pas deux commandes.
    Route::post('/commande', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->block(10, 10)->name('checkout.store');
    Route::get('/commande/{token}', [CheckoutController::class, 'order'])->name('order');
});
