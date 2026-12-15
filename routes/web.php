<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Api\User\CartController;
use App\Http\Controllers\Api\User\CheckoutController;
use App\Http\Controllers\Api\User\OrderController; // Đảm bảo đã import Controller xử lý đơn hàng
use App\Models\Order;
use App\Models\Product;
use Laravel\Sanctum\PersonalAccessToken;

Route::post('/session-login', function (Request $request) {
    $validated = $request->validate([
        'token' => ['required', 'string'],
        'user_id' => ['required', 'integer'],
    ]);

    $accessToken = PersonalAccessToken::findToken($validated['token']);
    if (!$accessToken || (int) $accessToken->tokenable_id !== (int) $validated['user_id']) {
        return response()->json([
            'success' => false,
            'message' => 'Phiên đăng nhập không hợp lệ.',
        ], 401);
    }

    Auth::loginUsingId($validated['user_id']);
    $request->session()->regenerate();

    return response()->json([
        'success' => true,
        'message' => 'Đã đồng bộ phiên đăng nhập.',
    ]);
})->name('session.login');

Route::post('/session-logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return response()->json(['success' => true]);
})->name('session.logout');

// --- 1. FE USER ---
Route::get('/', [HomeController::class, 'index'])->name('home');

// Quên mật khẩu
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

// Danh sách sản phẩm (User)
Route::get('/products', function () {
    return view('products.index');
})->name('products.index');

Route::get('/product-cards', function (Request $request) {
    $validated = $request->validate([
        'ids' => ['required', 'array', 'min:1', 'max:50'],
        'ids.*' => ['required', 'integer', 'distinct'],
        'group_by_category' => ['sometimes', 'boolean'],
    ]);

    $productsById = Product::with('category')
        ->where('is_active', true)
        ->whereIn('id', $validated['ids'])
        ->get()
        ->keyBy('id');

    $products = collect($validated['ids'])
        ->map(fn ($id) => $productsById->get($id))
        ->filter()
        ->values();

    return view('products._cards', [
        'products' => $products,
        'groupByCategory' => $request->boolean('group_by_category'),
    ]);
})->name('products.cards');

Route::get('/products/{id}', function ($id) {
    return view('products.show', ['id' => $id]);
})->name('products.detail');

Route::get('/product/{id}', function ($id) {
    return redirect('/products/' . $id);
});

// --- Xử lý Hồ sơ cá nhân (Profile) ---
Route::get('/profile', function () {
    return view('profile.index');
})->name('profile.index');

Route::put('/profile', function (Request $request) {
    return redirect()->route('profile.index')->with('success', 'Cập nhật thông tin cá nhân thành công!');
})->name('profile.update');

Route::put('/profile/password', function (Request $request) {
    return redirect()->route('profile.index')->with('success', 'Đổi mật khẩu thành công!');
})->name('profile.password.update');

// --- GIỎ HÀNG & THANH TOÁN ---
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/popup', [CartController::class, 'popup'])->name('cart.popup');
Route::post('/cart/add/{id?}', [CartController::class, 'store'])->middleware('auth:sanctum')->name('cart.add');
Route::patch('/cart/update/{id}', [CartController::class, 'update'])->middleware('auth:sanctum')->name('cart.update');
Route::delete('/cart/remove/{id}', [CartController::class, 'destroy'])->middleware('auth:sanctum')->name('cart.remove');

// Xử lý đặt hàng
Route::post('/orders/store', [CartController::class, 'storeOrder'])->middleware('auth:sanctum')->name('orders.store');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::view('/checkout/payment', 'checkout.payment')->name('checkout.payment');
// --- QUẢN LÝ ĐƠN HÀNG (TỐI ƯU THEO HỆ THỐNG THẬT) ---
// 1. Route danh sách đơn hàng của tài khoản đã đăng nhập
Route::get('/orders', [OrderController::class, 'handleOrdersRoute'])->name('orders.index');
Route::get('/orders/data', [OrderController::class, 'indexSession'])->middleware('auth')->name('orders.data');
Route::get('/orders/{id}/data', [OrderController::class, 'showSession'])->middleware('auth')->name('orders.show.data');

