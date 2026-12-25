<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Photos provisoires (Unsplash) pour les produits d'exemple seulement. */
class DemoPhotoSeeder extends Seeder
{
    public function run(): void
    {
        $photos = [
            'hoodies-exemple' => ['hoodie-1', 'hoodie-2'],
            'cargos-exemple' => ['cargo-1'],
            'casquettes-exemple' => ['casquette-1', 'casquette-2'],
            'sneakers-exemple' => ['sneakers-1'],
        ];
        foreach ($photos as $slug => $files) {
            $product = Product::where('slug', $slug)->doesntHave('images')->first();
            foreach ($product ? $files : [] as $position => $file) {
                $path = "produits/exemple-$file.jpg";
                Storage::disk('public')->put($path, file_get_contents(public_path("img/exemple/$file.jpg")));
                $product->images()->create(['path' => $path, 'position' => $position, 'alt' => ['fr' => 'Photo d’exemple']]);
            }
        }
    }
}
