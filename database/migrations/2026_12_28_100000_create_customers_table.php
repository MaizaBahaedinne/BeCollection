<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Séparé de la table users : un client n'est jamais un membre de l'équipe.
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone', 30)->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('google_id')->nullable()->unique();
            // Change avec le mot de passe : ferme les autres sessions.
            $table->string('session_key', 40);
            $table->rememberToken();
            $table->string('governorate')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('locale', 5)->default('fr');
            $table->timestamps();
        });
        foreach (['orders', 'custom_requests'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete());
        }
    }

    public function down(): void
    {
        foreach (['orders', 'custom_requests'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        }
        Schema::dropIfExists('customers');
    }
};
