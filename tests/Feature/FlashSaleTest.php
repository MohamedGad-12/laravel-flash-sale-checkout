<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use App\Models\Product;
use App\Models\Order;
use App\Jobs\ExpireHoldsJob;
use Illuminate\Support\Str;

class FlashSaleTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'file']); // Use file cache for testing
    }

    public function test_parallel_holds_do_not_oversell(): void
    {
        $product = Product::factory()->create(['stock' => 10, 'price' => 1000]);

        $threads = 20;
        $responses = [];

        for ($i = 0; $i < $threads; $i++) {
            $responses[] = $this->postJson('/api/v1/holds', [
                'product_id' => $product->id,
                'qty' => 1
            ]);
        }

        $success = collect($responses)->filter(fn($r) => $r->status() === 201)->count();
        $this->assertSame(10, $success);

        $available = $this->getJson("/api/v1/products/{$product->id}")->json('available');
        $this->assertSame(0, $available);
    }

    public function test_hold_expiry_releases_availability(): void
    {
        $product = Product::factory()->create(['stock' => 3, 'price' => 1000]);

        $r = $this->postJson('/api/v1/holds', [
            'product_id' => $product->id,
            'qty' => 2
        ]);
        $this->assertSame(201, $r->status());

        $holdId = $r->json('hold_id');
        DB::table('holds')->where('id', $holdId)->update(['expires_at' => now()->subMinute()]);

        (new ExpireHoldsJob())->handle();

        $available = $this->getJson("/api/v1/products/{$product->id}")->json('available');
        $this->assertSame(3, $available);
    }

    public function test_webhook_is_idempotent_on_success(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => 1000]);

        $holdId = $this->postJson('/api/v1/holds', [
            'product_id' => $product->id,
            'qty' => 1
        ])->json('hold_id');

        $orderId = $this->postJson('/api/v1/orders', [
            'hold_id' => $holdId
        ])->json('order_id');

        $key = Str::uuid()->toString();
        $payload = ['idempotency_key' => $key, 'order_id' => $orderId, 'result' => 'success'];

        $r1 = $this->postJson('/api/v1/payments/webhook', $payload);
        $r2 = $this->postJson('/api/v1/payments/webhook', $payload);

        $this->assertSame(200, $r1->status());
        $this->assertSame(200, $r2->status());
        $this->assertSame('paid', Order::find($orderId)->status);
    }

    public function test_webhook_arrives_before_order_response(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => 1000]);

        $holdId = $this->postJson('/api/v1/holds', [
            'product_id' => $product->id,
            'qty' => 1
        ])->json('hold_id');

        $orderId = $this->postJson('/api/v1/orders', [
            'hold_id' => $holdId
        ])->json('order_id');

        $key = Str::uuid()->toString();
        $payload = ['idempotency_key' => $key, 'order_id' => $orderId, 'result' => 'success'];

        $this->postJson('/api/v1/payments/webhook', $payload);
        $this->postJson('/api/v1/payments/webhook', $payload);

        $this->assertSame('paid', Order::find($orderId)->status);
    }

    public function test_webhook_failure_cancels_and_releases(): void
    {
        $product = Product::factory()->create(['stock' => 2, 'price' => 1000]);

        $holdId = $this->postJson('/api/v1/holds', [
            'product_id' => $product->id,
            'qty' => 2
        ])->json('hold_id');

        $orderId = $this->postJson('/api/v1/orders', [
            'hold_id' => $holdId
        ])->json('order_id');

        $key = Str::uuid()->toString();
        $payload = ['idempotency_key' => $key, 'order_id' => $orderId, 'result' => 'failure'];

        $this->postJson('/api/v1/payments/webhook', $payload);

        $order = Order::find($orderId);
        $this->assertSame('canceled', $order->status);

        $available = $this->getJson("/api/v1/products/{$product->id}")->json('available');
        $this->assertSame(2, $available);
    }
}
