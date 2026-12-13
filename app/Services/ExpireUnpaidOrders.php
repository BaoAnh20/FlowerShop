<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidOrders
{
    public function expireIfDue(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = Order::with('orderItems')
                ->lockForUpdate()
                ->find($orderId);

            if (
                !$order
                || $order->payment_status !== 'unpaid'
                || $order->order_status !== 'pending'
            ) {
                return false;
            }

            $timeoutSeconds = max(1, (int) config('baflorist.payment.timeout_seconds', 90));
            if (!$order->created_at || $order->created_at->gt(now()->subSeconds($timeoutSeconds))) {
                return false;
            }

            foreach ($order->orderItems as $item) {
                Product::whereKey($item->product_id)
                    ->increment('stock_quantity', (int) $item->quantity);
            }

            $order->update([
                'payment_status' => 'failed',
                'order_status' => 'cancelled',
            ]);

            Payment::where('order_id', $order->id)
                ->where('payment_status', 'pending')
                ->update([
                    'payment_status' => 'failed',
                    'paid_at' => null,
                ]);

            return true;
        });
    }

    public function expireDueOrders(): int
    {
        $timeoutSeconds = max(1, (int) config('baflorist.payment.timeout_seconds', 90));
        $cutoff = now()->subSeconds($timeoutSeconds);
        $expiredCount = 0;

        Order::query()
            ->where('payment_status', 'unpaid')
            ->where('order_status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->select('id')
            ->chunkById(100, function ($orders) use (&$expiredCount): void {
                foreach ($orders as $order) {
                    if ($this->expireIfDue((int) $order->id)) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }
}
