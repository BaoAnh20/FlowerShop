<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private function getCartQuery(?Request $request = null)
    {
        $req = $request ?? request();
        $authenticatedUser = Auth::user() ?? $req->user('sanctum');
        $hasSession = $req->hasSession();

        if ($authenticatedUser) {
            $userId = $authenticatedUser->id;
            $sessionId = $hasSession ? $req->session()->get('cart_session_id') : null;

            if ($sessionId) {
                $guestCarts = Cart::where('session_id', $sessionId)->get();
                foreach ($guestCarts as $guestCart) {
                    $userCart = Cart::where('user_id', $userId)
                                    ->where('product_id', $guestCart->product_id)
                                    ->first();

                    if ($userCart) {
                        $userCart->update(['quantity' => $userCart->quantity + $guestCart->quantity]);
                        $guestCart->delete();
                    } else {
                        $guestCart->update([
                            'user_id' => $userId,
                            'session_id' => null
                        ]);
                    }
                }
                $req->session()->forget('cart_session_id');
            }

            return Cart::where('user_id', $userId);
        }

        $sessionId = $hasSession ? $req->session()->get('cart_session_id') : null;

        if (!$sessionId) {
            $sessionId = Str::uuid()->toString();
            if ($hasSession) {
                $req->session()->put('cart_session_id', $sessionId);
            }
        }

        return Cart::where('session_id', $sessionId);
    }

    public function index(Request $request)
    {
        $productId = $request->query('product_id');

        $timeSlots = config('baflorist.delivery_time_slots');
        if (!is_array($timeSlots) || empty($timeSlots)) {
            $timeSlots = [];
            for ($minutes = 9 * 60; $minutes <= 20 * 60; $minutes += 30) {
                $timeSlots[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            }
        }

        $shippingZones = config('baflorist.shipping_zones', []);

        return view('checkout.index', compact('productId', 'timeSlots', 'shippingZones'));
    }

    public function getSummary(Request $request)
    {
        $authenticatedUser = Auth::user() ?? $request->user('sanctum');
        if (!$authenticatedUser) {
            return response()->json([
                'success' => false,
                'message' => 'Cần đăng nhập trước khi đặt hàng.',
                'login_required' => true,
            ], 401);
        }

        $productId = $request->query('product_id');
        $items = [];
        $subtotal = 0;

        if ($productId) {
            $product = Product::find($productId);
            if ($product) {
                $price = $product->effective_price;
                $items[] = [
                    'id'       => $product->id,
                    'name'     => $product->name,
                    'price'    => (float) $price,
                    'original_price' => $product->has_discount ? (float) $product->price : null,
                    'quantity' => 1,
                    'image'    => $product->image,
                ];
                $subtotal = (float) $price;
            }
        } else {
            $rawCartItems = $this->getCartQuery($request)->with('product')->get();

            $groupedItems = [];
            foreach ($rawCartItems as $cartItem) {
                $product = $cartItem->product;
                if ($product && $product->is_active) {
                    $pId = $product->id;
                    $price = $product->effective_price;

                    if (isset($groupedItems[$pId])) {
                        $groupedItems[$pId]['quantity'] += (int) $cartItem->quantity;
                    } else {
                        $groupedItems[$pId] = [
                            'id'       => $pId,
                            'cart_id'  => $cartItem->id,
                            'name'     => $product->name,
                            'price'    => (float) $price,
                            'original_price' => $product->has_discount ? (float) $product->price : null,
                            'quantity' => (int) $cartItem->quantity,
                            'image'    => $product->image,
                        ];
                    }
                }
            }

            foreach ($groupedItems as $item) {
                $items[] = $item;
                $subtotal += (float) $item['price'] * (int) $item['quantity'];
            }
        }

        return response()->json([
            'success'  => true,
            'items'    => $items,
            'subtotal' => $subtotal
        ], 200);
    }

    private function resolveServerShippingFee(?string $zoneId, float $itemsSubtotal): ?float
    {
        $cleanZoneId = trim((string) ($zoneId ?? ''));
        if ($cleanZoneId === '') {
            return null;
        }

        if ($cleanZoneId === 'ship_pickup') {
            return 0.0;
        }

        $zones = config('baflorist.shipping_zones', []);
        if (!is_array($zones) || empty($zones)) {
            return null;
        }

        foreach ($zones as $zone) {
            if (($zone['id'] ?? '') === $cleanZoneId) {
                $baseFee = (float) ($zone['fee'] ?? 0);
                $isInnerCity = !empty($zone['inner_city']);
                if ($isInnerCity && $itemsSubtotal >= 1000000) {
                    return 0.0;
                }
                return max(0.0, $baseFee);
            }
        }

        return null;
    }

   public function store(Request $request)
    {
        $authenticatedUser = Auth::user() ?? $request->user('sanctum');
        if (!$authenticatedUser) {
            return response()->json([
                'success' => false,
                'message' => 'Cần đăng nhập trước khi đặt hàng.',
                'login_required' => true,
            ], 401);
        }

        DB::beginTransaction();
        try {
            $validated = $request->validate([
                'sender_name'      => 'required|string|max:100',
                'sender_phone'     => 'required|string|max:15',
                'recipient_name'   => 'required|string|max:100',
                'recipient_phone'  => 'required|string|max:15',
                'email'            => 'nullable|email|max:100',
                'delivery_date'    => 'required|string',
                'delivery_time'    => 'required|string',
                'address'          => 'required|string|max:500',
                'shipping_zone_id' => 'required|string|max:50',
                'shipping_fee'     => 'nullable|numeric|min:0',
                'card_message'     => 'nullable|string',
                'note'             => 'nullable|string|max:500',
                'items'            => 'required|array|min:1',
                'items.*.id'       => 'required|integer|min:1',
                'items.*.quantity' => 'required|integer|min:1|max:99',
                'is_buy_now'       => 'nullable|boolean'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi hệ thống khi đọc dữ liệu đặt hàng: ' . $e->getMessage()
            ], 500);
        }

        try {
            $currentUser = $authenticatedUser;
            $userId = (int) $authenticatedUser->id;

            $targetEmail = !empty($validated['email'])
                ? $validated['email']
                : ($currentUser?->email ?? null);

            $resolvedItems = [];
            $itemsSubtotal = 0;

            foreach ($validated['items'] as $item) {
                $product = Product::lockForUpdate()->find($item['id']);
                $quantity = max(1, (int) $item['quantity']);

                if (!$product || !$product->is_active) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
                    ], 422);
                }

                if ((int) $product->stock_quantity < $quantity) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Sản phẩm "' . $product->name . '" không đủ số lượng tồn kho.',
                    ], 422);
                }

                $price = $product->effective_price;
                $subtotal = $price * $quantity;
                $itemsSubtotal += $subtotal;

                $resolvedItems[] = [
                    'product'      => $product,
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'image'        => $product->image,
                    'price'        => $price,
                    'quantity'     => $quantity,
                    'subtotal'     => $subtotal,
                ];
            }

            $shippingFee = $this->resolveServerShippingFee($validated['shipping_zone_id'], $itemsSubtotal);
            if ($shippingFee === null) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Khu vực giao hàng không hợp lệ.',
                ], 422);
            }
            $totalPrice = $itemsSubtotal + $shippingFee;

            $deliveryInfo = $validated['delivery_date'] . ' (' . $validated['delivery_time'] . ')';
            $combinedNote = trim(($validated['note'] ?? '') . ' | Lịch giao: ' . $deliveryInfo);

            $order = Order::create([
                'user_id'         => $userId,
'order_code'      => $this->generateOrderCode(),
                'name'            => $validated['recipient_name'],
                'phone'           => $validated['recipient_phone'],
                'address'         => $validated['address'],
                'note'            => $combinedNote,

                'sender_name'     => $validated['sender_name'],
                'sender_phone'    => $validated['sender_phone'],
                'recipient_name'  => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],
                'email'           => $targetEmail,
                'card_message'    => $validated['card_message'] ?? null,

                'delivery_type'   => 'scheduled',
                'delivery_time'   => null,
                'shipping_fee'    => $shippingFee,
                'total_price'     => $totalPrice,
                'order_status'    => 'pending',
                'payment_status'  => 'unpaid',
            ]);

            foreach ($resolvedItems as $row) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $row['product_id'],
                    'product_name' => $row['product_name'],
                    'image'        => $row['image'],
                    'price'        => $row['price'],
                    'quantity'     => $row['quantity'],
                    'subtotal'     => $row['subtotal'],
                ]);

                $row['product']->decrement('stock_quantity', $row['quantity']);
            }

            if (empty($validated['is_buy_now'])) {
                $this->getCartQuery($request)->delete();
            }

            DB::commit();

            $emailSent = false;
            if (!empty($targetEmail)) {
                try {
                    $order->load('orderItems');
                    Mail::send('emails.order_confirmation', ['order' => $order], function ($message) use ($targetEmail, $order) {
                        $message->to($targetEmail)
                                ->subject('Xác nhận đơn hàng ' . $order->order_code . ' - BAFlorist');
                    });
                    $emailSent = true;
                } catch (\Exception $mailEx) {
                    \Log::warning('Không gửi được email xác nhận đơn ' . $order->order_code . ': ' . $mailEx->getMessage());
                }
            }

            $message = $emailSent
                ? 'Đặt hàng thành công! Chi tiết đơn hàng đã được gửi tới email của bạn.'
                : 'Đặt hàng thành công! Cửa hàng sẽ liên hệ xác nhận qua số điện thoại bạn đã cung cấp.';

            return response()->json([
                'success'    => true,
                'message'    => $message,
                'email_sent' => $emailSent,
                'order_id'   => $order->id,
                'order_code' => $order->order_code,
                'total_price' => (float) $order->total_price,
                'shipping_fee' => (float) $order->shipping_fee
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi hệ thống khi tạo đơn hàng: ' . $e->getMessage()
            ], 500);
        }
    
    }

    private function generateOrderCode(): string
    {
        $prefix = strtoupper((string) config('baflorist.sepay.prefix', 'BAF'));
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            $maxIndex = strlen($alphabet) - 1;
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = $prefix . '-' . $suffix;
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}