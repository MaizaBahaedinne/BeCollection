<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vide : le produit n'est pas personnalisable.
        Schema::table('products', fn (Blueprint $table) => $table->string('custom_shape', 20)->nullable());

        Schema::create('motifs', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('path');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            // Permet au client de suivre sa demande sans compte.
            $table->string('token', 40)->unique();
            $table->string('status', 20)->index();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            // Copies : la demande ne change pas si le produit ou le motif change.
            $table->string('product_name');
            $table->string('shape', 20);
            $table->string('color')->nullable();
            $table->string('color_hex', 7)->nullable();
            $table->string('size', 20)->nullable();
            $table->unsignedInteger('quantity');
            $table->json('design');
            $table->string('motif_name')->nullable();
            $table->string('motif_path')->nullable();
            $table->string('image_path')->nullable();
            $table->string('customer_name');
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->text('note')->nullable();
            $table->string('locale', 5)->default('fr');
            $table->unsignedInteger('price')->nullable();
            $table->unsignedInteger('deposit')->default(0);
            $table->timestamp('deposit_paid_at')->nullable();
            $table->text('reply')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_requests');
        Schema::dropIfExists('motifs');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('custom_shape'));
    }
};