// Route cũ không còn hỗ trợ tra cứu cho khách vãng lai
Route::get('/orders/lookup', function () {
    if (Auth::check()) {
        return redirect()->route('orders.index');
    }
    return redirect()->route('login')->with('error', 'Cần đăng nhập để xem đơn hàng.');
})->name('orders.lookup');

// 3. Xem chi tiết đơn hàng theo ID
// Mở routes/web.php và sửa lại route này:
Route::get('/orders/{id}', [OrderController::class, 'showWebOrder'])
    ->middleware('auth')
    ->name('orders.show');




Route::post('/orders/{id}/reorder', [\App\Http\Controllers\Api\User\CartController::class, 'reorder'])
    ->name('orders.reorder');


// --- XÁC THỰC & KHÁC ---
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    return redirect()->route('home')->with('success', 'Đăng nhập thành công!');
})->name('login.store');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', function (Request $request) {
    return redirect()->route('home')->with('success', 'Tạo tài khoản thành công!');
})->name('register.store');

Route::post('/logout', function () {
    return redirect()->route('home')->with('success', 'Đã đăng xuất!');
})->name('logout');

Route::get('/ve-baflorist', function () {
    return view('aboutus.index');
})->name('aboutus.index');

Route::get('/chinh-sach-giao-hang', function () {
    return view('shipprivacy.index');
})->name('shipprivacy.index');

Route::get('/chinh-sach-doi-tra', function () {
    return view('refund.index');
})->name('refund.index');


// --- 2. FE ADMIN ---
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', function (Request $request) {
        return redirect()->route('admin.dashboard')->with('success', 'Đăng nhập quản trị thành công!');
    })->name('login.submit');

    Route::post('/logout', function () {
        return redirect()->route('admin.login')->with('success', 'Đã đăng xuất quản trị!');
    })->name('logout');

    Route::get('/', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    });

    Route::get('/categories', function () {
        return view('admin.categories.index');
    })->name('categories.index');

    Route::post('/categories', function (Request $request) {
        return redirect()->route('admin.categories.index')->with('success', 'Thêm danh mục thành công!');
    })->name('categories.store');

    Route::put('/categories/{id}', function (Request $request, $id) {
        return redirect()->route('admin.categories.index')->name('categories.index')->with('success', 'Cập nhật danh mục thành công!');
    })->name('categories.update');

    Route::delete('/categories/{id}', function ($id) {
        return redirect()->route('admin.categories.index')->with('success', 'Đã xóa danh mục!');
    })->name('categories.destroy');

    // QUẢN LÝ SẢN PHẨM ADMIN
// QUẢN LÝ SẢN PHẨM & DANH MỤC ADMIN
    Route::get('/products', function () {
        return view('admin.products.index');
    })->name('products.index');

    Route::get('/products/categories', function () {
        return view('admin.products.categories');
    })->name('products.categories');

    // QUẢN LÝ ĐƠN HÀNG ADMIN
    Route::get('/orders', function () {
        return view('admin.orders.index');
    })->name('orders.index');

    Route::get('/orders/{id}', function ($id) {
        $order = Order::with('orderItems.product', 'user', 'payments')->findOrFail($id);
        return view('admin.orders.show', compact('order'));
    })->name('orders.show');

    Route::patch('/orders/{id}/status', [\App\Http\Controllers\Api\Admin\OrderController::class, 'updateStatus'])
        ->name('orders.update_status');

    Route::get('/users', function () {
        return view('admin.users.index');
    })->name('users.index');

    Route::get('/statistics', function () {
        return view('admin.statistics.index');
    })->name('statistics.index');
});