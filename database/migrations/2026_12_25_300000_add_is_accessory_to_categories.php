<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->boolean('is_accessory')->default(false)->after('position'));
        DB::table('categories')->whereIn('slug', ['casquettes', 'sneakers'])->update(['is_accessory' => true]);
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('is_accessory'));
    }
};
