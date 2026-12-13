<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'name',
        'image',
        'details',
        'price',
        'sale_price',
        'stock_quantity',
        'is_active',
        'is_featured',
        'style',
        'primary_flower',
        'occasion',
    ];

    protected $casts = [
        'price' => 'float',
        'sale_price' => 'float',
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function getHasDiscountAttribute(): bool
    {
        $regularPrice = (float) ($this->price ?? 0);
        $salePrice = (float) ($this->sale_price ?? 0);

        return $regularPrice > 0 && $salePrice > 0 && $salePrice < $regularPrice;
    }

    public function getEffectivePriceAttribute(): float
    {
        return $this->has_discount ? (float) $this->sale_price : (float) ($this->price ?? 0);
    }

    // Quan hệ với danh mục chính
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // Quan hệ với chi tiết đơn hàng
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }

    // Quan hệ với giỏ hàng
    public function cartItems()
    {
        return $this->hasMany(Cart::class, 'product_id');
    }

    // Quan hệ với hình ảnh chi tiết sản phẩm
    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }
}