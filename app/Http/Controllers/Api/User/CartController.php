<?php namespace App\Http\Controllers\Api\User; 

use App\Http\Controllers\Controller; 
use App\Models\Cart; 
use App\Models\Product; 
use App\Models\Order; 
use App\Models\OrderItem; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Str; 

class CartController extends Controller 
{ 
    private function resolveAuthenticatedUser(?Request $request = null)
    {
        $req = $request ?? request();
        return Auth::user() ?? $req->user('sanctum');
    }

    private function wantsJsonResponse(Request $request): bool
    {
        return $request->wantsJson() || $request->expectsJson() || $request->ajax() || $request->is('api/*');
    }

    /** 
     * Lấy định danh giỏ hàng hiện tại và TỰ ĐỘNG GỘP giỏ hàng Guest sang User khi đăng nhập.
     */ 
    private function getCartQuery(?Request $request = null) 
    { 
        $req = $request ?? request();
        $authenticatedUser = $this->resolveAuthenticatedUser($req);
        $hasSession = $req->hasSession();

        if ($authenticatedUser) {
            $userId = $authenticatedUser->id;
            $sessionId = $hasSession ? $req->session()->get('cart_session_id') : null;

            // NẾU KHÁCH CÓ THÊM SẢN PHẨM KHI CHƯA ĐĂNG NHẬP, SAU ĐÓ ĐĂNG NHẬP:
            // Tự động gộp các item từ session_id sang user_id của tài khoản mới đăng nhập
            if ($sessionId) {
                $guestCarts = Cart::where('session_id', $sessionId)->get();
                foreach ($guestCarts as $guestCart) {
                    $userCart = Cart::where('user_id', $userId)
                                    ->where('product_id', $guestCart->product_id)
                                    ->first();

                    if ($userCart) {
                        // Nếu sản phẩm đã có trong giỏ của user -> cộng dồn số lượng
                        $userCart->update(['quantity' => $userCart->quantity + $guestCart->quantity]);
                        $guestCart->delete(); // Xóa bản ghi rác của guest
                    } else {
                        // Nếu chưa có -> chuyển sở hữu sang user_id và xóa session_id
                        $guestCart->update([
                            'user_id' => $userId,
                            'session_id' => null
                        ]);
                    }
                }
                // Xóa session_id sau khi đã gộp xong
                $req->session()->forget('cart_session_id');
            }

            return Cart::where('user_id', $userId);
        } else { 
            $sessionId = $hasSession ? $req->session()->get('cart_session_id') : null; 
            if (!$sessionId) { 
                $sessionId = Str::uuid()->toString(); 
                if ($hasSession) {
                    $req->session()->put('cart_session_id', $sessionId); 
                }
            } 
            return Cart::where('session_id', $sessionId); 
        } 
    } 

