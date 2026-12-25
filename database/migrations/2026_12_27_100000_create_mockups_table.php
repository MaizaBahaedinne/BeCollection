<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mockups', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug')->unique();
            // Dessin fourni avec le site, ou vide quand la maquette est une photo.
            $table->string('shape', 20)->nullable();
            $table->string('front_path')->nullable();
            $table->string('back_path')->nullable();
            $table->json('zone')->nullable();
            $table->json('color_ids')->nullable();
            $table->json('sizes')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // Fermées au départ : l'administrateur ouvre celles qu'il sait fabriquer.
        $clothes = ['S', 'M', 'L', 'XL'];
        foreach ([
            ['tee', 't-shirt', ['T-shirt', 'تيشيرت', 'T-shirt'], $clothes],
            ['longsleeve', 't-shirt-manches-longues', ['T-shirt à manches longues', 'تيشيرت بأكمام طويلة', 'Long sleeve T-shirt'], $clothes],
            ['sweatshirt', 'sweatshirt', ['Sweatshirt', 'سويت شيرت', 'Sweatshirt'], $clothes],
            ['hoodie', 'hoodie', ['Hoodie', 'هودي', 'Hoodie'], $clothes],
            ['pull', 'pull', ['Pull', 'كنزة', 'Jumper'], $clothes],
            ['cap', 'casquette', ['Casquette', 'قبعة', 'Cap'], []],
            ['tote', 'tote-bag', ['Tote bag', 'حقيبة قماشية', 'Tote bag'], []],
        ] as $i => [$shape, $slug, $names, $sizes]) {
            DB::table('mockups')->insert([
                'name' => json_encode(array_combine(['fr', 'ar', 'en'], $names)), 'slug' => $slug, 'shape' => $shape,
                'sizes' => json_encode($sizes), 'position' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('custom_requests', function (Blueprint $table) {
            $table->string('shape', 20)->nullable()->change();
            $table->string('front_path')->nullable();
            $table->string('back_path')->nullable();
            $table->json('zone')->nullable();
            $table->json('images')->nullable();
        });

        // Anciennes demandes : un dessin simple devient une liste d'éléments.
        foreach (DB::table('custom_requests')->get() as $row) {
            $old = json_decode($row->design, true);
            $base = ['side' => $old['side'], 'x' => $old['x'] * 10, 'angle' => 0, 'ratio' => 1];
            $y = $old['y'] * 10;
            $layers = [];
            if ($row->image_path) {
                $layers[] = [...$base, 'type' => 'image', 'file' => 0, 'y' => $y, 'size' => $old['width'] * 7];
            } elseif ($row->motif_path) {
                $layers[] = [...$base, 'type' => 'motif', 'path' => $row->motif_path, 'name' => $row->motif_name, 'y' => $y, 'size' => $old['width'] * 7];
            }
            if ($old['text']) {
                $layers[] = [...$base, 'type' => 'text', 'text' => $old['text'], 'font' => $old['font'], 'color' => $old['color'],
                    'y' => $y + ($layers ? 350 : 0), 'size' => (int) min(300, $old['width'] * 15 / mb_strlen($old['text']))];
            }
            DB::table('custom_requests')->where('id', $row->id)->update(['design' => json_encode($layers), 'images' => json_encode($row->image_path ? [$row->image_path] : [])]);
        }

        Schema::table('custom_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->dropColumn(['motif_name', 'motif_path', 'image_path']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('custom_shape'));
    }

    public function down(): void
    {
        throw new RuntimeException('Cette migration ne peut pas être annulée sans perdre des dessins de clients.');
    }
};
