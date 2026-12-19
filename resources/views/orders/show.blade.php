@extends('layouts.app')

@section('title', 'Chi Tiết Đơn Hàng - BAFlorist')

@section('content')
@php
    // Phòng thủ chống lỗi Undefined variable $order khi load trang bằng JS
    $order = $order ?? (object)[
        'id' => 1,
        'code' => 'BAF-2026',
        'created_at' => now(),
        'status' => 'shipping',
        'total_price' => 0,
        'orderItems' => [],
        'recipient_name' => 'Đang tải...',
        'recipient_phone' => '',
        'shipping_address' => '',
        'card_message' => ''
    ];

    $orderItems = $order->orderItems ?? $order->items ?? [];
    $status = $order->status ?? $order->order_status ?? 'shipping';
    $orderCode = $order->code ?? $order->order_code ?? 'BAF-2026';
@endphp

<div class="container py-5" style="max-width: 820px;" id="orderDetailWrapper">

    <div class="text-center mb-5">
        <h2 class="fw-bold mb-2 text-primary-custom" style="font-family: var(--font-heading);">
            Chi Tiết Đơn Hàng
        </h2>
        <p class="text-muted small mb-0">Quản lý và theo dõi trạng thái các đơn hoa đã đặt</p>
    </div>

    <!-- Khung mã đơn -->
    <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h4 class="fw-bold mb-1 text-primary-custom price-number" style="font-family: var(--font-heading);" id="headerOrderCode">
                    #{{ $orderCode }}
                </h4>
                <small class="text-muted">
                    <i class="fa-regular fa-calendar me-1"></i> Ngày đặt:
                    <span class="fw-medium text-dark" id="headerOrderDate">
                        {{ optional($order->created_at)->format('d/m/Y H:i') ?? 'Đang tải...' }}
                    </span>
                </small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill fw-semibold" id="paymentStatusText">Đang tải...</span>
            </div>
        </div>
    </div>

    <!-- 1. Tiến Độ Đơn Hàng -->
    <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border">
        <h6 class="fw-bold mb-4 text-uppercase tracking-wider small text-secondary" style="letter-spacing: 0.05em;">
            Tiến độ vận chuyển
        </h6>

        <div id="cancelledStatusBanner" class="alert alert-danger rounded-3 small fw-semibold d-none mb-3">
            <i class="fa-solid fa-circle-xmark me-2"></i> Đơn hàng này đã bị hủy.
        </div>

        <div class="row text-center position-relative g-2 mb-4" id="progressStepsContainer">
            <div class="col-3">
                <div class="d-flex flex-column align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-2 bg-secondary-subtle text-muted" style="width: 38px; height: 38px; font-size: 0.9rem; font-weight: 600;">1</div>
                    <span class="small fw-bold text-muted">Chờ xác nhận</span>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex flex-column align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-2 bg-secondary-subtle text-muted" style="width: 38px; height: 38px; font-size: 0.9rem; font-weight: 600;">2</div>
                    <span class="small fw-bold text-muted">Đang cắm hoa</span>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex flex-column align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-2 bg-secondary-subtle text-muted" style="width: 38px; height: 38px; font-size: 0.9rem; font-weight: 600;">3</div>
                    <span class="small fw-bold text-muted">Đang giao hàng</span>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex flex-column align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm mb-2 bg-secondary-subtle text-muted" style="width: 38px; height: 38px; font-size: 0.9rem; font-weight: 600;">4</div>
                    <span class="small fw-bold text-muted">Đã giao</span>
                </div>
            </div>
        </div>

        <div id="shipperInfoBox"></div>
    </div>

    <!-- Danh Sách Sản Phẩm & Thanh Toán -->
    <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border">
        <h6 class="fw-bold mb-3 text-uppercase tracking-wider small text-secondary" style="letter-spacing: 0.05em;">
            Sản phẩm trong đơn
        </h6>

        <div id="orderItemsContainer">
            <div class="text-center py-3 text-muted small">
                <i class="fa-solid fa-spinner fa-spin me-2"></i> Đang tải thông tin sản phẩm...
            </div>
        </div>

        <!-- Thanh toán -->
        <div class="pt-3 mt-2 border-top">
            <div class="d-flex justify-content-between small text-muted mb-2">
                <span>Tạm tính:</span>
                <span class="price-number text-dark" id="subtotalPrice">0 đ</span>
            </div>
            <div class="d-flex justify-content-between small text-muted mb-2">
                <span>Phí vận chuyển:</span>
                <span class="fw-semibold" id="shippingFeeDisplay">0 đ</span>
            </div>
            <hr class="opacity-25 my-2">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">Tổng thanh toán:</span>
                <span class="price-number fs-5 fw-bold text-primary-custom" id="grandTotalPrice">0 đ</span>
            </div>
        </div>
    </div>

    <!-- Thông Tin Giao Nhận & Thiệp -->
    <div class="row g-4 align-items-stretch">
        <div class="col-md-6">
            <div class="glass-blur-card p-4 h-100 shadow-sm rounded-4 bg-white border d-flex flex-column justify-content-between">
                <h6 class="fw-bold mb-3 text-uppercase tracking-wider text-dark" style="font-size: 0.85rem; letter-spacing: 0.05em;">
                    Giao nhận hoa
                </h6>
                <div class="d-flex flex-column gap-2 small text-secondary">
                    <div>
                        <span class="text-muted">Người nhận:</span>
                        <strong class="d-block text-dark" id="recipientName">Đang tải...</strong>
                    </div>
                    <div>
                        <span class="text-muted">Điện thoại:</span>
                        <strong class="d-block text-dark" id="recipientPhone">Đang tải...</strong>
                    </div>
                    <div>
                        <span class="text-muted">Địa chỉ:</span>
                        <strong class="d-block text-dark" id="shippingAddress">Đang tải...</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="glass-blur-card p-4 h-100 shadow-sm rounded-4 bg-white border d-flex flex-column justify-content-between">
                <h6 class="fw-bold mb-3 text-uppercase tracking-wider text-dark" style="font-size: 0.85rem; letter-spacing: 0.05em;">
                    Nội dung thiệp
                </h6>
                <div class="p-3 rounded-3 bg-light border fst-italic text-dark small" style="border-style: dashed !important; border-color: rgba(123, 17, 19, 0.15) !important;" id="cardMessage">
                    "Không có lời chúc kèm theo."
                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", async () => {
    const token = localStorage.getItem('auth_token') || '';

    // Lấy ID đơn hàng từ URL (ví dụ: /orders/12 -> lấy số 12)
    const pathSegments = window.location.pathname.split('/');
    const orderId = pathSegments[pathSegments.length - 1];

    function forceLogoutAndRedirect(message = '') {
        try {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('token');
            localStorage.removeItem('user_info');
            localStorage.removeItem('user');
            sessionStorage.removeItem('user');
        } catch (storageErr) {
            console.error('Lỗi khi xóa storage:', storageErr);
        }

        try {
            if (typeof window.syncNavbarAuthUI === 'function') {
                window.syncNavbarAuthUI();
            }
        } catch (uiErr) {
            console.error('Lỗi khi đồng bộ Navbar:', uiErr);
        }

        if (message) {
            alert(message);
        }
        window.location.replace('/login');
    }

    try {
        let response = await window.apiService.getOrderDetail(orderId);

        if (!response.ok) {
            const sessionResponse = await fetch(`/orders/${orderId}/data`, {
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

        if (response.ok && response.data && response.data.success) {
            const order = response.data.data;

            // 1. Cập nhật mã đơn & ngày tháng
            document.getElementById('headerOrderCode').textContent = '#' + (order.order_code || 'BAF-' + order.id);
            document.getElementById('headerOrderDate').textContent = new Date(order.created_at).toLocaleString('vi-VN');

            // 2. Cập nhật thông tin giao nhận & thiệp
            document.getElementById('recipientName').textContent = order.recipient_name || order.name || 'Khách hàng';
            document.getElementById('recipientPhone').textContent = order.recipient_phone || order.phone || '';
            document.getElementById('shippingAddress').textContent = order.shipping_address || order.address || '';
            if (order.card_message || order.note) {
                document.getElementById('cardMessage').textContent = `"${order.card_message || order.note}"`;
            }

            // 3. Cập nhật tiến độ vận chuyển (Active các bước tương ứng)
            const orderStatus = String(order.order_status || order.status || 'pending').trim().toLowerCase();
            const isCancelled = orderStatus === 'cancelled';
            const cancelledBanner = document.getElementById('cancelledStatusBanner');
            const progressSteps = document.getElementById('progressStepsContainer');
            if (cancelledBanner) cancelledBanner.classList.toggle('d-none', !isCancelled);
            if (progressSteps) progressSteps.classList.toggle('opacity-50', isCancelled);

            const statusMap = { 'pending': 1, 'processing': 2, 'shipping': 3, 'completed': 4, 'delivered': 4, 'success': 4 };
            const currentStep = isCancelled ? 0 : (statusMap[orderStatus] || 1);

            const stepCircles = document.querySelectorAll('#progressStepsContainer .rounded-circle');
            const stepTexts = document.querySelectorAll('#progressStepsContainer .small.fw-bold');

            stepCircles.forEach((circle, index) => {
                const stepNum = index + 1;
                if (!isCancelled && stepNum <= currentStep) {
                    circle.style.backgroundColor = 'var(--burgundy-primary, #7b1113)';
                    circle.style.color = '#ffffff';
                    circle.classList.remove('bg-secondary-subtle', 'text-muted');
                } else {
                    circle.style.backgroundColor = '#f0ece6';
                    circle.style.color = '#8c827a';
                }
            });

            stepTexts.forEach((text, index) => {
                const stepNum = index + 1;
                text.classList.remove('text-dark');
                text.style.color = '';
                if (!isCancelled && stepNum === currentStep) {
                    text.classList.remove('text-muted');
                    text.style.color = 'var(--burgundy-primary, #7b1113)';
                } else if (!isCancelled && stepNum < currentStep) {
                    text.classList.remove('text-muted');
                    text.classList.add('text-dark');
                } else {
                    text.classList.add('text-muted');
                }
            });

            const paymentText = document.getElementById('paymentStatusText');
            if (paymentText) {
                const pStatus = String(order.payment_status || 'unpaid').trim().toLowerCase();
                if (pStatus === 'paid') {
                    paymentText.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Đã thanh toán';
                } else if (pStatus === 'refunded') {
                    paymentText.className = 'badge bg-info-subtle text-info border border-info-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Đã hoàn tiền';
                } else if (pStatus === 'failed') {
                    paymentText.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Thanh toán lỗi';
                } else {
                    paymentText.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Chưa thanh toán';
                }
            }

            // 4. Cập nhật sản phẩm & tổng tiền (Xử lý chuẩn hóa ảnh giống trang danh sách)
            const itemsContainer = document.getElementById('orderItemsContainer');
            let itemsHtml = '';
            let items = order.order_items || order.items || [];

            if (items.length > 0) {
                items.forEach(item => {
                    const product = item.product || {};
                    const pName = item.product_name || product.name || item.name || 'Sản phẩm hoa tươi';
                    const pPrice = Number(item.price || 0);
                    const pQty = Number(item.quantity || 1);

                    // Làm sạch và chuẩn hóa đường dẫn ảnh chống lỗi 403 / 404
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
                                    <h6 class="fw-bold text-dark mb-1 small">${pName}</h6>
                                    <small class="text-muted">SL: x${pQty} • Đơn giá: ${pPrice.toLocaleString('vi-VN')} đ</small>
                                </div>
                            </div>
                            <span class="fw-bold text-dark price-number" style="font-size: 0.95rem;">
                                ${(pPrice * pQty).toLocaleString('vi-VN')} đ
                            </span>
                        </div>
                    `;
                });
            } else {
                itemsHtml = `<div class="text-center py-3 text-muted small">Không có sản phẩm trong đơn hàng này.</div>`;
            }
            itemsContainer.innerHTML = itemsHtml;

            const shippingFeeVal = Number(order.shipping_fee || 0);
            const totalPriceVal = Number(order.total_price || 0);
            const itemsSubtotalVal = items.length > 0
                ? items.reduce((sum, item) => sum + Number(item.subtotal ?? (Number(item.price || 0) * Number(item.quantity || 1))), 0)
                : Math.max(0, totalPriceVal - shippingFeeVal);

            document.getElementById('subtotalPrice').textContent = itemsSubtotalVal.toLocaleString('vi-VN') + ' đ';
            const shippingEl = document.getElementById('shippingFeeDisplay');
            if (shippingEl) {
                if (shippingFeeVal > 0) {
                    shippingEl.className = 'price-number text-dark fw-semibold';
                    shippingEl.textContent = shippingFeeVal.toLocaleString('vi-VN') + ' đ';
                } else {
                    shippingEl.className = 'text-success fw-semibold';
                    shippingEl.textContent = 'Miễn phí';
                }
            }
            document.getElementById('grandTotalPrice').textContent = totalPriceVal.toLocaleString('vi-VN') + ' đ';

        } else {
            alert(response.data?.message || 'Không tìm thấy thông tin đơn hàng.');
            window.location.href = '/orders';
        }
    } catch (err) {
        console.error(err);
        forceLogoutAndRedirect('Phiên đăng nhập hết hạn hoặc bạn không có quyền xem đơn hàng này.');
    }

    async function refreshOrderStatus() {
        try {
            let response = await window.apiService.getOrderDetail(orderId);

            if (!response.ok) {
                const sessionResponse = await fetch(`/orders/${orderId}/data`, {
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

            if (!response.ok || !response.data?.success) return;

            const order = response.data.data;
            const orderStatus = String(order.order_status || order.status || 'pending').trim().toLowerCase();
            const isCancelled = orderStatus === 'cancelled';
            const cancelledBanner = document.getElementById('cancelledStatusBanner');
            const progressSteps = document.getElementById('progressStepsContainer');
            if (cancelledBanner) cancelledBanner.classList.toggle('d-none', !isCancelled);
            if (progressSteps) progressSteps.classList.toggle('opacity-50', isCancelled);

            const statusMap = {
                pending: 1,
                processing: 2,
                shipping: 3,
                completed: 4,
                delivered: 4,
                success: 4,
            };
            const currentStep = isCancelled ? 0 : (statusMap[orderStatus] || 1);

            document.querySelectorAll('#progressStepsContainer .rounded-circle').forEach((circle, index) => {
                const stepNum = index + 1;
                circle.style.backgroundColor = (!isCancelled && stepNum <= currentStep)
                    ? 'var(--burgundy-primary, #7b1113)'
                    : '#f0ece6';
                circle.style.color = (!isCancelled && stepNum <= currentStep) ? '#ffffff' : '#8c827a';
            });

            document.querySelectorAll('#progressStepsContainer .small.fw-bold').forEach((text, index) => {
                const stepNum = index + 1;
                text.style.color = (!isCancelled && stepNum === currentStep)
                    ? 'var(--burgundy-primary, #7b1113)'
                    : '';
            });

            const paymentText = document.getElementById('paymentStatusText');
            if (paymentText) {
                const paymentStatus = String(order.payment_status || 'unpaid').trim().toLowerCase();
                if (paymentStatus === 'paid') {
                    paymentText.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Đã thanh toán';
                } else if (paymentStatus === 'refunded') {
                    paymentText.className = 'badge bg-info-subtle text-info border border-info-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Đã hoàn tiền';
                } else if (paymentStatus === 'failed') {
                    paymentText.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Thanh toán lỗi';
                } else {
                    paymentText.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill fw-semibold';
                    paymentText.textContent = 'Chưa thanh toán';
                }
            }
        } catch (error) {
            console.error('Không thể đồng bộ chi tiết đơn hàng:', error);
        }
    }

    window.setInterval(refreshOrderStatus, 10000);
});
</script>
@endpush
@endsection