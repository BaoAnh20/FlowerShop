<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDeletionPreservesOrderSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_product_nulls_reference_but_preserves_order_item_snapshot(): void
    {
        $category = Category::create(['name' => 'Test category']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test bouquet',
            'image' => 'test.jpg',
            'details' => 'Test product',
            'price' => 100000,
            'stock_quantity' => 5,
        ]);
        $order = Order::create([
            'order_code' => 'BAF-SNAPSHOT',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'image' => $product->image,
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $product->delete();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_code' => 'BAF-SNAPSHOT',
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'product_name' => 'Test bouquet',
            'image' => 'test.jpg',
            'price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);
    }
}
