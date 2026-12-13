<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Category;
use App\Models\Cart;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
   public function boot(): void
    {
        // Tự động truyền dữ liệu categories, cartItems và cartCount cho TẤT CẢ các View
        View::composer('*', function ($view) {
            // 1. Lấy danh mục đang hoạt động
            $categories = Category::where('is_active', true)->get();

            // 2. Lấy giỏ hàng theo User (nếu đã login) hoặc Session (khách vãng lai)
            if (Auth::check()) {
                $rawCartItems = Cart::where('user_id', Auth::id())->with('product')->get();
            } else {
                $sessionId = session()->get('cart_session_id');
                $rawCartItems = $sessionId ? Cart::where('session_id', $sessionId)->with('product')->get() : collect();
            }

            // 3. LỌC BỎ CÁC SẢN PHẨM ĐÃ NGỪNG KINH DOANH RA KHỎI GIỎ HÀNG CHUNG
            $validCartItems = $rawCartItems->filter(function($item) {
                $product = $item->product ?? null;
                if (!$product) return false;
                if (isset($product->status) && $product->status === 'inactive') return false;
                if (isset($product->is_active) && $product->is_active == 0) return false;
                return true;
            });

            // 4. Chia sẻ biến sang View (dùng $validCartItems để tính chuẩn số lượng)
            $view->with([
                'categories' => $categories,
                'cartItems'  => $validCartItems,
                'cartCount'  => $validCartItems->sum('quantity') // Chỉ đếm sản phẩm còn kinh doanh
            ]);
        });
    }
}