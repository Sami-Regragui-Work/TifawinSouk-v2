<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Small demo catalogue so the storefront is not empty after seeding. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            'Spices' => [
                ['Ras el Hanout 100g', 'Traditional Moroccan spice blend.', 35.00, 40],
                ['Saffron 1g', 'Taliouine saffron threads.', 120.00, 15],
                ['Ground Cumin 100g', 'Freshly ground cumin.', 18.00, 60],
            ],
            'Oils & Honey' => [
                ['Argan Oil 250ml', 'Cold-pressed culinary argan oil.', 95.00, 25],
                ['Orange Blossom Honey 500g', 'Raw honey from Souss-Massa.', 80.00, 30],
            ],
            'Crafts' => [
                ['Babouche Slippers', 'Handmade leather babouches.', 150.00, 20],
                ['Ceramic Tagine', 'Glazed Safi ceramic tagine, serves 4.', 220.00, 10],
            ],
        ];

        foreach ($catalogue as $title => $products) {
            $category = Category::firstOrCreate(['title' => $title]);

            foreach ($products as [$name, $description, $price, $stock]) {
                Product::updateOrCreate(
                    ['name' => $name],
                    [
                        'description' => $description,
                        'price' => $price,
                        'stock' => $stock,
                        'image_path' => null,
                        'categorie_id' => $category->id,
                    ]
                );
            }
        }
    }
}
