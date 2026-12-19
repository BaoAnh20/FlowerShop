<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatisticController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $currentYear = (int) now()->year;
            $year = (int) ($request->input('year') ?: $currentYear);
            $monthInput = $request->input('month');
            $selectedMonth = ($monthInput !== null && $monthInput !== '' && $monthInput !== 'all')
                ? max(1, min(12, (int) $monthInput))
                : null;

            // Danh sách các năm có dữ liệu thực tế (orders + payments + năm hiện tại)
            $yearsFromOrders = Schema::hasTable('orders')
                ? Order::query()
                    ->whereNotNull('created_at')
                    ->selectRaw('DISTINCT EXTRACT(YEAR FROM created_at)::int AS yr')
                    ->pluck('yr')
                    ->all()
                : [];

            $yearsFromPayments = [];
            if (Schema::hasTable('payments')) {
                $paidExpr = Schema::hasColumn('payments', 'paid_at')
                    ? 'COALESCE(paid_at, created_at)'
                    : 'created_at';

                $yearsFromPayments = Payment::query()
                    ->whereRaw("{$paidExpr} IS NOT NULL")
                    ->selectRaw("DISTINCT EXTRACT(YEAR FROM {$paidExpr})::int AS yr")
                    ->pluck('yr')
                    ->all();
            }

            $availableYears = collect(array_merge($yearsFromOrders, $yearsFromPayments, [$currentYear, $year]))
                ->filter(fn ($y) => !empty($y))
                ->map(fn ($y) => (int) $y)
                ->unique()
                ->sortDesc()
                ->values()
                ->all();

            // 1. Doanh thu theo 12 tháng của năm (ưu tiên payments.payment_status = 'success', bù từ orders)
            $paymentByMonth = array_fill(1, 12, 0.0);
            if (Schema::hasTable('payments')) {
                $paidExpr = Schema::hasColumn('payments', 'paid_at')
                    ? 'COALESCE(paid_at, created_at)'
                    : 'created_at';

                $paymentRows = Payment::query()
                    ->selectRaw("EXTRACT(MONTH FROM {$paidExpr})::int AS month, COALESCE(SUM(amount), 0) AS revenue")
                    ->where('payment_status', 'success')
                    ->whereRaw("EXTRACT(YEAR FROM {$paidExpr})::int = ?", [$year])
                    ->groupByRaw("EXTRACT(MONTH FROM {$paidExpr})")
                    ->get();

                foreach ($paymentRows as $row) {
                    $m = (int) $row->month;
                    if ($m >= 1 && $m <= 12) {
                        $paymentByMonth[$m] = (float) $row->revenue;
                    }
                }
            }

            $orderByMonth = array_fill(1, 12, 0.0);
            if (Schema::hasTable('orders')) {
                $orderRevenueQuery = Order::query()
                    ->selectRaw("EXTRACT(MONTH FROM created_at)::int AS month, COALESCE(SUM(total_price), 0) AS revenue")
                    ->whereRaw("EXTRACT(YEAR FROM created_at)::int = ?", [$year])
                    ->where('order_status', '!=', 'cancelled')
                    ->where(function ($q) {
                        $q->where('payment_status', 'paid')
                            ->orWhere('order_status', 'completed');
                    });

                if (Schema::hasTable('payments')) {
                    $orderRevenueQuery->whereDoesntHave('payments', function ($q) {
                        $q->where('payment_status', 'success');
                    });
                }

                $orderRows = $orderRevenueQuery
                    ->groupByRaw("EXTRACT(MONTH FROM created_at)")
                    ->get();

                foreach ($orderRows as $row) {
                    $m = (int) $row->month;
                    if ($m >= 1 && $m <= 12) {
                        $orderByMonth[$m] = (float) $row->revenue;
                    }
                }
            }

            $monthLabels = [];
            $monthRevenues = [];
            for ($m = 1; $m <= 12; $m++) {
                $val = $paymentByMonth[$m] + $orderByMonth[$m];
                $monthLabels[] = 'Tháng ' . $m;
                $monthRevenues[] = round($val, 0);
            }

            $filteredRevenue = $selectedMonth
                ? (int) ($monthRevenues[$selectedMonth - 1] ?? 0)
                : (int) round(array_sum($monthRevenues), 0);

            // 2. Thống kê số lượng đơn theo trạng thái (lọc theo năm / tháng nếu có)
            $statusOrder = ['pending', 'processing', 'shipping', 'completed', 'cancelled'];
            $statusLabelsMap = [
                'pending'    => 'Chờ xác nhận',
                'processing' => 'Đang chuẩn bị',
                'shipping'   => 'Đang giao',
                'completed'  => 'Đã giao',
                'cancelled'  => 'Đã hủy',
            ];

            $orderCountQuery = Order::query()
                ->whereRaw("EXTRACT(YEAR FROM created_at)::int = ?", [$year]);

            if ($selectedMonth) {
                $orderCountQuery->whereRaw("EXTRACT(MONTH FROM created_at)::int = ?", [$selectedMonth]);
            }

            $rawCounts = $orderCountQuery
                ->select('order_status', DB::raw('COUNT(*) AS total'))
                ->groupBy('order_status')
                ->pluck('total', 'order_status');

            $orderStatuses = [];
            foreach ($statusOrder as $key) {
                $orderStatuses[] = [
                    'status' => $key,
                    'label'  => $statusLabelsMap[$key],
                    'count'  => (int) ($rawCounts[$key] ?? 0),
                ];
            }

            // 3. Top 5 sản phẩm bán chạy nhất (theo số lượng bán trong order_items, loại trừ đơn hủy)
            $topProducts = [];
            if (Schema::hasTable('order_items') && Schema::hasTable('orders')) {
                $itemsQuery = DB::table('order_items as oi')
                    ->join('orders as o', 'o.id', '=', 'oi.order_id')
                    ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
                    ->where('o.order_status', '!=', 'cancelled')
                    ->whereRaw("EXTRACT(YEAR FROM o.created_at)::int = ?", [$year]);

                if ($selectedMonth) {
                    $itemsQuery->whereRaw("EXTRACT(MONTH FROM o.created_at)::int = ?", [$selectedMonth]);
                }

                $rowsTop = $itemsQuery
                    ->select(
                        'oi.product_id',
                        DB::raw("COALESCE(p.name, oi.product_name, 'Sản phẩm') AS product_name"),
                        DB::raw("COALESCE(p.image, oi.image) AS image"),
                        DB::raw('COALESCE(SUM(oi.quantity), 0)::int AS total_sold'),
                        DB::raw('COALESCE(SUM(oi.subtotal), 0) AS total_sales')
                    )
                    ->groupBy('oi.product_id', 'p.name', 'oi.product_name', 'p.image', 'oi.image')
                    ->orderByDesc('total_sold')
                    ->limit(5)
                    ->get();

                foreach ($rowsTop as $item) {
                    $topProducts[] = [
                        'product_id' => $item->product_id,
                        'name'       => (string) $item->product_name,
                        'image'      => $item->image ? (string) $item->image : null,
                        'sold_qty'   => (int) $item->total_sold,
                        'revenue'    => (int) round((float) $item->total_sales, 0),
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'year'            => $year,
                    'month'           => $selectedMonth,
                    'available_years' => $availableYears,
                    'revenue_by_month' => [
                        'labels'             => $monthLabels,
                        'values'             => $monthRevenues,
                        'total_year_revenue' => (int) round(array_sum($monthRevenues), 0),
                        'filtered_revenue'   => $filteredRevenue,
                    ],
                    'order_statuses'  => $orderStatuses,
                    'total_orders'    => array_sum(array_column($orderStatuses, 'count')),
                    'top_products'    => $topProducts,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi tải dữ liệu thống kê: ' . $e->getMessage(),
            ], 500);
        }
    }
}