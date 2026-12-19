<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';

    // Bổ sung đầy đủ các cột để cho phép gán dữ liệu qua Controller
    protected $fillable = [
        'order_code',
        'user_id',
        'name',
        'phone',
        'address',
        'note',
        'delivery_time',
        'delivery_type',
        'payment_status',
        'total_price',
        'order_status',
        'sender_name',
        'sender_phone',
        'recipient_name',
        'recipient_phone',
        'email',
        'shipping_fee',
        'card_message',
        'payment_review_required',
        'payment_review_reason',
        'payment_resolution',
        'payment_reviewed_at',
        'payment_reviewed_by',
    ];

    protected $casts = [
        'payment_review_required' => 'boolean',
        'payment_reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id');
    }
}