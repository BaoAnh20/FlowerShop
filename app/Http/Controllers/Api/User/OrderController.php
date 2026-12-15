<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * 1. Điều hướng giao diện /orders (đã cấu hình trong web.php)
     */
    public function handleOrdersRoute(Request $request)
    {
        return view('orders.index', ['orders' => []]);
    }

    public function indexSession(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('user_id', $user->id)
            ->with('orderItems.product')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    public function showSession(Request $request, $id)
    {
        $order = Order::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with('orderItems.product', 'payments')
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem!',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * 2. Lấy danh sách đơn hàng của User đã đăng nhập (Dùng token Sanctum)
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user(); // Lấy user hiện tại từ Token
            
            $orders = Order::where('user_id', $user->id)
                ->with('orderItems.product')
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $orders
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tải danh sách đơn hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 3. Xem chi tiết một đơn hàng theo ID (Dành cho User đã đăng nhập)
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();
            
            $order = Order::where('id', $id)
                ->where('user_id', $user->id)
                ->with('orderItems.product', 'payments')
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem!'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $order
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi hệ thống: ' . $e->getMessage()
            ], 500);
        }
    }

/**
     * Hiển thị trang chi tiết một đơn hàng trên Web (`/orders/{id}`)
     */
    public function showWebOrder(Request $request, $id)
    {
        $user = Auth::user();

        // Nếu chưa đăng nhập session web, thử check xem có gửi kèm token qua request hoặc localStorage không, 
        // nếu không có thì chuyển hướng về login
        if (!$user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để xem chi tiết đơn hàng!');
        }

        // Truy vấn đơn hàng thuộc về user hiện tại, load kèm items, product và payments
        $order = Order::where('id', $id)
            ->where('user_id', $user->id)
            ->with(['orderItems.product', 'payments'])
            ->first();

        if (!$order) {
            abort(404, 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem!');
        }

        return view('orders.show', compact('order'));
    }
}