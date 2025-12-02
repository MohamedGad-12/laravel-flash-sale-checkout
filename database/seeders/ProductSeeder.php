<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::updateOrCreate(
            ['id' => 1],
            ['name' => 'Flash Widget', 'stock' => 500, 'price' => 1999]
        );
    }
}
