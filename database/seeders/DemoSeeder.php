<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Données d'exemple pour tester en local. À ne jamais lancer en ligne. */
class DemoSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        if (app()->isProduction() || Product::exists()) {
            throw new RuntimeException('Refusé : site en production ou produits déjà présents.');
        }

        $stores = collect(['a', 'b'])->map(fn ($x) => Store::create(['name' => 'Magasin exemple '.strtoupper($x), 'slug' => "magasin-exemple-$x"]));
        $black = Color::create(['name' => ['fr' => 'Noir', 'ar' => 'أسود', 'en' => 'Black'], 'hex' => '#000000']);
        $white = Color::create(['name' => ['fr' => 'Blanc', 'ar' => 'أبيض', 'en' => 'White'], 'hex' => '#ffffff']);
        $clothes = ['S', 'M', 'L', 'XL'];
        $items = [
            ['hoodies', ['Hoodies', 'هوديز', 'Hoodies'], 'Hoodie', $clothes],
            ['cargos', ['Cargos', 'سراويل كارغو', 'Cargo pants'], 'Cargo', $clothes],
            ['casquettes', ['Casquettes', 'قبعات', 'Caps'], 'Casquette', [null]],
            ['sneakers', ['Sneakers', 'أحذية رياضية', 'Sneakers'], 'Sneakers', ['40', '41', '42', '43']],
        ];

        foreach ($items as $i => [$slug, $names, $name, $sizes]) {
            $category = Category::create(['name' => array_combine(['fr', 'ar', 'en'], $names), 'slug' => $slug, 'position' => $i, 'is_accessory' => $i > 1]);
            $product = Product::create([
                'category_id' => $category->id, 'name' => ['fr' => "$name (exemple)"], 'slug' => "$slug-exemple",
                'audiences' => ['femme', 'homme'], 'price' => 1000, 'is_published' => true,
            ]);
            foreach ([$black, $white] as $color) {
                foreach ($sizes as $size) {
                    $variant = $product->variants()->create(['color_id' => $color->id, 'size' => $size, 'sku' => (string) str()->uuid()]);
                    $variant->update(['sku' => sprintf('BE-%05d', $variant->id)]);
                    $stores->each(fn ($store) => $stock->setCount($store, $variant, 5, 'Donnée exemple'));
                }
            }
        }
    }
}
