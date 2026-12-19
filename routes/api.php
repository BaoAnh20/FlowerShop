<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Sử dụng các Controller phía User / Public
use App\Http\Controllers\Api\User\PaymentStatusController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\User\ProductController as UserProductController;
use App\Http\Controllers\Api\User\CartController;
use App\Http\Controllers\Api\User\CheckoutController;
use App\Http\Controllers\Api\User\RecommendationController;
use App\Http\Controllers\Api\User\OrderController as UserOrderController;

// Sử dụng các Controller phía Admin
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\StatisticController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Models\Category;
use App\Http\Controllers\Api\Admin\CustomerController;

/*
|--------------------------------------------------------------------------
| 1. CÁC ROUTE MỞ (PUBLIC / USER)
|--------------------------------------------------------------------------
*/
// smart search
Route::post('/recommendations', [RecommendationController::class, 'recommend']);

// Thanh toán
Route::post('/payments/webhook', [PaymentStatusController::class, 'handleWebhook']);
Route::get('/payments/status/{orderCode}', [PaymentStatusController::class, 'show']);
Route::post('/payments/cancel/{orderCode}', [PaymentStatusController::class, 'cancel']);

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1');
Route::post('/register/send-otp', [AuthController::class, 'sendRegisterOtp'])->middleware('throttle:5,1');
Route::post('/register/verify-otp', [AuthController::class, 'verifyRegisterOtp'])->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password/send-otp', [AuthController::class, 'sendForgotPasswordOtp'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1');

// Danh mục & Sản phẩm (Public)
Route::get('/categories', function () {
    $categories = Category::query()
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $categories,
    ], 200);
});
Route::get('/products', [UserProductController::class, 'index']);
Route::get('/products/{id}', [UserProductController::class, 'show']);

/*
|--------------------------------------------------------------------------
| 2. CÁC ROUTE CẦN XÁC THỰC & QUẢN TRỊ (AUTHENTICATED & ADMIN)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Giỏ hàng và thanh toán bắt buộc đăng nhập
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::put('/cart/{id}', [CartController::class, 'update']);
    Route::delete('/cart/{id}', [CartController::class, 'destroy']);
    Route::get('/checkout/summary', [CheckoutController::class, 'getSummary']);
    Route::post('/checkout/store', [CheckoutController::class, 'store']);

    // Auth cá nhân
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);

    // Lịch sử đơn hàng của User
    Route::get('/orders', [UserOrderController::class, 'index']);
    Route::get('/orders/{id}', [UserOrderController::class, 'show']);

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user()
        ], 200);
    });

    // Nhóm quản trị Admin (URL tiền tố: /api/admin/...)
    Route::prefix('admin')->middleware('admin')->group(function () {
        // Dashboard & Thống kê
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/statistics', [StatisticController::class, 'index']);

        // Quản lý sản phẩm (Admin)
        Route::apiResource('products', AdminProductController::class);
        Route::delete('product-images/{id}', [AdminProductController::class, 'destroySubImage']);
        Route::put('products/{id}/set-main-image', [AdminProductController::class, 'setMainImage']);

        // Quản lý danh mục (Admin)
        Route::apiResource('categories', AdminCategoryController::class);

        // Quản lý đơn hàng (Admin)
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
        Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
        Route::patch('/orders/{id}/payment-review', [AdminOrderController::class, 'resolvePaymentReview']);

        // Khách hàng
        Route::get('/customers/data', [CustomerController::class, 'list'])->name('customers.list');
        Route::get('/customers/{id}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
        Route::get('/customers/{id}/orders', [CustomerController::class, 'orders'])->name('customers.orders');
    });
});