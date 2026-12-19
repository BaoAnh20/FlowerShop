<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->user_type !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản này không có quyền truy cập trang quản trị.',
                ], 403);
            }

            return redirect()->route('login')
                ->with('error', 'Tài khoản này không có quyền truy cập trang quản trị.');
        }

        return $next($request);
    }
}
