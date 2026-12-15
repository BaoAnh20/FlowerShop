<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $query = User::query()
            ->whereIn('user_type', ['user', 'customer'])
            ->withCount('orders')
            ->latest('created_at');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->input('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ILIKE', "%{$keyword}%")
                    ->orWhere('email', 'ILIKE', "%{$keyword}%")
                    ->orWhere('phone', 'ILIKE', "%{$keyword}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $customers = $query->paginate(15)->through(function (User $user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'address' => $user->address ?? '',
                'created_at_formatted' => optional($user->created_at)->format('d/m/Y') ?? '—',
                'orders_count' => (int) ($user->orders_count ?? 0),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $customer = User::query()
            ->whereIn('user_type', ['user', 'customer'])
            ->withCount('orders')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone ?? '',
                'address' => $customer->address ?? '',
                'created_at_formatted' => optional($customer->created_at)->format('d/m/Y H:i') ?? '—',
                'orders_count' => (int) ($customer->orders_count ?? 0),
            ],
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $customer = User::query()
            ->whereIn('user_type', ['user', 'customer'])
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email,' . $customer->id],
            'phone' => ['nullable', 'string', 'max:15'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $customer->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin khách hàng thành công.',
            'data' => $customer->fresh(),
        ]);
    }

   
public function orders(Request $request, int $id): JsonResponse
{
    User::query()->whereIn('user_type', ['user', 'customer'])->findOrFail($id);

    $orders = Order::query()
        ->where('user_id', $id)
        ->latest('created_at')
        ->paginate(10);

    $items = collect($orders->items())->map(function ($order) {
        $senderName = trim((string) ($order->sender_name ?? '')) !== ''
            ? $order->sender_name
            : (trim((string) ($order->name ?? '')) !== '' ? $order->name : '—');

        return [
            'id' => $order->id,
            'code' => $order->order_code ?? ('#' . $order->id),
            'sender_name' => $senderName,
            'total_amount' => number_format((float) ($order->total_price ?? 0), 0, ',', '.') . 'đ',
            'status' => $order->order_status ?? 'pending',
            'payment_status' => $order->payment_status ?? 'unpaid',
            'created_at_formatted' => optional($order->created_at)->format('d/m/Y H:i') ?? '—',
        ];
    })->values();

    return response()->json([
        'success' => true,
        'data' => $items,
        'meta' => [
            'current_page' => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
            'total' => $orders->total(),
        ],
    ]);
}
}