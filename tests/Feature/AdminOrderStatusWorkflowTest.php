<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminOrderStatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_skip_order_status_transition(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        $order = $this->createOrder('pending', 'unpaid');

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'order_status' => 'completed',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('pending', $order->fresh()->order_status);
    }

    public function test_admin_cancelling_unpaid_order_restores_stock_once(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        [$order, $product] = $this->createOrderWithItem('pending', 'unpaid', 3);

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'order_status' => 'cancelled',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'order_status' => 'cancelled',
        ])
            ->assertOk();

        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_admin_cannot_cancel_paid_order(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        [$order, $product] = $this->createOrderWithItem('processing', 'paid', 3);

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'order_status' => 'cancelled',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('processing', $order->fresh()->order_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_admin_cannot_cancel_paid_order_with_failed_payment_status(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        [$order, $product] = $this->createOrderWithItem('processing', 'paid', 3);

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'order_status' => 'cancelled',
            'payment_status' => 'failed',
            'reason' => 'Không hợp lệ.',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('processing', $order->fresh()->order_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_admin_paid_payment_moves_pending_order_to_processing(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        $order = $this->createOrder('pending', 'unpaid');

        $this->patchJson('/api/admin/orders/' . $order->id . '/status', [
            'payment_status' => 'paid',
            'transaction_code' => 'tx-manual-001',
            'reason' => 'Đã đối soát giao dịch chuyển khoản.',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('processing', $order->fresh()->order_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_admin_can_refund_late_payment_after_review(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        $order = $this->createOrder('cancelled', 'paid');
        $order->update([
            'payment_review_required' => true,
            'payment_review_reason' => 'Thanh toán đến muộn.',
        ]);

        $this->patchJson('/api/admin/orders/' . $order->id . '/payment-review', [
            'resolution' => 'refund',
            'reason' => 'Đã hoàn tiền cho khách.',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertFalse((bool) $order->fresh()->payment_review_required);
        $this->assertSame('refunded', $order->fresh()->payment_resolution);
    }

    public function test_admin_can_fulfill_late_payment_when_stock_is_available(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        [$order, $product] = $this->createOrderWithItem('cancelled', 'paid', 3);
        $order->update([
            'payment_review_required' => true,
            'payment_review_reason' => 'Thanh toán đến muộn.',
        ]);

        $this->patchJson('/api/admin/orders/' . $order->id . '/payment-review', [
            'resolution' => 'fulfill',
            'reason' => 'Đã xác nhận giao hàng.',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('processing', $order->fresh()->order_status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('fulfilled', $order->fresh()->payment_resolution);
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    private function createOrder(string $orderStatus, string $paymentStatus): Order
    {
        return Order::create([
            'order_code' => 'BAF-' . uniqid(),
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => $paymentStatus,
            'order_status' => $orderStatus,
        ]);
    }

    private function createOrderWithItem(
        string $orderStatus,
        string $paymentStatus,
        int $stockQuantity
    ): array {
        $category = Category::create(['name' => 'Test category']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test bouquet',
            'image' => 'test.jpg',
            'details' => 'Test product',
            'price' => 100000,
            'stock_quantity' => $stockQuantity,
        ]);
        $order = $this->createOrder($orderStatus, $paymentStatus);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 100000,
            'quantity' => 2,
            'subtotal' => 200000,
        ]);

        return [$order, $product];
    }
}