    /** 
     * 1. Hiển thị trang giỏ hàng và form thanh toán. 
     */ 
    public function index(Request $request) 
    { 
        $cartItems = $this->getCartQuery($request)->with('product')->get(); 

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'data' => $cartItems,
                'cart_count' => $cartItems->sum('quantity'),
            ], 200);
        }

        return view('cart.index', compact('cartItems')); 
    } 

    public function popup(Request $request)
    {
        $cartItems = $this->getCartQuery()
            ->with('product')
            ->get()
            ->filter(function ($item) {
                $product = $item->product ?? null;
                if (!$product) return false;
                if (isset($product->status) && $product->status === 'inactive') return false;
                if (isset($product->is_active) && $product->is_active == 0) return false;
                return true;
            })
            ->values();

        $cartCount = $cartItems->sum('quantity');
        $html = view('components.cart-offcanvas-body', compact('cartItems'))->render();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'cart_count' => $cartCount,
                'html' => $html,
            ]);
        }

        return $html;
    }

    /** 
     * Thêm sản phẩm vào giỏ hàng (Hỗ trợ gọi từ trang chi tiết / danh sách sản phẩm). 
     */ 
    public function store(Request $request, $id = null) 
    { 
        $authenticatedUser = $this->resolveAuthenticatedUser($request);
        if (!$authenticatedUser) {
            if ($this->wantsJsonResponse($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cần đăng nhập trước khi thêm sản phẩm vào giỏ hàng.',
                    'login_required' => true,
                ], 401);
            }
            return redirect()->route('login')->with('error', 'Cần đăng nhập trước khi thêm sản phẩm vào giỏ hàng.');
        }

        $validated = $request->validate([
            'quantity' => 'nullable|integer|min:1|max:99',
            'product_id' => 'nullable|integer',
        ]);

        $productId = $id ?? ($validated['product_id'] ?? null); 
        $quantity = (int) ($validated['quantity'] ?? 1); 
        $product = Product::where('is_active', true)->findOrFail($productId); 

        // Kiểm tra tồn kho 
        if ($product->stock_quantity < $quantity) { 
            if ($this->wantsJsonResponse($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Số lượng sản phẩm trong kho không đủ!',
                ], 422);
            }
            return redirect()->back()->with('error', 'Số lượng sản phẩm trong kho không đủ!'); 
        } 

        $userId = $authenticatedUser->id;
        $sessionId = null; 

        // Tìm xem sản phẩm đã có trong giỏ hàng của user/session này chưa 
        $cartQuery = Cart::where('product_id', $productId)->where('user_id', $userId); 
        $cartItem = $cartQuery->first(); 

        if ($cartItem) { 
            $newQuantity = $cartItem->quantity + $quantity; 
            if ($product->stock_quantity < $newQuantity) { 
                if ($this->wantsJsonResponse($request)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Số lượng vượt quá sản phẩm có sẵn trong kho!',
                    ], 422);
                }
                return redirect()->back()->with('error', 'Số lượng vượt quá sản phẩm có sẵn trong kho!'); 
            } 
            $cartItem->update(['quantity' => $newQuantity]); 
        } else { 
            Cart::create([ 
                'user_id' => $userId, 
                'session_id' => $sessionId, 
                'product_id' => $productId, 
                'quantity' => $quantity, 
            ]); 
        } 

        if ($this->wantsJsonResponse($request)) {
            $cartItems = $this->getCartQuery($request)
                ->with('product')
                ->get()
                ->filter(function ($item) {
                    $product = $item->product ?? null;
                    if (!$product) return false;
                    if (isset($product->status) && $product->status === 'inactive') return false;
                    if (isset($product->is_active) && $product->is_active == 0) return false;
                    return true;
                })
                ->values();

            $cartCount = $cartItems->sum('quantity');

            return response()->json([
                'success' => true,
                'message' => 'Đã thêm sản phẩm vào giỏ hàng thành công!',
                'cart_count' => $cartCount,
                'html' => view('components.cart-offcanvas-body', compact('cartItems'))->render(),
            ]);
        }

        return redirect()->back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng thành công!'); 
    } 

    /** 
     * 2. Cập nhật số lượng sản phẩm trong giỏ hàng. 
     */ 
    public function update(Request $request, $id) 
    { 
        $validated = $request->validate([ 'quantity' => 'required|integer|min:1|max:99' ]); 
        $cartItem = Cart::with('product')->findOrFail($id); 
        $authenticatedUser = $this->resolveAuthenticatedUser($request);

        if ($authenticatedUser) { 
            if ((int) $cartItem->user_id !== (int) $authenticatedUser->id) { abort(403); } 
        } else { 
            $sessionId = $request->hasSession() ? $request->session()->get('cart_session_id') : null;
            if (!$sessionId || $cartItem->session_id !== $sessionId) { abort(403); } 
        } 

        if (!$cartItem->product || (int) $cartItem->product->stock_quantity < (int) $validated['quantity']) { 
            if ($this->wantsJsonResponse($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Số lượng trong kho không đủ đáp ứng.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Số lượng trong kho không đủ đáp ứng.'); 
        } 

        $cartItem->update(['quantity' => (int) $validated['quantity']]); 

        if ($this->wantsJsonResponse($request)) {
            $cartCount = $this->getCartQuery($request)->sum('quantity');
            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật số lượng giỏ hàng!',
                'data' => $cartItem->fresh(),
                'cart_count' => $cartCount,
            ], 200);
        }

        return redirect()->route('cart.index')->with('success', 'Đã cập nhật số lượng giỏ hàng!'); 
    } 

    /** 
     * 3. Xóa một sản phẩm khỏi giỏ hàng. 
     */ 
    // public function destroy($id) 
    // { 
    //     $cartItem = Cart::findOrFail($id); 

    //     if (Auth::check()) { 
    //         if ($cartItem->user_id !== Auth::id()) { abort(403); } 
    //     } else { 
    //         if ($cartItem->session_id !== session()->get('cart_session_id')) { abort(403); } 
    //     } 

    //     $cartItem->delete(); 
    //     return redirect()->route('cart.index')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.'); 
    // }
    
    
    /** 
     * 3. Xóa một sản phẩm khỏi giỏ hàng (Hỗ trợ cả AJAX JSON lẫn Form thông thường). 
     */ 
    public function destroy(Request $request, $id) 
    { 
        $cartItem = Cart::findOrFail($id); 
        $authenticatedUser = $this->resolveAuthenticatedUser($request);

        if ($authenticatedUser) { 
            if ((int) $cartItem->user_id !== (int) $authenticatedUser->id) { abort(403); } 
        } else { 
            $sessionId = $request->hasSession() ? $request->session()->get('cart_session_id') : null;
            if (!$sessionId || $cartItem->session_id !== $sessionId) { abort(403); } 
        } 

        $cartItem->delete(); 

        // Tính lại tổng số lượng thực tế còn lại trong giỏ hàng
        $userId = $authenticatedUser ? $authenticatedUser->id : null;
        $sessionId = $request->hasSession() ? $request->session()->get('cart_session_id') : null;

        $totalCountQuery = Cart::query();
        if ($userId) {
            $totalCountQuery->where('user_id', $userId);
        } else {
            $totalCountQuery->where('session_id', $sessionId);
        }
        $cartCount = $totalCountQuery->sum('quantity');

        // Nếu là gọi từ AJAX (popup offcanvas) hoặc API, trả về JSON chuẩn xác
        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
                'cart_count' => $cartCount
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.'); 
    }

    /** 
     * 4. Xử lý đặt hàng và lưu vào bảng orders, order_items từ thông tin giỏ hàng. 
     */ 
    public function storeOrder(Request $request) 
    { 
        $authenticatedUser = Auth::user() ?? $request->user('sanctum');
        if (!$authenticatedUser) {
            return response()->json([
                'success' => false,
                'message' => 'Cần đăng nhập trước khi đặt hàng.',
                'login_required' => true,
            ], 401);
        }

        $request->validate([ 
            'recipient_name'    => 'required|string|max:100', 
            'recipient_phone'   => 'required|string|max:15', 
            'shipping_address'  => 'required|string|max:500', 
            'delivery_time'     => 'required|date|after_or_equal:now', 
            'card_message'      => 'nullable|string|max:500', 
        ]); 

        $cartItems = $this->getCartQuery($request)->get();
        if ($cartItems->isEmpty()) { 
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng của bạn đang trống!'); 
        } 

        try { 
            DB::beginTransaction(); 

            $totalPrice = 0;
            $resolvedItems = [];

            foreach ($cartItems as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                $quantity = max(1, (int) $item->quantity);

                if (!$product || (int) $product->stock_quantity < $quantity) {
                    DB::rollBack();
                    return redirect()->route('cart.index')
                        ->with('error', 'Một sản phẩm trong giỏ hàng không còn đủ tồn kho.');
                }

                $subtotal = $product->effective_price * $quantity;
                $totalPrice += $subtotal;
                $resolvedItems[] = [
                    'product' => $product,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'image' => $product->image ?? $product->image_path,
                    'price' => $product->effective_price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $orderCode = 'BA-' . date('Ymd') . '-' . strtoupper(Str::random(5)); 
            $order = Order::create([ 
                'order_code'     => $orderCode, 
                'user_id'        => (int) $authenticatedUser->id,
                'name'           => $request->recipient_name, 
                'phone'          => $request->recipient_phone, 
                'address'        => $request->shipping_address, 
                'note'           => $request->card_message . ($request->has('is_anonymous') ? ' [GIAO HÀNG ẨN DANH]' : ''), 
                'delivery_time'  => $request->delivery_time, 
                'delivery_type'  => 'scheduled', 
                'payment_status' => 'unpaid', 
                'total_price'    => $totalPrice, 
                'order_status'   => 'pending', 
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

            // Xóa sạch giỏ hàng sau khi đặt thành công 
            $this->getCartQuery($request)->delete(); 

            DB::commit(); 

            return redirect()->route('home')->with('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là: ' . $orderCode); 
        } catch (\Exception $e) { 
            DB::rollBack(); 
            return redirect()->back()->with('error', 'Có lỗi xảy ra trong quá trình đặt hàng. Vui lòng thử lại!')->withInput(); 
        } 
    } 


    }