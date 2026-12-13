<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin - BAFlorist')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="d-flex min-vh-100">
        <!-- Sidebar -->
        <aside class="sidebar p-3 d-none d-lg-flex flex-column justify-content-between" style="width: 245px; flex-shrink: 0;">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none px-2 py-2 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 34px; height: 34px; background: rgba(123, 17, 19, 0.08); color: #7b1113;">
                        <i class="fa-solid fa-leaf"></i>
                    </span>
                    <span class="d-flex flex-column lh-1">
                        <span class="brand-title fs-6">BAFlorist</span>
                        <small class="text-muted" style="font-size: 0.68rem; letter-spacing: 0.08em; text-transform: uppercase;">Admin</small>
                    </span>
                </a>

                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->is('admin') ? 'active' : '' }}">
                            <i class="fa-solid fa-chart-line me-2"></i><span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.products.index') }}" class="nav-link {{ request()->is('admin/products*') ? 'active' : '' }}">
                            <i class="fa-solid fa-spa me-2"></i><span>Sản phẩm & Danh mục</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->is('admin/orders*') ? 'active' : '' }}">
                            <i class="fa-solid fa-receipt me-2"></i><span>Đơn hàng</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}">
                            <i class="fa-solid fa-users me-2"></i><span>Khách hàng</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.statistics.index') }}" class="nav-link {{ request()->is('admin/statistics*') ? 'active' : '' }}">
                            <i class="fa-solid fa-chart-pie me-2"></i><span>Thống kê</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="pt-3 mt-3 border-top" style="border-color: rgba(123, 17, 19, 0.08) !important;">
                <form action="{{ route('admin.logout') }}" method="POST" onsubmit="localStorage.clear();">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-right-from-bracket"></i>
<span style="color: #ffffff !important;">Đăng xuất</span>                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content flex-grow-1 p-4 min-w-0">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-2 border-bottom" style="border-color: rgba(123, 17, 19, 0.08) !important;">
                <div>
                    <h4 class="mb-0">@yield('page_title', 'Bảng Điều Khiển')</h4>
                    <small class="text-muted" id="dynamic-greeting"></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @yield('topbar_actions')
                </div>
            </div>

            @yield('content')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", async function() {
            const hour = new Date().getHours();
            let greeting = "Chào buổi tối";
            if (hour >= 4 && hour < 11) {
                greeting = "Chào buổi sáng";
            } else if (hour >= 11 && hour < 13) {
                greeting = "Chào buổi trưa";
            } else if (hour >= 13 && hour < 18) {
                greeting = "Chào buổi chiều";
            }

            let userName = "";

            try {
                const token = localStorage.getItem('auth_token');
                const headers = { 'Accept': 'application/json' };
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                }

                const response = await fetch('/api/user', {
                    method: 'GET',
                    headers,
                    credentials: 'same-origin'
                });

                if (response.ok) {
                    const payload = await response.json();
                    const user = payload?.data ?? payload;
                    if (user && user.name) {
                        userName = user.name;
                        localStorage.setItem('user_name', userName);
                    }
                }
            } catch (err) {
                console.error('Không thể lấy thông tin user từ BE:', err);
            }

            if (!userName) {
                userName = localStorage.getItem('user_name') || "ADMIN";
            }

            const greetingEl = document.getElementById('dynamic-greeting');
            if (greetingEl) {
                greetingEl.textContent = `${greeting}, ${userName}`;
            }
        });
    </script>
    @stack('scripts')
</body>
</html>