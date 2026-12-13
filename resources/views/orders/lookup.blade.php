@extends('layouts.app')

@section('title', 'Tra Cứu Đơn Hàng - BAFlorist')

@section('content')

<div class="container py-5" style="max-width: 720px;">

    <!-- TIÊU ĐỀ TRANG -->
    <div class="text-center mb-5">
        <h2 class="fw-bold text-primary-custom mb-2" style="font-family: var(--font-heading);">
            Tra Cứu Đơn Hàng
        </h2>
        <p class="text-muted small mb-0">
            Nhập số điện thoại của bạn để xem toàn bộ lịch sử đơn hàng và trạng thái vận chuyển.
        </p>
    </div>

    <!-- FORM NHẬP SỐ ĐIỆN THOẠI -->
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white mb-4" id="lookupFormCard">
        <form id="lookupForm" onsubmit="handleLookup(event)">

            <!-- Thông báo lỗi -->
            <div id="lookupError" class="alert alert-danger small rounded-3 mb-4 shadow-sm" style="display: none;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                    <span id="errorText">Không tìm thấy thông tin đơn hàng.</span>
                </div>
            </div>

            <div class="mb-4">
                <label for="orderPhone" class="form-label small fw-bold text-secondary text-uppercase tracking-wider">
                    Nhập số điện thoại đã dùng khi đặt hàng <span class="text-danger">*</span>
                </label>
                <div class="input-group input-group-lg bg-light rounded-pill overflow-hidden border shadow-none">
                    <span class="input-group-text bg-transparent border-0 ps-4 text-muted">
                        <i class="fa-solid fa-phone"></i>
                    </span>
                    <input type="tel" id="orderPhone" class="form-control border-0 bg-transparent shadow-none fs-6" placeholder="Nhập số điện thoại.." required>
                </div>
                <div class="form-text text-muted small mt-2 ms-3">
                    <i class="fa-solid fa-circle-info me-1"></i> Hỗ trợ tìm kiếm cho khách hàng chưa có tài khoản.
                </div>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold text-uppercase small shadow-sm transition-all hover-scale">
                <i class="fa-solid fa-magnifying-glass me-2"></i> Tra cứu đơn hàng ngay
            </button>
        </form>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div id="lookupResultCard" style="display: none;">

        <!-- Thanh trạng thái kết quả & Nút thao tác -->
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 px-4 rounded-4 shadow-sm border-0">
            <div>
                <span class="text-muted small d-block">Kết quả tìm kiếm cho SĐT: <strong id="searchedPhoneText" class="text-dark"></strong></span>
                <h5 class="fw-bold text-primary-custom mb-0 mt-0.5" style="font-family: var(--font-heading);">
                    Tìm thấy <span id="ordersCount" class="badge bg-primary rounded-pill px-2">0</span> đơn hàng
                </h5>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 fw-semibold small transition-all" onclick="resetLookup()">
                <i class="fa-solid fa-rotate-left me-1"></i> Tra cứu lại
            </button>
        </div>

        <!-- BỘ LỌC THỜI GIAN & TRẠNG THÁI ĐƠN -->
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center text-secondary small fw-semibold">
                    <i class="fa-solid fa-filter text-primary me-2"></i> Lọc mốc thời gian:
                </div>
                <div class="btn-group btn-group-sm rounded-pill overflow-hidden border p-1 bg-light" role="group">
                    <button type="button" class="btn btn-light rounded-pill px-3 active bg-white shadow-sm border-0 fw-semibold" onclick="filterOrders('all', this)">Tất cả</button>
                    <button type="button" class="btn btn-light rounded-pill px-3 border-0 fw-semibold" onclick="filterOrders('today', this)">Hôm nay</button>
                    <button type="button" class="btn btn-light rounded-pill px-3 border-0 fw-semibold" onclick="filterOrders('yesterday', this)">Hôm qua</button>
                    <button type="button" class="btn btn-light rounded-pill px-3 border-0 fw-semibold" onclick="filterOrders('7days', this)">7 ngày qua</button>
                </div>
            </div>

            <!-- Lọc theo ngày cụ thể -->
            <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between gap-2 px-1">
                <small class="text-muted"><i class="fa-regular fa-calendar-days me-1"></i> Hoặc chọn ngày cụ thể:</small>
                <input type="date" id="customDateFilter" class="form-control form-control-sm rounded-pill px-3 border bg-light w-auto shadow-none" onchange="filterOrders('custom', this)">
            </div>

            <!-- Lọc theo trạng thái đơn -->
            <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2 px-1">
                <small class="text-muted fw-semibold"><i class="fa-solid fa-tags me-1 text-primary"></i> Trạng thái đơn:</small>
                <div class="d-flex flex-wrap gap-1.5" id="statusFilterGroup">
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-primary-custom text-white" data-status="all" onclick="filterByStatus('all', this)">Tất cả</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-light border" data-status="pending" onclick="filterByStatus('pending', this)">Chờ xác nhận</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-light border" data-status="processing" onclick="filterByStatus('processing', this)">Đang xử lý</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-light border" data-status="shipping" onclick="filterByStatus('shipping', this)">Đang giao hàng</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-light border" data-status="completed" onclick="filterByStatus('completed', this)">Đã giao hàng</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-semibold btn-light border" data-status="cancelled" onclick="filterByStatus('cancelled', this)">Đã hủy</button>
                </div>
            </div>
        </div>

        <!-- DANH SÁCH ĐƠN HÀNG -->
        <div id="ordersListContainer" class="d-flex flex-column gap-4">
            <!-- Render động bằng JS -->
        </div>
    </div>

    <!-- Hỗ trợ khách hàng -->
    <div class="text-center mt-5 pt-3 border-top">
        <p class="text-muted small mb-1">Gặp khó khăn khi tra cứu hoặc cần thay đổi đơn hàng?</p>
        <a href="tel:0819245155" class="text-primary-custom fw-bold text-decoration-none d-inline-flex align-items-center gap-1">
            <i class="fa-solid fa-headset"></i> Hotline hỗ trợ: 0819245xxx
        </a>
    </div>

