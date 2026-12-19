<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyCartOrderStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_cart_order_rejects_insufficient_stock(): void
    {
        $user = User::factory()->create(['user_type' => 'customer']);
        $category = Category::create(['name' => 'Test category']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test bouquet',
            'image' => 'test.jpg',
            'details' => 'Test product',
            'price' => 100000,
            'stock_quantity' => 0,
        ]);
        Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post('/orders/store', [
                'recipient_name' => 'Test recipient',
                'recipient_phone' => '0900000000',
                'shipping_address' => 'Test address',
                'delivery_time' => now()->addDay()->toDateTimeString(),
                'card_message' => 'Test message',
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }
}
