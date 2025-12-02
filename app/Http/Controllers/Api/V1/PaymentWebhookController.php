<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller; 
use App\Models\Order;
use App\Models\Hold;
use App\Models\PaymentEvent;
use App\Http\Requests\PaymentWebhookControllerRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    public function handle(PaymentWebhookControllerRequest $req)
    {
        $data = $req->validated();

        $final = DB::transaction(function () use ($data) {
            $event = PaymentEvent::where('idempotency_key', $data['idempotency_key'])->first();
            if (!$event) {
                $event = PaymentEvent::create([
                    'order_id' => $data['order_id'],
                    'idempotency_key' => $data['idempotency_key'],
                    'result' => $data['result'],
                    'payload' => $data['payload'] ?? null,
                ]);
            }

            $order = Order::where('id', $event->order_id)->lockForUpdate()->first();
            $hold = Hold::where('id', $order->hold_id)->lockForUpdate()->first();

            if ($event->result === 'success') {
                if ($order->status !== 'paid') {
                    $order->update(['status' => 'paid']);
                }
            } else {
                if ($order->status === 'pending_payment') {
                    $order->update(['status' => 'canceled']);
                    if (in_array($hold->status, ['active', 'used'])) {
                        $hold->update(['status' => 'canceled']);
                        Cache::increment("product:{$order->product_id}:available", $hold->qty);
                    }
                }
            }

            return ['order_status' => $order->status];
        });

        return response()->json($final);
    }
}