</div>

@endsection

@push('scripts')
<script>
    let allFetchedOrders = [];
    let currentSearchedPhone = '';
    let highlightedOrderCode = '';
    let currentDateFilterType = 'all';
    let currentCustomDateVal = '';
    let currentStatusFilter = 'all';

    document.addEventListener("DOMContentLoaded", () => {
        const urlParams = new URLSearchParams(window.location.search);
        const queryPhone = (urlParams.get('phone') || '').trim();
        const queryOrderCode = (urlParams.get('order_code') || '').trim().toUpperCase();

        if (queryOrderCode) {
            highlightedOrderCode = queryOrderCode;
            sessionStorage.setItem('baflorist_lookup_highlight_code', queryOrderCode);
        } else {
            highlightedOrderCode = (sessionStorage.getItem('baflorist_lookup_highlight_code') || '').trim().toUpperCase();
        }

        if (queryPhone) {
            document.getElementById('orderPhone').value = queryPhone;
            const lookupForm = document.getElementById('lookupForm');
            if (lookupForm) {
                lookupForm.dispatchEvent(new Event('submit', { cancelable: true }));
                return;
            }
        }

        const savedOrders = sessionStorage.getItem('baflorist_lookup_orders');
        const savedPhone = sessionStorage.getItem('baflorist_lookup_phone');

        if (savedOrders && savedPhone) {
            try {
                allFetchedOrders = JSON.parse(savedOrders);
                currentSearchedPhone = savedPhone;

                document.getElementById('orderPhone').value = savedPhone;
                document.getElementById('searchedPhoneText').innerText = savedPhone;

                document.getElementById('lookupFormCard').style.display = 'none';
                document.getElementById('lookupResultCard').style.display = 'block';

                applyFilters();
            } catch (e) {
                console.error('Lỗi khôi phục session:', e);
                sessionStorage.clear();
            }
        }
    });

    async function handleLookup(event) {
        event.preventDefault();

        const phone = document.getElementById('orderPhone').value.trim();
        const errorBox = document.getElementById('lookupError');
        const resultCard = document.getElementById('lookupResultCard');
        const formCard = document.getElementById('lookupFormCard');
        const submitBtn = event.target.querySelector('button[type="submit"]');

        errorBox.style.display = 'none';

        if (!phone) {
            errorBox.style.display = 'block';
            document.getElementById('errorText').innerText = 'Vui lòng nhập số điện thoại để tra cứu.';
            return;
        }

        const originalBtnText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-2"></i> Đang tra cứu hệ thống...`;

        try {
            const lookupFn = window.apiService?.lookupOrder || window.apiService?.lookupOrdersByPhone;
            if (typeof lookupFn !== 'function') {
                throw new Error('apiService.lookupOrder chưa được khởi tạo.');
            }

            const rawRes = await lookupFn(phone);
            const payload = (rawRes && typeof rawRes === 'object' && 'ok' in rawRes)
                ? (rawRes.data || {})
                : (rawRes || {});

            const isSuccess = (rawRes && 'ok' in rawRes)
                ? (Boolean(rawRes.ok) && payload.success !== false)
                : Boolean(payload.success);

            if (isSuccess) {
                allFetchedOrders = Array.isArray(payload.data) ? payload.data : [];
                currentSearchedPhone = phone;

                sessionStorage.setItem('baflorist_lookup_orders', JSON.stringify(allFetchedOrders));
                sessionStorage.setItem('baflorist_lookup_phone', phone);

                document.getElementById('searchedPhoneText').innerText = phone;
                applyFilters();

                formCard.style.display = 'none';
                resultCard.style.display = 'block';
            } else {
                errorBox.style.display = 'block';
                document.getElementById('errorText').innerText =
                    payload.message || 'Không tìm thấy đơn hàng nào với số điện thoại này.';
            }
        } catch (error) {
            console.error('Lỗi kết nối API tra cứu:', error);
            errorBox.style.display = 'block';
            document.getElementById('errorText').innerText = 'Lỗi kết nối đến máy chủ. Vui lòng thử lại sau.';
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    }

    function normalizeOrderStatusKey(rawStatus) {
        const val = String(rawStatus || 'pending').trim().toLowerCase();
        if (val === 'completed' || val === 'delivered' || val === 'success') return 'completed';
        if (val === 'shipping' || val === 'đang giao') return 'shipping';
        if (val === 'processing' || val === 'đang cắm hoa' || val === 'đang xử lý') return 'processing';
        if (val === 'cancelled' || val === 'đã hủy đơn' || val === 'đã hủy') return 'cancelled';
        return 'pending';
    }

    function renderPaymentBadge(paymentStatus) {
        const status = (paymentStatus || 'unpaid').toLowerCase();
        if (status === 'paid') {
            return '<span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i> Đã thanh toán</span>';
        }
        if (status === 'failed') {
            return '<span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-circle-xmark me-1"></i> Thanh toán lỗi</span>';
        }
        return '<span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 small fw-semibold"><i class="fa-regular fa-credit-card me-1"></i> Chưa thanh toán</span>';
    }

    function renderOrdersList(orders) {
        document.getElementById('ordersCount').innerText = orders.length;
        const container = document.getElementById('ordersListContainer');

        if (orders.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-white rounded-4 shadow-sm text-muted">
                    <i class="fa-regular fa-folder-open fs-1 text-secondary mb-2 opacity-50"></i>
                    <p class="small mb-0">Không có đơn hàng nào khớp với bộ lọc hiện tại.</p>
                </div>
            `;
            return;
        }

        let htmlContent = '';

        orders.forEach(order => {
            const orderCode = order.order_code || ('#' + order.id);
            const isHighlighted = highlightedOrderCode && orderCode.toUpperCase() === highlightedOrderCode;
            const formattedDate = new Date(order.created_at).toLocaleString('vi-VN');

            const statusKey = normalizeOrderStatusKey(order.order_status);
            let statusBadgeHtml = '<span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2 small fw-semibold"><i class="fa-regular fa-clock me-1"></i> Chờ xác nhận</span>';

            if (statusKey === 'completed') {
                statusBadgeHtml = '<span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-check-circle me-1"></i> Đã giao hàng</span>';
            } else if (statusKey === 'shipping') {
                statusBadgeHtml = '<span class="badge bg-info-subtle text-info rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-truck-fast me-1"></i> Đang giao hàng</span>';
            } else if (statusKey === 'processing') {
                statusBadgeHtml = '<span class="badge bg-info-subtle text-info rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Đang xử lý</span>';
            } else if (statusKey === 'cancelled') {
                statusBadgeHtml = '<span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 small fw-semibold"><i class="fa-solid fa-ban me-1"></i> Đã hủy</span>';
            }

            const paymentBadgeHtml = renderPaymentBadge(order.payment_status);

            let itemsHtml = '';
            if (order.order_items && order.order_items.length > 0) {
                order.order_items.forEach(item => {
                    const product = item.product || {};
                    let pName = product.name || item.name || 'Sản phẩm hoa';
                    let pPrice = Number(item.price || product.price || 0).toLocaleString('vi-VN') + ' ₫';
                    let pQty = item.quantity || 1;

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
                        <div class="py-2.5 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <img src="${pImg}" width="55" height="55" class="rounded-3 object-fit-cover shadow-sm border flex-shrink-0" alt="${pName}" onerror="this.src='https://images.unsplash.com/photo-1526047932273-341f2a7631f9?q=80&w=200'">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold text-dark mb-1 small">${pName}</h6>
                                    <span class="text-muted small">Số lượng: <strong>x${pQty}</strong></span>
                                </div>
                                <strong class="text-primary-custom small fs-6">${pPrice}</strong>
                            </div>
                        </div>
                    `;
                });
            }

            const totalPrice = Number(order.total_price || order.total || 0).toLocaleString('vi-VN') + ' ₫';
            const recipientName = order.recipient_name || 'Khách hàng';
            const shippingAddress = order.shipping_address || order.address || 'Nhận tại cửa hàng';
            const highlightStyle = isHighlighted ? 'border: 2px solid var(--burgundy-primary) !important;' : '';

            htmlContent += `
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-3 transition-all hover-shadow" style="${highlightStyle}">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-3 border-bottom">
                        <div>
                            <span class="text-muted small d-block">Mã đơn hàng</span>
                            <strong class="text-primary-custom fs-6"><i class="fa-solid fa-hashtag me-0.5"></i>${orderCode}</strong>
                            <span class="text-muted small d-block mt-0.5"><i class="fa-regular fa-clock me-1"></i>Ngày đặt: ${formattedDate}</span>
                        </div>
                        <div class="d-flex flex-column align-items-end gap-1.5">
                            ${statusBadgeHtml}
                            ${paymentBadgeHtml}
                        </div>
                    </div>

                    <div class="my-2">
                        ${itemsHtml}
                    </div>

                    <div class="py-2.5 small text-secondary d-flex flex-column gap-1.5 border-bottom bg-light px-3 rounded-3 my-2">
                        <div><i class="fa-solid fa-user-tag text-muted me-2"></i>Người nhận: <strong class="text-dark">${recipientName}</strong></div>
                        <div><i class="fa-solid fa-location-dot text-muted me-2"></i>Địa chỉ: <span class="text-dark">${shippingAddress}</span></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="fw-bold text-secondary small text-uppercase">Tổng thanh toán</span>
                        <strong class="fs-4 text-danger fw-bold price-number">${totalPrice}</strong>
                    </div>
                </div>
            `;
        });

        container.innerHTML = htmlContent;
    }

    function applyFilters() {
        const now = new Date();
        const todayStr = now.toDateString();

        const yesterday = new Date();
        yesterday.setDate(now.getDate() - 1);
        const yesterdayStr = yesterday.toDateString();

        const sevenDaysAgo = new Date();
        sevenDaysAgo.setDate(now.getDate() - 7);

        const filtered = allFetchedOrders.filter(order => {
            const orderDate = new Date(order.created_at);

            let matchesTime = true;
            if (currentDateFilterType === 'today') {
                matchesTime = orderDate.toDateString() === todayStr;
            } else if (currentDateFilterType === 'yesterday') {
                matchesTime = orderDate.toDateString() === yesterdayStr;
            } else if (currentDateFilterType === '7days') {
                matchesTime = orderDate >= sevenDaysAgo && orderDate <= now;
            } else if (currentDateFilterType === 'custom' && currentCustomDateVal) {
                matchesTime = orderDate.toISOString().split('T')[0] === currentCustomDateVal;
            }

            if (!matchesTime) return false;

            if (currentStatusFilter !== 'all') {
                return normalizeOrderStatusKey(order.order_status) === currentStatusFilter;
            }

            return true;
        });

        renderOrdersList(filtered);
    }

    function filterOrders(type, element) {
        currentDateFilterType = type;

        if (type === 'custom') {
            currentCustomDateVal = element?.value || '';
            if (currentCustomDateVal) {
                document.querySelectorAll('.btn-group .btn').forEach(btn => btn.classList.remove('active', 'bg-white', 'shadow-sm'));
            }
        } else {
            currentCustomDateVal = '';
            const customInput = document.getElementById('customDateFilter');
            if (customInput) customInput.value = '';

            if (element && element.tagName === 'BUTTON') {
                document.querySelectorAll('.btn-group .btn').forEach(btn => btn.classList.remove('active', 'bg-white', 'shadow-sm'));
                element.classList.add('active', 'bg-white', 'shadow-sm');
            }
        }

        applyFilters();
    }

    function filterByStatus(statusKey, buttonEl) {
        currentStatusFilter = statusKey || 'all';

        document.querySelectorAll('#statusFilterGroup button').forEach(btn => {
            btn.classList.remove('btn-primary-custom', 'text-white');
            btn.classList.add('btn-light', 'border');
        });

        if (buttonEl) {
            buttonEl.classList.remove('btn-light', 'border');
            buttonEl.classList.add('btn-primary-custom', 'text-white');
        }

        applyFilters();
    }

    function resetLookup() {
        sessionStorage.removeItem('baflorist_lookup_orders');
        sessionStorage.removeItem('baflorist_lookup_phone');
        sessionStorage.removeItem('baflorist_lookup_highlight_code');
        highlightedOrderCode = '';
        currentDateFilterType = 'all';
        currentCustomDateVal = '';
        currentStatusFilter = 'all';

        const customDateInput = document.getElementById('customDateFilter');
        if (customDateInput) customDateInput.value = '';

        const timeButtons = document.querySelectorAll('.btn-group .btn');
        timeButtons.forEach((btn, idx) => {
            btn.classList.toggle('active', idx === 0);
            btn.classList.toggle('bg-white', idx === 0);
            btn.classList.toggle('shadow-sm', idx === 0);
        });

        const defaultStatusBtn = document.querySelector('#statusFilterGroup button[data-status="all"]');
        if (defaultStatusBtn) {
            filterByStatus('all', defaultStatusBtn);
        }

        document.getElementById('lookupFormCard').style.display = 'block';
        document.getElementById('lookupResultCard').style.display = 'none';
        document.getElementById('lookupError').style.display = 'none';
        document.getElementById('orderPhone').value = '';
        allFetchedOrders = [];
        currentSearchedPhone = '';
    }
</script>
@endpush