<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            // 1. Tổng doanh thu = giao dịch payment thành công + đơn hợp lệ chưa có bản ghi payment thành công (tránh đếm trùng hoặc bỏ sót)
            $hasPaymentsTable = Schema::hasTable('payments');
            $paymentRevenue = $hasPaymentsTable
                ? (float) Payment::query()
                    ->where('payment_status', 'success')
                    ->sum('amount')
                : 0.0;

            $ordersWithoutSuccessPaymentQuery = Order::query()
                ->where('order_status', '!=', 'cancelled')
                ->where(function ($q) {
                    $q->where('payment_status', 'paid')
                        ->orWhere('order_status', 'completed');
                });

            if ($hasPaymentsTable) {
                $ordersWithoutSuccessPaymentQuery->whereDoesntHave('payments', function ($q) {
                    $q->where('payment_status', 'success');
                });
            }

            $validOrderRevenue = (float) $ordersWithoutSuccessPaymentQuery->sum('total_price');
            $totalRevenue = $paymentRevenue + $validOrderRevenue;

            // 2. Tổng đơn hàng + trạng thái chờ xác nhận, đang giao, đã giao
            $totalOrders = (int) Order::query()->count();
            $pendingOrders = (int) Order::query()->where('order_status', 'pending')->count();
            $shippingOrders = (int) Order::query()->where('order_status', 'shipping')->count();
            $completedOrders = (int) Order::query()->where('order_status', 'completed')->count();

            // 3. Sản phẩm đang bán & danh mục hoạt động
            $activeProducts = (int) Product::query()->where('is_active', true)->count();
            $activeCategories = Schema::hasTable('categories')
                ? (int) Category::query()->where('is_active', true)->count()
                : 0;

            // 4. Tổng số tài khoản khách hàng
            $customerQuery = User::query();
            if (Schema::hasColumn('users', 'user_type')) {
                $customerQuery->whereIn('user_type', ['user', 'customer']);
            }
            $totalCustomers = (int) $customerQuery->count();

            // 5. 5 đơn hàng mới nhất theo ngày đặt giảm dần
            $recentOrders = Order::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(function ($order) {
                    $customerName = trim((string) ($order->sender_name ?? '')) !== ''
                        ? $order->sender_name
                        : (trim((string) ($order->name ?? '')) !== ''
                            ? $order->name
                            : (optional($order->user)->name ?? '—'));

                    return [
                        'id' => $order->id,
                        'order_code' => $order->order_code ?? ('#' . $order->id),
                        'customer_name' => $customerName,
                        'created_at_formatted' => optional($order->created_at)->format('d/m/Y H:i') ?? '—',
                        'total_price' => (int) round((float) ($order->total_price ?? 0), 0),
                        'total_price_formatted' => number_format((float) ($order->total_price ?? 0), 0, ',', '.') . ' ₫',
                        'order_status' => $order->order_status ?? 'pending',
                        'payment_status' => $order->payment_status ?? 'unpaid',
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_revenue' => (int) round($totalRevenue, 0),
                    'total_revenue_formatted' => number_format($totalRevenue, 0, ',', '.') . ' ₫',
                    'total_orders' => $totalOrders,
                    'pending_orders' => $pendingOrders,
                    'shipping_orders' => $shippingOrders,
                    'completed_orders' => $completedOrders,
                    'active_products' => $activeProducts,
                    'active_categories' => $activeCategories,
                    'total_customers' => $totalCustomers,
                    'recent_orders' => $recentOrders,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi tải dữ liệu dashboard: ' . $e->getMessage(),
            ], 500);
        }
    }
}