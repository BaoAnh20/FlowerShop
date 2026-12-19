<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Order::with(['user', 'orderItems.product', 'payments']);

            // 1. Lọc theo trạng thái đơn hàng (?status=pending...)
            if ($request->filled('status') &&$request->input('status') !== 'all') {
                $query->where('order_status',$request->input('status'));
            }


            // 2. Lọc theo trạng thái thanh toán (?payment_status=paid|unpaid|failed)
            if ($request->filled('payment_status') &&$request->input('payment_status') !== 'all') {
                $query->where('payment_status',$request->input('payment_status'));
            }

            // 3. Tìm theo mã đơn (?order_code=... hoặc ?code=...)
$codeKeyword = trim((string) (
    $request->input('order_code')
    ?? $request->input('code')
    ?? ''
));

if ($codeKeyword !== '') {
    $normalizedCode = ltrim($codeKeyword, '#');
    $query->where('order_code', 'ILIKE', "%{$normalizedCode}%");
}

// 4. Tìm theo tên/SĐT người đặt hoặc người nhận (?search=...)
$searchKeyword = trim((string) $request->input('search', ''));
if ($searchKeyword !== '') {
    $normalizedSearch = preg_replace('/\s+/', '', trim($searchKeyword));
    $query->where(function ($q) use ($searchKeyword, $normalizedSearch) {
        $namePrefix = "{$searchKeyword}%";

        $q->where('sender_name', 'ILIKE', $namePrefix)
            ->orWhere('name', 'ILIKE', $namePrefix)
            ->orWhere('sender_phone', 'ILIKE', "%{$normalizedSearch}%")
            ->orWhere('phone', 'ILIKE', "%{$normalizedSearch}%")
            ->orWhereHas('user', function ($uq) use ($searchKeyword) {
                $uq->where('name', 'ILIKE', "{$searchKeyword}%")
                    ->orWhere('phone', 'ILIKE', "%{$searchKeyword}%");
            });
    });
}
            // 5. Lọc theo ngày cụ thể (?date=YYYY-MM-DD) hoặc khoảng thời gian (?period=...)
            if ($request->filled('date')) {$exactDate = Carbon::parse($request->input('date'));$query->whereBetween('created_at', [
                    $exactDate->copy()->startOfDay(),$exactDate->copy()->endOfDay(),
                ]);
            } elseif ($request->filled('period')) {$now = Carbon::now();

                switch ($request->input('period')) {
                    case 'today':
                        $query->whereBetween('created_at', [$now->copy()->startOfDay(),$now->copy()->endOfDay()]);
                        break;
                    case 'yesterday':
                        $yesterday = $now->copy()->subDay();$query->whereBetween('created_at', [$yesterday->copy()->startOfDay(),$yesterday->copy()->endOfDay()]);
                        break;
                    case '7days':
                        $query->whereBetween('created_at', [$now->copy()->subDays(6)->startOfDay(),$now->copy()->endOfDay()]);
                        break;
                    case '30days':
                        $query->whereBetween('created_at', [$now->copy()->subDays(29)->startOfDay(),$now->copy()->endOfDay()]);
                        break;
                    case 'this_month':
                        $query->whereBetween('created_at', [$now->copy()->startOfMonth(),$now->copy()->endOfMonth()]);
                        break;
                    case 'this_year':
                        $query->whereBetween('created_at', [$now->copy()->startOfYear(),$now->copy()->endOfYear()]);
                        break;
                }
            }

            $perPage = max(1, min(100, (int) $request->input('per_page', 10)));$orders = $query->latest()->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $orders, ], 200); } catch (\Exception$e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi tải danh sách đơn hàng: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xem chi tiết một đơn hàng cụ thể.
     */
    public function show($id)
    {
        $order = Order::with('orderItems.product', 'user', 'payments')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng!',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ], 200);
    }

    /**
     * Cập nhật trạng thái đơn hàng hoặc trạng thái thanh toán.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status'         => 'nullable|in:pending,processing,shipping,completed,cancelled',
            'order_status'   => 'nullable|in:pending,processing,shipping,completed,cancelled',
            'payment_status' => 'nullable|in:unpaid,paid,failed',
        ]);

        $requestedOrderStatus = $request->input('order_status') ?? $request->input('status');
        $requestedPaymentStatus = $request->input('payment_status');
        $reason = trim((string) $request->input('reason', ''));
        $transactionCode = trim((string) $request->input('transaction_code', ''));
        $adminId = optional($request->user())->id;

        if ($requestedOrderStatus === null && $requestedPaymentStatus === null) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng cung cấp trạng thái đơn hàng hoặc trạng thái thanh toán.',
            ], 422);
        }

        if ($requestedPaymentStatus !== null) {
            $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            if ($requestedPaymentStatus === 'paid') {
                $request->validate([
                    'transaction_code' => 'required|string|max:100',
                ]);
            }
        }

        try {
            return DB::transaction(function () use (
                $id,
                $requestedOrderStatus,
                $requestedPaymentStatus,
                $reason,
                $transactionCode,
                $adminId
            ) {
                $order = Order::with('orderItems')
                    ->lockForUpdate()
                    ->find($id);

                if (!$order) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không tìm thấy đơn hàng!',
                    ], 404);
                }

                $currentOrderStatus = $order->order_status;
                $currentPaymentStatus = $order->payment_status;
                $nextOrderStatus = $requestedOrderStatus ?? $currentOrderStatus;
                $nextPaymentStatus = $requestedPaymentStatus ?? $currentPaymentStatus;

                if (
                    $requestedOrderStatus !== null
                    && !$this->canTransitionOrderStatus($currentOrderStatus, $requestedOrderStatus)
                ) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không thể chuyển trạng thái đơn hàng theo luồng nghiệp vụ.',
                    ], 422);
                }

                if ($requestedPaymentStatus !== null) {
                    if ($requestedPaymentStatus === 'paid') {
                        if ($currentOrderStatus === 'cancelled') {
                            return $this->invalidStatusResponse();
                        }

                        if ($nextOrderStatus === 'pending') {
                            $nextOrderStatus = 'processing';
                        }
                    } elseif ($requestedPaymentStatus === 'failed') {
                        if ($currentPaymentStatus === 'paid') {
                            return $this->invalidStatusResponse();
                        }

                        if ($requestedOrderStatus === null) {
                            $nextOrderStatus = 'cancelled';
                        }

                        if (
                            !in_array($currentOrderStatus, ['pending', 'processing'], true)
                            || $nextOrderStatus !== 'cancelled'
                        ) {
                            return $this->invalidStatusResponse();
                        }
                    } elseif ($requestedPaymentStatus === 'unpaid' && $nextOrderStatus !== 'pending') {
                        return $this->invalidStatusResponse();
                    }
                }

                if (
                    $requestedOrderStatus === 'cancelled'
                    && $currentPaymentStatus === 'unpaid'
                    && $requestedPaymentStatus === null
                ) {
                    $nextPaymentStatus = 'failed';
                }

                if (
                    $requestedPaymentStatus === null
                    && in_array($nextOrderStatus, ['processing', 'shipping', 'completed'], true)
                    && $currentPaymentStatus !== 'paid'
                ) {
                    return $this->invalidStatusResponse();
                }

                if (
                    $requestedPaymentStatus === null
                    && $nextOrderStatus === 'cancelled'
                    && $currentPaymentStatus === 'paid'
                ) {
                    return $this->invalidStatusResponse();
                }

                if (
                    $nextOrderStatus === 'cancelled'
                    && $nextPaymentStatus !== 'failed'
                ) {
                    return $this->invalidStatusResponse();
                }

                if (
                    in_array($nextOrderStatus, ['processing', 'shipping', 'completed'], true)
                    && $nextPaymentStatus !== 'paid'
                ) {
                    return $this->invalidStatusResponse();
                }

                if ($nextOrderStatus === 'pending' && $nextPaymentStatus !== 'unpaid') {
                    return $this->invalidStatusResponse();
                }

                if ($requestedPaymentStatus === 'paid') {
                    $existingPayment = Payment::where('transaction_code', $transactionCode)->first();

                    if ($existingPayment && (int) $existingPayment->order_id !== (int) $order->id) {
                        return $this->invalidStatusResponse();
                    }

                    if ($existingPayment) {
                        $existingPayment->update([
                            'amount' => $order->total_price,
                            'payment_status' => 'success',
                            'paid_at' => now(),
                        ]);
                    } else {
                        Payment::create([
                            'order_id' => $order->id,
                            'transaction_code' => $transactionCode,
                            'amount' => $order->total_price,
                            'payment_status' => 'success',
                            'paid_at' => now(),
                        ]);
                    }
                }

                $shouldRestoreStock = $currentOrderStatus !== 'cancelled'
                    && $nextOrderStatus === 'cancelled';

                if ($shouldRestoreStock) {
                    foreach ($order->orderItems as $item) {
                        if ($item->product_id !== null) {
                            Product::whereKey($item->product_id)
                                ->increment('stock_quantity', (int) $item->quantity);
                        }
                    }
                }

                $order->order_status = $nextOrderStatus;
                $order->payment_status = $nextPaymentStatus;
                if ($requestedPaymentStatus !== null) {
                    $order->payment_review_required = false;
                    $order->payment_review_reason = $reason;
                    $order->payment_resolution = $requestedPaymentStatus === 'paid'
                        ? 'manual_paid'
                        : 'manual_status';
                    $order->payment_reviewed_at = now();
                    $order->payment_reviewed_by = $adminId;
                }
                $order->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Cập nhật trạng thái đơn hàng thành công!',
                    'data' => $order,
                ], 200);
            });
        } catch (\Throwable $e) {
            Log::error('Không thể cập nhật trạng thái đơn hàng.', [
                'order_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Không thể cập nhật trạng thái đơn hàng.',
            ], 500);
        }
    }

    public function resolvePaymentReview(Request $request, $id)
    {
        $validated = $request->validate([
            'resolution' => 'required|in:refund,fulfill',
            'reason' => 'required|string|max:500',
        ]);
        $adminId = optional($request->user())->id;

        try {
            return DB::transaction(function () use ($id, $validated, $adminId) {
                $order = Order::with('orderItems')
                    ->lockForUpdate()
                    ->find($id);

                if (!$order) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Không tìm thấy đơn hàng!',
                    ], 404);
                }

                if (
                    !$order->payment_review_required
                    || $order->payment_status !== 'paid'
                    || $order->order_status !== 'cancelled'
                ) {
                    return $this->invalidStatusResponse();
                }

                if ($validated['resolution'] === 'refund') {
                    $order->payment_status = 'refunded';
                    $order->order_status = 'cancelled';
                    $order->payment_resolution = 'refunded';

                    Payment::where('order_id', $order->id)
                        ->where('payment_status', 'success')
                        ->update(['payment_status' => 'refunded']);
                } else {
                    foreach ($order->orderItems as $item) {
                        if ($item->product_id === null) {
                            return $this->invalidStatusResponse();
                        }

                        $product = Product::whereKey($item->product_id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            !$product
                            || (int) $product->stock_quantity < (int) $item->quantity
                        ) {
                            return $this->invalidStatusResponse();
                        }
                    }

                    foreach ($order->orderItems as $item) {
                        Product::whereKey($item->product_id)
                            ->decrement('stock_quantity', (int) $item->quantity);
                    }

                    $order->payment_status = 'paid';
                    $order->order_status = 'processing';
                    $order->payment_resolution = 'fulfilled';
                }

                $order->payment_review_required = false;
                $order->payment_review_reason = $validated['reason'];
                $order->payment_reviewed_at = now();
                $order->payment_reviewed_by = $adminId;
                $order->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Đã xử lý đối soát thanh toán.',
                    'data' => $order,
                ], 200);
            });
        } catch (\Throwable $e) {
            Log::error('Không thể xử lý đối soát thanh toán.', [
                'order_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Không thể xử lý đối soát thanh toán.',
            ], 500);
        }
    }

    private function canTransitionOrderStatus(string $current, string $next): bool
    {
        $allowed = [
            'pending' => ['pending', 'processing', 'cancelled'],
            'processing' => ['processing', 'shipping', 'cancelled'],
            'shipping' => ['shipping', 'completed'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
        ];

        return in_array($next, $allowed[$current] ?? [], true);
    }

    private function invalidStatusResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Trạng thái đơn hàng hoặc thanh toán không phù hợp với luồng nghiệp vụ.',
        ], 422);
    }
}