<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Hold;
use App\Models\Product;

class HoldFactory extends Factory
{
    protected $model = Hold::class;
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'qty' => 1,
            'expires_at' => now()->addMinutes(2),
            'status' => 'active',
        ];
    }
}
