@extends('layouts.app')

@section('title', 'Lịch Sử Đơn Hàng - BAFlorist')

@section('content')
<div class="container-fluid px-3 px-md-4 py-4" style="max-width: 900px;">
    <!-- Tiêu đề trang -->
    <div class="text-center mb-4">
        <h2 class="fw-bold mb-2 text-primary-custom" style="font-family: var(--font-heading);">
            Đơn Hàng Của Tôi
        </h2>
        <p class="text-muted small mb-0">Quản lý và theo dõi trạng thái các đơn hoa đã đặt</p>
    </div>

    <!-- Thanh lọc mốc thời gian, trạng thái đơn & tìm SĐT -->
    <div class="glass-blur-card p-3 mb-4 shadow-sm rounded-4 bg-white border">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-bold text-secondary">
                    <i class="fa-solid fa-filter me-1 text-primary-custom"></i> Lọc mốc thời gian:
                </span>
                <div class="btn-group btn-group-sm" role="group" id="dateFilterGroup">
                    <button type="button" class="btn btn-outline-secondary active rounded-pill px-3 me-1" data-filter="all">Tất cả</button>
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 me-1" data-filter="today">Hôm nay</button>
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 me-1" data-filter="yesterday">Hôm qua</button>
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-filter="7days">7 ngày qua</button>
                </div>
            </div>

            <!-- Chọn ngày tùy chỉnh -->
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted text-nowrap">Hoặc chọn ngày:</small>
                <input type="date" id="customDateInput" class="form-control form-control-sm rounded-pill px-3" style="max-width: 160px;">
            </div>
        </div>

        <!-- Lọc theo trạng thái đơn & Tìm theo số điện thoại -->
        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-bold text-secondary">
                    <i class="fa-solid fa-tags me-1 text-primary-custom"></i> Trạng thái đơn:
                </span>
                <div class="d-flex flex-wrap gap-1.5" id="statusFilterGroup">
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-primary-custom text-white" data-status="all">Tất cả</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-outline-secondary" data-status="pending">Chờ xác nhận</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-outline-secondary" data-status="processing">Đang xử lý</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-outline-secondary" data-status="shipping">Đang giao hàng</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-outline-secondary" data-status="completed">Đã giao hàng</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-outline-secondary" data-status="cancelled">Đã hủy</button>
                </div>
            </div>

            <!-- Tìm theo số điện thoại -->
            <div class="d-flex align-items-center gap-1.5">
                <div class="position-relative d-flex align-items-center">
                    <i class="fa-solid fa-phone text-muted position-absolute" style="left: 12px; font-size: 0.72rem; pointer-events: none;"></i>
                    <input type="tel"
                           id="phoneSearchInput"
                           class="form-control form-control-sm rounded-pill ps-5 pe-3"
                           placeholder="Tìm số điện thoại..."
                           style="width: 185px;">
                </div>
                <button type="button"
                        id="clearPhoneSearchBtn"
                        class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1"
                        title="Xóa tìm SĐT"
                        style="display: none;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Khung chứa danh sách đơn hàng -->
    <div id="myOrdersContainer" class="d-flex flex-column gap-3">
        <div class="text-center py-5">
            <i class="fa-solid fa-spinner fa-spin fs-2 text-primary-custom"></i>
            <p class="text-muted small mt-2">Đang tải danh sách đơn hàng của bạn...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", async () => {
    const token = localStorage.getItem('auth_token') || '';
    const container = document.getElementById('myOrdersContainer');
    const filterButtons = document.querySelectorAll('#dateFilterGroup button');
    const statusButtons = document.querySelectorAll('#statusFilterGroup button');
    const customDateInput = document.getElementById('customDateInput');
    const phoneSearchInput = document.getElementById('phoneSearchInput');
    const clearPhoneSearchBtn = document.getElementById('clearPhoneSearchBtn');

    if (!token) {
        container.innerHTML = `<div class="alert alert-warning text-center">Vui lòng đăng nhập để xem lịch sử đơn hàng. Đang chuyển hướng...</div>`;
        setTimeout(() => window.location.href = '/login', 1000);
        return;
    }

    let allOrders = [];
    let currentFilter = sessionStorage.getItem('user_order_filter') || 'all';
    let customDateVal = sessionStorage.getItem('user_order_custom_date') || '';
    let currentStatusFilter = sessionStorage.getItem('user_order_status_filter') || 'all';
    let phoneSearchVal = sessionStorage.getItem('user_order_phone_search') || '';

    if (customDateVal) {
        customDateInput.value = customDateVal;
    }
    if (phoneSearchVal) {
        phoneSearchInput.value = phoneSearchVal;
        clearPhoneSearchBtn.style.display = 'inline-block';
    }

    function normalizePhoneDigits(phone) {
        return String(phone || '').replace(/\D+/g, '');
    }

    function syncFilterButtonsUI() {
        filterButtons.forEach(btn => {
            const isActive = currentFilter !== 'custom' && btn.getAttribute('data-filter') === currentFilter;
            btn.classList.toggle('active', isActive);
            btn.classList.toggle('btn-primary-custom', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('btn-outline-secondary', !isActive);
        });

        statusButtons.forEach(btn => {
            const isActive = btn.getAttribute('data-status') === currentStatusFilter;
            btn.classList.toggle('active', isActive);
            btn.classList.toggle('btn-primary-custom', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('btn-outline-secondary', !isActive);
        });
    }

    function normalizeOrderStatus(rawStatus) {
        const val = String(rawStatus || 'pending').trim().toLowerCase();
        if (['completed', 'delivered', 'success'].includes(val)) return 'completed';
        if (['shipping', 'đang giao'].includes(val)) return 'shipping';
        if (['processing', 'đang cắm hoa', 'đang xử lý'].includes(val)) return 'processing';
        if (['cancelled', 'đã hủy đơn', 'đã hủy'].includes(val)) return 'cancelled';
        return 'pending';
    }

    function renderPaymentBadge(paymentStatus) {
        const status = String(paymentStatus || 'unpaid').trim().toLowerCase();
        if (status === 'paid') {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold"><i class="fa-solid fa-circle-check me-1"></i> Đã thanh toán</span>';
        }
        if (status === 'refunded') {
            return '<span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2 rounded-pill fw-semibold"><i class="fa-solid fa-rotate-left me-1"></i> Đã hoàn tiền</span>';
        }
        if (status === 'failed') {
            return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill fw-semibold"><i class="fa-solid fa-circle-xmark me-1"></i> Thanh toán lỗi</span>';
        }
        return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill fw-semibold"><i class="fa-regular fa-credit-card me-1"></i> Chưa thanh toán</span>';
    }

    syncFilterButtonsUI();

    try {
        let response = await window.apiService.getMyOrders();

        if (!response.ok) {
            const sessionResponse = await fetch('/orders/data', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (sessionResponse.ok) {
                const sessionData = await sessionResponse.json();
                response = { ok: true, data: sessionData };
            }
        }

        if (response.ok && response.data.success) {
            allOrders = response.data.data || [];
            renderFilteredOrders();
        } else {
            container.innerHTML = `<div class="alert alert-danger text-center">Phiên đăng nhập hết hạn hoặc chưa đăng nhập. Vui lòng đăng nhập lại.</div>`;
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user_info');
            setTimeout(() => window.location.href = '/login', 2000);
        }
    } catch (err) {
        console.error(err);
        container.innerHTML = `<div class="alert alert-danger text-center">Không thể kết nối đến máy chủ.</div>`;
    }

    async function refreshMyOrders() {
        try {
            let response = await window.apiService.getMyOrders();

            if (!response.ok) {
                const sessionResponse = await fetch('/orders/data', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (sessionResponse.ok) {
                    response = {
                        ok: true,
                        data: await sessionResponse.json(),
                    };
                }
            }

            if (response.ok && response.data?.success) {
                allOrders = response.data.data || [];
                renderFilteredOrders();
            }
        } catch (error) {
            console.error('Không thể đồng bộ trạng thái đơn hàng:', error);
        }
    }

    window.setInterval(refreshMyOrders, 10000);

    // Lọc mốc thời gian
    filterButtons.forEach(button => {
        button.addEventListener('click', () => {
            currentFilter = button.getAttribute('data-filter');
            customDateVal = '';
            customDateInput.value = '';

            sessionStorage.setItem('user_order_filter', currentFilter);
            sessionStorage.removeItem('user_order_custom_date');

            syncFilterButtonsUI();
            renderFilteredOrders();
        });
    });

    // Lọc ngày tùy chỉnh
    customDateInput.addEventListener('change', (e) => {
        customDateVal = e.target.value;
        currentFilter = customDateVal ? 'custom' : 'all';

        if (customDateVal) {
            sessionStorage.setItem('user_order_filter', 'custom');
            sessionStorage.setItem('user_order_custom_date', customDateVal);
        } else {
            sessionStorage.setItem('user_order_filter', 'all');
            sessionStorage.removeItem('user_order_custom_date');
        }

        syncFilterButtonsUI();
        renderFilteredOrders();
    });

    // Lọc theo trạng thái đơn
    statusButtons.forEach(button => {
        button.addEventListener('click', () => {
            currentStatusFilter = button.getAttribute('data-status') || 'all';
            sessionStorage.setItem('user_order_status_filter', currentStatusFilter);

            syncFilterButtonsUI();
            renderFilteredOrders();
        });
    });

    // Tìm theo số điện thoại
    phoneSearchInput.addEventListener('input', (e) => {
        phoneSearchVal = (e.target.value || '').trim();
        clearPhoneSearchBtn.style.display = phoneSearchVal ? 'inline-block' : 'none';
        sessionStorage.setItem('user_order_phone_search', phoneSearchVal);
        renderFilteredOrders();
    });

    clearPhoneSearchBtn.addEventListener('click', () => {
        phoneSearchVal = '';
        phoneSearchInput.value = '';
        clearPhoneSearchBtn.style.display = 'none';
        sessionStorage.removeItem('user_order_phone_search');
        renderFilteredOrders();
    });

    function renderFilteredOrders() {
        let filtered = [...allOrders];
        const now = new Date();

        if (currentFilter === 'today') {
            filtered = filtered.filter(order => new Date(order.created_at).toDateString() === now.toDateString());
        } else if (currentFilter === 'yesterday') {
            const yesterday = new Date();
            yesterday.setDate(now.getDate() - 1);
            filtered = filtered.filter(order => new Date(order.created_at).toDateString() === yesterday.toDateString());
        } else if (currentFilter === '7days') {
            const sevenDaysAgo = new Date();
            sevenDaysAgo.setDate(now.getDate() - 7);
            filtered = filtered.filter(order => {
                const orderDate = new Date(order.created_at);
                return orderDate >= sevenDaysAgo && orderDate <= now;
            });
        } else if (currentFilter === 'custom' && customDateVal) {
            filtered = filtered.filter(order => {
                const d = new Date(order.created_at);
                const localIso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                return localIso === customDateVal;
            });
        }

        if (currentStatusFilter !== 'all') {
            filtered = filtered.filter(order => {
                const rawStatus = order.order_status || order.status || 'pending';
                return normalizeOrderStatus(rawStatus) === currentStatusFilter;
            });
        }

        if (phoneSearchVal) {
            const rawNeedle = phoneSearchVal.toLowerCase();
            const digitNeedle = normalizePhoneDigits(phoneSearchVal);

            filtered = filtered.filter(order => {
                const candidates = [
                    order.recipient_phone,
                    order.phone,
                    order.sender_phone,
                    order.user?.phone
                ];
                return candidates.some(ph => {
                    if (!ph) return false;
                    const str = String(ph).toLowerCase();
                    if (str.includes(rawNeedle)) return true;
                    const digits = normalizePhoneDigits(ph);
                    return digitNeedle ? digits.includes(digitNeedle) : false;
                });
            });
        }

        if (filtered.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-white rounded-4 shadow-sm p-4">
                    <i class="fa-solid fa-box-open fs-1 text-muted mb-3 opacity-50"></i>
                    <h5 class="fw-bold text-dark">Không tìm thấy đơn hàng nào</h5>
                    <p class="text-muted small mb-0">Không có đơn hàng nào phù hợp với bộ lọc hoặc số điện thoại bạn đã nhập.</p>
                </div>
            `;
            return;
        }

        let html = '';
        filtered.forEach(order => {
            const orderCode = order.order_code || ('BAF-' + order.id);
            const date = new Date(order.created_at).toLocaleString('vi-VN');
            const totalPrice = Number(order.total_price || 0).toLocaleString('vi-VN');

            const statusKey = normalizeOrderStatus(order.order_status || order.status || 'pending');
            let statusClass = 'bg-info-subtle text-info border-info-subtle';
            let statusText = 'Đang xử lý';

            if (statusKey === 'pending') {
                statusClass = 'bg-warning-subtle text-warning border-warning-subtle';
                statusText = 'Chờ xác nhận';
            } else if (statusKey === 'completed') {
                statusClass = 'bg-success-subtle text-success border-success-subtle';
                statusText = 'Đã giao hàng';
            } else if (statusKey === 'shipping') {
                statusClass = 'bg-info-subtle text-info border-info-subtle';
                statusText = 'Đang giao hàng';
            } else if (statusKey === 'cancelled') {
                statusClass = 'bg-danger-subtle text-danger border-danger-subtle';
                statusText = 'Đã hủy';
            }

            const paymentBadgeHtml = renderPaymentBadge(order.payment_status);

            let itemsHtml = '';
            const items = order.order_items || order.items || [];
            if (items.length > 0) {
                items.forEach(item => {
                    const product = item.product || {};
                    const pName = item.product_name || product.name || item.name || 'Sản phẩm hoa tươi';
                    const pPrice = Number(item.price || 0);
                    const pQty = item.quantity || 1;

                    let rawImg = item.image || product.image || product.image_path || '';
                    let pImg = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=150';

                    if (rawImg) {
                        if (rawImg.startsWith('http://') || rawImg.startsWith('https://')) {
                            pImg = rawImg;
                        } else {
                            let cleanPath = rawImg.replace(/^\/+/, '').replace(/^storage\//, '');
                            if (!cleanPath.includes('/') && !cleanPath.startsWith('images/') && !cleanPath.startsWith('products/')) {
                                cleanPath = 'images/' + cleanPath;
                            }
                            pImg = `/storage/${cleanPath}`;
                        }
                    }

                    itemsHtml += `
                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom border-light">
                            <div class="d-flex align-items-center gap-3">
                                <img src="${pImg}" class="rounded-3 object-fit-cover shadow-sm border" width="55" height="55" alt="${pName}" onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=150'">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.92rem;">${pName}</h6>
                                    <small class="text-muted">SL: x${pQty} • Đơn giá: ${pPrice.toLocaleString('vi-VN')} đ</small>
                                </div>
                            </div>
                            <div class="text-end fw-bold text-dark price-number" style="font-size: 0.95rem;">
                                ${(pPrice * pQty).toLocaleString('vi-VN')} đ
                            </div>
                        </div>
                    `;
                });
            }

            html += `
                <div class="glass-blur-card p-4 shadow-sm rounded-4 border-0 bg-white mb-3">
                    <div class="d-flex justify-content-between align-items-center pb-3 border-bottom flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="fw-bold text-dark">
                                Mã đơn: <span class="text-primary-custom price-number">#${orderCode}</span>
                            </span>
                            <span class="text-muted">|</span>
                            <small class="text-muted"> Ngày đặt: <span class="fw-medium text-dark">${date}</span> </small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge border px-3 py-2 rounded-pill fw-semibold ${statusClass}">
                                ${statusText}
                            </span>
                            ${paymentBadgeHtml}
                        </div>
                    </div>
                    <div class="py-3">${itemsHtml}</div>
                    <div class="d-flex justify-content-between align-items-center pt-2 flex-wrap gap-3">
                        <div class="small text-muted">
                            <span>Người nhận: <strong class="text-dark">${order.recipient_name || order.name || 'Khách hàng'}</strong> (${order.recipient_phone || order.phone || ''})</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-end">
                                <small class="text-muted d-block" style="font-size: 0.75rem;">Tổng thanh toán:</small>
                                <span class="fs-6 fw-bold price-number text-primary-custom">${totalPrice} đ</span>
                            </div>
                            <a href="/orders/${order.id}" class="btn btn-primary-custom btn-sm rounded-pill px-4 py-2 fw-semibold shadow-sm text-nowrap">
                                Xem chi tiết <i class="fa-solid fa-angle-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }
});
</script>
@endpush