<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ExpireUnpaidOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireUnpaidOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_unpaid_order_restores_stock_only_once(): void
    {
        config(['baflorist.payment.timeout_seconds' => 90]);

        $category = Category::create(['name' => 'Payment test']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test bouquet',
            'image' => 'test.jpg',
            'details' => 'Test product',
            'price' => 100000,
            'stock_quantity' => 3,
        ]);
        $order = Order::create([
            'order_code' => 'BAF-TST1',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100000,
            'quantity' => 2,
            'subtotal' => 200000,
        ]);

        $order->forceFill(['created_at' => now()->subSeconds(91)])->save();
        $expirationService = app(ExpireUnpaidOrders::class);

        $this->assertTrue($expirationService->expireIfDue((int) $order->id));
        $this->assertFalse($expirationService->expireIfDue((int) $order->id));
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
    }

    public function test_order_cannot_be_cancelled_before_its_payment_deadline(): void
    {
        config(['baflorist.payment.timeout_seconds' => 90]);

        $category = Category::create(['name' => 'Payment test']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test bouquet',
            'image' => 'test.jpg',
            'details' => 'Test product',
            'price' => 100000,
            'stock_quantity' => 1,
        ]);
        $order = Order::create([
            'order_code' => 'BAF-TST2',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $this->postJson('/api/payments/cancel/' . $order->order_code, [
            'sender_phone' => '0900000001',
        ])->assertStatus(409)
            ->assertJsonPath('payment_status', 'unpaid');

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame('pending', $order->fresh()->order_status);
    }
}
