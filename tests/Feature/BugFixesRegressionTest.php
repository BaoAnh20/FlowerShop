<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BugFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_categories_endpoint_returns_only_active_categories(): void
    {
        Category::create(['name' => 'Hoa tươi', 'is_active' => true]);
        Category::create(['name' => 'Danh mục ẩn', 'is_active' => false]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Hoa tươi');
    }

    public function test_product_filter_handles_leading_comma_sale_price_and_hides_inactive_on_show(): void
    {
        $cat = Category::create(['name' => 'Bó hoa', 'is_active' => true]);
        $activeDiscounted = Product::create([
            'category_id' => $cat->id,
            'name' => 'Bó hồng giảm giá',
            'image' => 'rose.jpg',
            'details' => 'Hoa hồng',
            'price' => 700000,
            'sale_price' => 450000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        $inactive = Product::create([
            'category_id' => $cat->id,
            'name' => 'Bó ẩn',
            'image' => 'hidden.jpg',
            'details' => 'Ẩn',
            'price' => 400000,
            'stock_quantity' => 5,
            'is_active' => false,
        ]);

        $this->getJson("/api/products?category_id=,{$cat->id}&price_ranges=under_500&sort=price_asc")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.id', $activeDiscounted->id);

        $this->getJson("/api/products/{$inactive->id}")
            ->assertNotFound();
    }

    public function test_cart_api_validates_quantity_and_works_with_bearer_token(): void
    {
        $user = User::factory()->create(['user_type' => 'customer']);
        $token = $user->createToken('test')->plainTextToken;
        $cat = Category::create(['name' => 'Giỏ hoa', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Giỏ cúc',
            'image' => 'basket.jpg',
            'details' => 'Đẹp',
            'price' => 300000,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/cart', [
                'product_id' => $product->id,
                'quantity' => -3,
            ])
            ->assertUnprocessable();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/cart', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2);

        $cartRow = Cart::where('user_id', $user->id)->firstOrFail();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/cart/{$cartRow->id}", ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 4);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/cart/{$cartRow->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 0);
    }

    public function test_checkout_computes_shipping_fee_from_zone_id_and_rejects_inactive_products(): void
    {
        Mail::fake();
        $user = User::factory()->create(['user_type' => 'customer']);
        Sanctum::actingAs($user);

        $cat = Category::create(['name' => 'Hộp hoa', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Hộp hoa đỏ',
            'image' => 'box.jpg',
            'details' => 'Đẹp',
            'price' => 500000,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        $inactive = Product::create([
            'category_id' => $cat->id,
            'name' => 'Hộp hoa ngưng bán',
            'image' => 'off.jpg',
            'details' => 'Ngưng bán',
            'price' => 500000,
            'stock_quantity' => 5,
            'is_active' => false,
        ]);

        // Gửi shipping_fee=0 giả mạo cho Quận 12 -> server vẫn phải tính 100.000đ
        $res = $this->postJson('/api/checkout/store', [
            'sender_name' => 'A',
            'sender_phone' => '0901234567',
            'recipient_name' => 'B',
            'recipient_phone' => '0907654321',
            'delivery_date' => '20/12/2026',
            'delivery_time' => '10:00',
            'address' => '123 Q12',
            'shipping_zone_id' => 'ship_q12',
            'shipping_fee' => 0,
            'items' => [['id' => $product->id, 'quantity' => 1]],
            'is_buy_now' => true,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(100000.0, (float) $res->json('shipping_fee'));
        $this->assertEquals(600000.0, (float) $res->json('total_price'));

        // Nội thành >= 1.000.000đ -> miễn phí ship
        $resFree = $this->postJson('/api/checkout/store', [
            'sender_name' => 'A',
            'sender_phone' => '0901234567',
            'recipient_name' => 'B',
            'recipient_phone' => '0907654321',
            'delivery_date' => '20/12/2026',
            'delivery_time' => '10:00',
            'address' => '123 Q1',
            'shipping_zone_id' => 'ship_q1_q3',
            'shipping_fee' => 30000,
            'items' => [['id' => $product->id, 'quantity' => 2]],
            'is_buy_now' => true,
        ])->assertOk();

        $this->assertEquals(0.0, (float) $resFree->json('shipping_fee'));
        $this->assertEquals(1000000.0, (float) $resFree->json('total_price'));

        // Khu vực không hợp lệ -> 422
        $this->postJson('/api/checkout/store', [
            'sender_name' => 'A',
            'sender_phone' => '0901234567',
            'recipient_name' => 'B',
            'recipient_phone' => '0907654321',
            'delivery_date' => '20/12/2026',
            'delivery_time' => '10:00',
            'address' => '123 Q1',
            'shipping_zone_id' => 'fake_zone',
            'items' => [['id' => $product->id, 'quantity' => 1]],
            'is_buy_now' => true,
        ])->assertUnprocessable();

        // Sản phẩm ngừng bán -> 422
        $this->postJson('/api/checkout/store', [
            'sender_name' => 'A',
            'sender_phone' => '0901234567',
            'recipient_name' => 'B',
            'recipient_phone' => '0907654321',
            'delivery_date' => '20/12/2026',
            'delivery_time' => '10:00',
            'address' => '123 Q1',
            'shipping_zone_id' => 'ship_q1_q3',
            'items' => [['id' => $inactive->id, 'quantity' => 1]],
            'is_buy_now' => true,
        ])->assertUnprocessable();
    }

    public function test_admin_order_status_change_preserves_payment_review_metadata_and_lists_null_user_orders(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);

        $order = Order::create([
            'order_code' => 'BAF-AUDIT1',
            'user_id' => null,
            'name' => 'Khách cũ',
            'phone' => '0900000000',
            'address' => 'HCM',
            'sender_phone' => '0900000001',
            'total_price' => 500000,
            'payment_status' => 'paid',
            'order_status' => 'processing',
            'payment_review_required' => false,
            'payment_review_reason' => 'Đã đối soát thanh toán muộn.',
            'payment_resolution' => 'fulfilled',
            'payment_reviewed_at' => now()->subMinute(),
            'payment_reviewed_by' => $admin->id,
        ]);

        $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonPath('data.data.0.order_code', 'BAF-AUDIT1');

        $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => 'shipping',
        ])->assertOk();

        $fresh = $order->fresh();
        $this->assertSame('shipping', $fresh->order_status);
        $this->assertSame('fulfilled', $fresh->payment_resolution);
        $this->assertSame('Đã đối soát thanh toán muộn.', $fresh->payment_review_reason);
        $this->assertSame($admin->id, $fresh->payment_reviewed_by);
    }

    public function test_admin_dashboard_revenue_combines_payments_and_unpaid_record_completed_orders_without_double_count(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);

        $paidViaPayment = Order::create([
            'order_code' => 'BAF-REV1',
            'name' => 'A',
            'phone' => '0900000001',
            'address' => 'HCM',
            'total_price' => 500000,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        Payment::create([
            'order_id' => $paidViaPayment->id,
            'transaction_code' => 'TX-REV1',
            'amount' => 500000,
            'payment_status' => 'success',
            'paid_at' => now(),
        ]);

        Order::create([
            'order_code' => 'BAF-REV2',
            'name' => 'B',
            'phone' => '0900000002',
            'address' => 'HCM',
            'total_price' => 2000000,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 2500000);
    }

    public function test_admin_set_main_image_rejects_unrelated_path(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        $cat = Category::create(['name' => 'Hoa', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Hoa hồng',
            'image' => 'rose.jpg',
            'details' => 'Đẹp',
            'price' => 100000,
            'stock_quantity' => 5,
        ]);

        $this->putJson("/api/admin/products/{$product->id}/set-main-image", [
            'main_image_path' => 'https://evil.example/hack.jpg',
        ])->assertUnprocessable();

        $this->putJson("/api/admin/products/{$product->id}/set-main-image", [
            'main_image_path' => 'rose.jpg',
        ])->assertOk();
    }

    public function test_admin_logout_clears_web_session(): void
    {
        $admin = User::factory()->create([
            'user_type' => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        $this->actingAs($admin)
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_password_update_revokes_other_tokens_but_keeps_current(): void
    {
        $user = User::factory()->create([
            'user_type' => 'customer',
            'password' => Hash::make('secret123'),
        ]);

        $oldToken = $user->createToken('old')->plainTextToken;
        $currentToken = $user->createToken('current')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$currentToken}")
            ->putJson('/api/profile/password', [
                'current_password' => 'secret123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertNotSame($oldToken, $currentToken);
    }
}
