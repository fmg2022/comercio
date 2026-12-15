<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 29/10/2024
        $json = file_get_contents('database/json/productos.json');
        $data = json_decode($json, true);

        foreach ($data as $product) {
            $category_id = DB::table('categories')
                ->where('name', $product['category'])->value('id');
            $brand_id = DB::table('brands')
                ->where('name', $product['brand'])->value('id');

            DB::table('products')->updateOrInsert(
                ['sku' => $product['SKU']],
                [
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'stock' => $product['stock'],
                    'min_stock' => rand(10, 20),
                    'weight' => $product['weight'],
                    'container' => $product['container'],
                    'description' => $product['description'],
                    'image' => $product['image'],
                    'category_id' => $category_id,
                    'brand_id' => $brand_id
                ]
            );
        }
    }
}
