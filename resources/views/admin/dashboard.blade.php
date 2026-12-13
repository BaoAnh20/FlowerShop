@extends('layouts.admin')

@section('title', 'Dashboard - BAFlorist Admin')
@section('page_title', 'Tổng Quan Cửa Hàng')

@push('styles')
<style>
    .dash-stat-card {
        cursor: pointer;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .dash-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(92, 13, 15, 0.08) !important;
    }
    .dash-sub-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        line-height: 1.3;
        border: 1px solid transparent;
    }
    .dash-sub-pill--pending {
        background-color: rgba(220, 38, 38, 0.08);
        border-color: rgba(220, 38, 38, 0.35);
        color: #b91c1c;
    }
    .dash-sub-pill--shipping {
        background-color: rgba(37, 99, 235, 0.08);
        border-color: rgba(37, 99, 235, 0.35);
        color: #1d4ed8;
    }
    .dash-sub-pill--completed {
        background-color: rgba(22, 163, 74, 0.09);
        border-color: rgba(22, 163, 74, 0.35);
        color: #15803d;
    }
</style>
@endpush

@section('content')
<!-- Thống kê nhanh -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-info h-100 dash-stat-card"
            data-href="{{ url('/admin/statistics') }}"
            role="button"
            tabindex="0"
            title="Xem báo cáo doanh thu & thống kê">
            <small class="d-block text-uppercase fw-semibold"
                style="font-size: 0.75rem; letter-spacing: 0.5px; color: #292321 !important;">
                Tổng Doanh Thu
            </small>
            <span class="fs-4 fw-bold price-number mt-1"
                id="dash-total-revenue"
                style="color: #292321 !important;">
                0 ₫
            </span>
            <small class="text-muted mt-2 d-block" id="dash-revenue-note" style="font-size: 0.8rem;">
                Từ đơn hàng hợp lệ
            </small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-warning h-100 dash-stat-card"
            data-href="{{ url('/admin/orders') }}"
            role="button"
            tabindex="0"
            title="Xem danh sách đơn hàng">
            <small class="d-block text-uppercase fw-semibold"
                style="font-size: 0.75rem; letter-spacing: 0.5px; color: #292321 !important;">
                Tổng Đơn Hàng
            </small>
            <span class="fs-4 fw-bold mt-1" id="dash-total-orders" style="color: #292321 !important;">
                0 đơn
            </span>
            <div class="mt-2 d-flex flex-wrap gap-1">
                <span class="dash-sub-pill dash-sub-pill--pending" id="dash-pending-orders">0 chờ xác nhận</span>
                <span class="dash-sub-pill dash-sub-pill--shipping" id="dash-shipping-orders">0 đang giao</span>
                <span class="dash-sub-pill dash-sub-pill--completed" id="dash-completed-orders">0 đã giao</span>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-primary h-100 dash-stat-card"
            data-href="{{ url('/admin/products') }}"
            role="button"
            tabindex="0"
            title="Quản lý sản phẩm & danh mục">
            <small class="d-block text-uppercase fw-semibold"
                style="font-size: 0.75rem; letter-spacing: 0.5px; color: #292321 !important;">
                Sản Phẩm Đang Bán
            </small>
            <span class="fs-4 fw-bold mt-1" id="dash-active-products" style="color: #292321 !important;">
                0 mẫu hoa
            </span>
            <small class="mt-2 d-block"
                id="dash-active-categories"
                style="font-size: 0.8rem; color: #292321 !important;">
                0 danh mục hoạt động
            </small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card p-3 border-start border-4 border-success h-100 dash-stat-card"
            data-href="{{ url('/admin/users') }}"
            role="button"
            tabindex="0"
            title="Quản lý khách hàng">
            <small class="d-block text-uppercase fw-semibold"
                style="font-size: 0.75rem; letter-spacing: 0.5px; color: #292321 !important;">
                Khách Hàng
            </small>
            <span class="fs-4 fw-bold mt-1" id="dash-total-customers" style="color: #292321 !important;">
                0 thành viên
            </span>
            <small class="text-muted mt-2 d-block" style="font-size: 0.8rem;">
                Tài khoản khách hàng
            </small>
        </div>
    </div>
