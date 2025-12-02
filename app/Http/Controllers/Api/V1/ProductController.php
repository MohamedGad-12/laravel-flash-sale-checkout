<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller; 
use App\Models\Product;
use App\Models\Hold;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function show(int $id)
    {
        $product = Product::findOrFail($id);

        $key = "product:{$id}:available";
        $available = Cache::get($key);

        if ($available === null) {
            $activeHoldsQty = Hold::where('product_id', $id)
                ->where('status', 'active')
                ->sum('qty');
            $available = max(0, $product->stock - $activeHoldsQty);
            Cache::put($key, $available, now()->addSeconds(10)); // absorb bursts, recompute on writes
        }

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'stock' => $product->stock,
            'available' => $available,
        ]);
    }
}
