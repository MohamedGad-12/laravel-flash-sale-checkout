<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Hold;

class OrderFactory extends Factory
{
    protected $model = Order::class;
    public function definition(): array
    {
        $product = Product::factory()->create();
        $hold = Hold::factory()->create(['product_id' => $product->id]);
        return [
            'product_id' => $product->id,
            'hold_id' => $hold->id,
            'status' => 'pending_payment',
            'qty' => $hold->qty,
            'amount' => $hold->qty * $product->price,
        ];
    }
}
