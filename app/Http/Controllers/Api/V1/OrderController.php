<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller; 
use App\Models\Hold;
use App\Models\Order;
use App\Models\Product;
use App\Http\Requests\OrderRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(OrderRequest $req)
    {
        $data = $req->validated();

        $order = DB::transaction(function () use ($data) {
            $hold = Hold::where('id', $data['hold_id'])->lockForUpdate()->first();

            if ($hold->status !== 'active' || $hold->expires_at->isPast()) {
                throw ValidationException::withMessages(['hold_id' => ['Hold invalid or expired.']]);
            }

            $product = Product::where('id', $hold->product_id)->lockForUpdate()->first();

            $hold->update(['status' => 'used']);

            $amount = $hold->qty * $product->price;

            return Order::create([
                'product_id' => $product->id,
                'hold_id' => $hold->id,
                'status' => 'pending_payment',
                'qty' => $hold->qty,
                'amount' => $amount,
            ]);
        });

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
            'amount' => $order->amount,
        ], 201);
    }
}
