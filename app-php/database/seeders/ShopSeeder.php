<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['BC01', 'Bàn chải đánh răng', 20000], ['KDR01', 'Kem đánh răng', 35000]] as [$code, $name, $price]) {
            Product::firstOrCreate(['stock_code' => $code], ['name' => $name, 'unit_price' => $price]);
        }
    }
}
