<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->boolean('ships_online')->default(true)->after('pickup_enabled');
            $table->unsignedInteger('position')->default(0)->after('ships_online');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            // Permet au client de suivre sa commande sans compte.
            $table->string('token', 40)->unique();
            $table->string('status', 20)->index();
            $table->string('fulfilment', 20);
            $table->foreignId('pickup_store_id')->nullable()->constrained('stores')->restrictOnDelete();
            $table->string('customer_name');
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('governorate')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->string('locale', 5)->default('fr');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping_fee')->default(0);
            $table->unsignedInteger('total');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            // Copie au moment de l'achat : la commande ne change pas si le produit change.
            $table->string('product_name');
            $table->string('color')->nullable();
            $table->string('size', 20)->nullable();
            $table->string('sku', 64);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->timestamps();
        });

        // Une ligne de stock pour chaque magasin et chaque déclinaison déjà créés.
        foreach (DB::table('stores')->pluck('id') as $store) {
            foreach (DB::table('product_variants')->pluck('id') as $variant) {
                DB::table('stock_levels')->insertOrIgnore(['store_id' => $store, 'product_variant_id' => $variant, 'quantity' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (['order_events', 'order_items', 'orders', 'settings'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(['ships_online', 'position']));
    }
};
