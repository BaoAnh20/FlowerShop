<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
    $normalizedSearch = ltrim($searchKeyword, '#');
    $query->where(function ($q) use ($searchKeyword, $normalizedSearch) {
        $q->where('order_code', 'ILIKE', "%{$normalizedSearch}%")
            ->orWhere('name', 'ILIKE', "%{$searchKeyword}%")
            ->orWhere('phone', 'ILIKE', "%{$searchKeyword}%")
            ->orWhere('sender_name', 'ILIKE', "%{$searchKeyword}%")
            ->orWhere('sender_phone', 'ILIKE', "%{$searchKeyword}%")
            ->orWhere('recipient_name', 'ILIKE', "%{$searchKeyword}%")
            ->orWhere('recipient_phone', 'ILIKE', "%{$searchKeyword}%")
            ->orWhereHas('user', function ($uq) use ($searchKeyword) {
                $uq->where('name', 'ILIKE', "%{$searchKeyword}%")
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
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng!',
            ], 404);
        }

        $request->validate([
            'status'         => 'nullable|in:pending,processing,shipping,completed,cancelled',
            'order_status'   => 'nullable|in:pending,processing,shipping,completed,cancelled',
            'payment_status' => 'nullable|in:unpaid,paid,failed',
        ]);

        $newOrderStatus = $request->input('order_status') ?? $request->input('status');

        if ($newOrderStatus) {
            $order->order_status = $newOrderStatus;
        }

        if ($request->has('payment_status')) {
            $order->payment_status = $request->payment_status;
        }

        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái đơn hàng thành công!',
            'data' => $order,
        ], 200);
    }


    
}