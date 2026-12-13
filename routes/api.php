<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Sử dụng các Controller phía User / Public
use App\Http\Controllers\Api\User\PaymentStatusController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\User\CategoryController as UserCategoryController;
use App\Http\Controllers\Api\User\ProductController as UserProductController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\User\CheckoutController;
use App\Http\Controllers\Api\User\OrderController as UserOrderController;
use App\Http\Controllers\Api\User\RecommendationController;

// Sử dụng các Controller phía Admin
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\StatisticController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\CustomerController;

Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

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

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register/send-otp', [AuthController::class, 'sendRegisterOtp']);
Route::post('/register/verify-otp', [AuthController::class, 'verifyRegisterOtp']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password/send-otp', [AuthController::class, 'sendForgotPasswordOtp']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

// Danh mục (Public)
Route::get('/categories', [UserCategoryController::class, 'index']);
Route::get('/categories/{id}', [UserCategoryController::class, 'show']);

// Sản phẩm (Public)
Route::get('/products', [UserProductController::class, 'index']);
Route::get('/products/{id}', [UserProductController::class, 'show']);

// Giỏ hàng (Guest và User)
Route::get('/cart', [CartController::class, 'index']);
Route::post('/cart', [CartController::class, 'store']);
Route::put('/cart/{id}', [CartController::class, 'update']);
Route::delete('/cart/{id}', [CartController::class, 'destroy']);

// CHECKOUT (Guest và User)
Route::get('/checkout/summary', [CheckoutController::class, 'getSummary']);
Route::post('/checkout/store', [CheckoutController::class, 'store']);

// Tra cứu đơn hàng dành cho khách vãng lai (Không cần đăng nhập)
Route::post('/orders/lookup', [UserOrderController::class, 'lookup']);

/*
|--------------------------------------------------------------------------
| 2. CÁC ROUTE CẦN XÁC THỰC & QUẢN TRỊ (AUTHENTICATED & ADMIN)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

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
    Route::prefix('admin')->group(function () {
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

        // Khách hàng
        Route::get('/customers/data', [CustomerController::class, 'list'])->name('customers.list');
        Route::get('/customers/{id}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
        Route::get('/customers/{id}/orders', [CustomerController::class, 'orders'])->name('customers.orders');
    });
});