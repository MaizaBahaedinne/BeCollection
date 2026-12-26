<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Color;
use App\Models\Customer;
use App\Models\CustomRequest;
use App\Models\Mockup;
use App\Models\Motif;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\Store;
use App\Models\User;
use App\Policies\AdminOnlyPolicy;
use App\Services\Promotions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Promotions::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Category::class, Color::class, Customer::class, CustomRequest::class, Mockup::class, Motif::class, Product::class, ProductImage::class, ProductVariant::class, PromoCode::class, Promotion::class, Store::class, User::class] as $model) {
            Gate::policy($model, AdminOnlyPolicy::class);
        }
    }
}