</div>

<!-- Đơn hàng mới nhất -->
<div class="card p-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"
            style="color: #292321 !important; font-family: var(--font-heading);">
            Đơn Hàng Mới Nhất
        </h5>
        <a href="{{ url('/admin/orders') }}" class="text-decoration-none small fw-semibold"
            style="color: #7b1113;">
            Xem tất cả <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="color: #292321 !important;">MÃ ĐƠN</th>
                    <th style="color: #292321 !important;">KHÁCH HÀNG</th>
                    <th style="color: #292321 !important;">NGÀY ĐẶT</th>
                    <th style="color: #292321 !important;">TỔNG TIỀN</th>
                    <th style="color: #292321 !important;">TRẠNG THÁI</th>
                    <th class="text-end" style="color: #292321 !important;">THAO TÁC</th>
                </tr>
            </thead>

            <tbody id="dash-recent-orders-tbody"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const revenueEl = document.getElementById('dash-total-revenue');
    const totalOrdersEl = document.getElementById('dash-total-orders');
    const pendingOrdersEl = document.getElementById('dash-pending-orders');
    const shippingOrdersEl = document.getElementById('dash-shipping-orders');
    const completedOrdersEl = document.getElementById('dash-completed-orders');
    const activeProductsEl = document.getElementById('dash-active-products');
    const activeCategoriesEl = document.getElementById('dash-active-categories');
    const totalCustomersEl = document.getElementById('dash-total-customers');
    const ordersTbody = document.getElementById('dash-recent-orders-tbody');

    document.querySelectorAll('.dash-stat-card[data-href]').forEach(function (card) {
        const href = card.getAttribute('data-href');
        if (!href) return;
        card.addEventListener('click', function () {
            window.location.href = href;
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                window.location.href = href;
            }
        });
    });

    const STATUS_BADGE = {
        pending: { text: 'Chờ xác nhận', cls: 'badge bg-warning text-dark px-3 py-1 fw-semibold' },
        processing: { text: 'Đang chuẩn bị', cls: 'badge bg-info text-dark px-3 py-1 fw-semibold' },
        shipping: { text: 'Đang giao', cls: 'badge bg-primary text-white px-3 py-1 fw-semibold' },
        completed: { text: 'Đã giao', cls: 'badge bg-success text-white px-3 py-1 fw-semibold' },
        cancelled: { text: 'Đã hủy', cls: 'badge bg-danger text-white px-3 py-1 fw-semibold' }
    };

    function formatVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function setOrdersMessageRow(message, isError) {
        if (!ordersTbody) return;
        ordersTbody.textContent = '';
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = isError ? 'text-center py-4 text-danger small' : 'text-center py-4 text-muted small';
        td.textContent = message;
        tr.appendChild(td);
        ordersTbody.appendChild(tr);
    }

    function renderRecentOrders(orders) {
        if (!ordersTbody) return;
        ordersTbody.textContent = '';

        const list = Array.isArray(orders) ? orders.slice(0, 5) : [];
        if (list.length === 0) {
            setOrdersMessageRow('Chưa có đơn hàng nào.', false);
            return;
        }

        const frag = document.createDocumentFragment();
        list.forEach(function (ord) {
            const tr = document.createElement('tr');

            const tdCode = document.createElement('td');
            const strongCode = document.createElement('strong');
            strongCode.style.color = '#292321';
            const rawCode = String(ord.order_code || ('#' + ord.id));
            strongCode.textContent = rawCode.startsWith('#') ? rawCode : ('#' + rawCode);
            tdCode.appendChild(strongCode);

            const tdCustomer = document.createElement('td');
            tdCustomer.className = 'fw-semibold';
            tdCustomer.style.color = '#292321';
            tdCustomer.textContent = ord.customer_name || '—';

            const tdDate = document.createElement('td');
            tdDate.className = 'small';
            tdDate.style.color = '#292321';
            tdDate.textContent = ord.created_at_formatted || '—';

            const tdTotal = document.createElement('td');
            tdTotal.className = 'price-number fw-bold';
            tdTotal.style.color = '#292321';
            tdTotal.textContent = ord.total_price_formatted || formatVnd(ord.total_price);

            const tdStatus = document.createElement('td');
            const stKey = ord.order_status || 'pending';
            const stCfg = STATUS_BADGE[stKey] || { text: stKey, cls: 'badge bg-secondary text-white px-3 py-1 fw-semibold' };
            const badge = document.createElement('span');
            badge.className = stCfg.cls;
            badge.textContent = stCfg.text;
            tdStatus.appendChild(badge);
const tdAction = document.createElement('td');
tdAction.className = 'text-end';
const link = document.createElement('a');
link.href = ord.id
    ? `/admin/orders/${encodeURIComponent(ord.id)}`
    : `/admin/orders?order_code=${encodeURIComponent(rawCode.replace(/^#/, ''))}`;
link.className = 'btn btn-sm btn-outline-secondary px-3 py-1';

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-eye me-1';
            const label = document.createTextNode('Chi tiết');
            link.append(icon, label);
            tdAction.appendChild(link);

            tr.append(tdCode, tdCustomer, tdDate, tdTotal, tdStatus, tdAction);
            frag.appendChild(tr);
        });

        ordersTbody.appendChild(frag);
    }

    async function loadDashboard() {
        setOrdersMessageRow('Đang tải đơn hàng mới nhất...', false);

        if (!window.apiService || typeof window.apiService.getAdminDashboard !== 'function') {
            setOrdersMessageRow('Không tìm thấy window.apiService.getAdminDashboard().', true);
            return;
        }

        try {
            const res = await window.apiService.getAdminDashboard();
            const apiPayload = (res && typeof res === 'object' && 'ok' in res) ? res.data : res;

            if ((res && 'ok' in res && !res.ok) || !apiPayload || apiPayload.success === false || !apiPayload.data) {
                setOrdersMessageRow((apiPayload && apiPayload.message) || 'Không thể tải dữ liệu dashboard.', true);
                return;
            }

            const d = apiPayload.data;
            if (revenueEl) {
                revenueEl.textContent = d.total_revenue_formatted || formatVnd(d.total_revenue);
            }
            if (totalOrdersEl) {
                totalOrdersEl.textContent = Number(d.total_orders || 0).toLocaleString('vi-VN') + ' đơn';
            }
            if (pendingOrdersEl) {
                pendingOrdersEl.textContent = Number(d.pending_orders || 0).toLocaleString('vi-VN') + ' chờ xác nhận';
            }
            if (shippingOrdersEl) {
                shippingOrdersEl.textContent = Number(d.shipping_orders || 0).toLocaleString('vi-VN') + ' đang giao';
            }
            if (completedOrdersEl) {
                completedOrdersEl.textContent = Number(d.completed_orders || 0).toLocaleString('vi-VN') + ' đã giao';
            }
            if (activeProductsEl) {
                activeProductsEl.textContent = Number(d.active_products || 0).toLocaleString('vi-VN') + ' mẫu hoa';
            }
            if (activeCategoriesEl) {
                activeCategoriesEl.textContent = Number(d.active_categories || 0).toLocaleString('vi-VN') + ' danh mục hoạt động';
            }
            if (totalCustomersEl) {
                totalCustomersEl.textContent = Number(d.total_customers || 0).toLocaleString('vi-VN') + ' thành viên';
            }

            renderRecentOrders(d.recent_orders || []);
        } catch (err) {
            console.error(err);
            setOrdersMessageRow('Lỗi kết nối khi tải dữ liệu dashboard.', true);
        }
    }

    loadDashboard();
});
</script>
@endpush