<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Hold;
use App\Http\Requests\HoldRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class HoldController extends Controller
{
    public function store(HoldRequest $req)
    {
        $data = $req->validated();

        $hold = DB::transaction(function () use ($data) {
            $product = Product::where('id', $data['product_id'])->lockForUpdate()->first();

            $activeHoldsQty = Hold::where('product_id', $product->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->sum('qty');

            $available = $product->stock - $activeHoldsQty;
            if ($available < $data['qty']) {
                throw ValidationException::withMessages([
                    'qty' => ["Requested qty exceeds available ({$available})."],
                ]);
            }

            $hold = Hold::create([
                'product_id' => $product->id,
                'qty' => $data['qty'],
                'expires_at' => now()->addMinutes(2),
                'status' => 'active',
            ]);

            Cache::put("product:{$product->id}:available", $available - $data['qty'], now()->addSeconds(10));

            return $hold;
        }, 3);

        return response()->json([
            'hold_id' => $hold->id,
            'expires_at' => $hold->expires_at->toISOString(),
        ], 201);
    }
}
