@extends('layouts.admin')

@section('title', 'Quản Lý Đơn Hàng - BAFlorist Admin')
@section('page_title', 'Danh Sách Đơn Hàng')

@push('styles')
<style>
    #adminToast,
    #adminToast .toast-body,
    #adminToast #toastMessage,
    #adminToast #toastIcon {
        color: #ffffff !important;
    }
    .order-toolbar {
        background: #ffffff;
        border: 1px solid rgba(92, 13, 15, 0.12);
        border-radius: 16px;
        padding: 14px 16px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .order-filter-group {
        background-color: #faf8f6;
        border: 1px solid rgba(92, 13, 15, 0.07);
        border-radius: 12px;
        padding: 8px 12px;
    }
    .order-filter-label {
        font-size: 0.72rem;
        color: #5c0d0f;
        font-weight: 700;
        white-space: nowrap;
    }
    .order-filter-btn {
        font-size: 0.7rem;
        padding: 0.24rem 0.65rem;
        line-height: 1.25;
        background-color: #ffffff;
        color: #3f3a36;
        border: 1px solid rgba(92, 13, 15, 0.15);
        transition: all 0.15s ease;
    }
    .order-filter-btn:hover:not(:disabled) {
        background-color: rgba(92, 13, 15, 0.06);
        color: #5c0d0f;
        border-color: rgba(92, 13, 15, 0.32);
    }
    .order-filter-btn.active {
        background-color: #7b1113 !important;
        border-color: #7b1113 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(123, 17, 19, 0.22);
    }
    .order-control-input {
        height: 30px !important;
        min-height: 30px !important;
        font-size: 0.73rem !important;
        padding-top: 2px !important;
        padding-bottom: 2px !important;
        background-color: #faf8f6;
        border: 1px solid rgba(92, 13, 15, 0.16);
        color: #292321;
    }
    .order-search-input {
        padding-left: 28px !important;
        padding-right: 10px !important;
    }
    #orderCodeSearchInput.order-search-input {
        width: 190px;
    }
    #customerSearchInput.order-search-input {
        width: 190px;
    }
    .order-date-input {
        width: 126px;
        padding-left: 10px !important;
        padding-right: 8px !important;
    }
    .order-control-input:focus {
        background-color: #ffffff;
        border-color: #7b1113;
        box-shadow: 0 0 0 0.14rem rgba(123, 17, 19, 0.12);
    }
    .order-table-card {
        background: #ffffff;
        border: 1px solid rgba(92, 13, 15, 0.12);
        border-radius: 16px;
        padding: 14px 16px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .order-table thead th {
        font-size: 0.7rem;
        letter-spacing: 0.04em;
        color: #5c0d0f !important;
        background-color: #faf7f5 !important;
        padding: 12px 12px !important;
        border-bottom: 1px solid rgba(92, 13, 15, 0.12) !important;
        white-space: nowrap;
    }
    .order-table thead th:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }
    .order-table thead th:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }
    .order-table tbody td {
        padding: 11px 12px !important;
        vertical-align: middle;
        border-bottom-color: #f1efec;
    }
    .order-table tbody tr:hover {
        background-color: #fcf9f8;
    }
    .order-status-select {
        min-width: 152px;
        font-size: 0.74rem;
        padding-top: 0.28rem;
        padding-bottom: 0.28rem;
        cursor: pointer;
    }
    .order-status-select:disabled,
    .order-status-select.is-locked {
        opacity: 0.62;
        filter: saturate(0.65) brightness(1.06);
        cursor: not-allowed;
        background-image: none;
        padding-right: 0.9rem !important;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.25) !important;
    }
</style>
@endpush

@section('content')
<!-- Toast thông báo góc phải -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="adminToast" class="toast align-items-center text-white shadow-lg rounded-pill px-3 py-2" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: #10b981; border: 1px solid rgba(255, 255, 255, 0.25); display: none;">
        <div class="d-flex align-items-center">
            <div class="toast-body fw-semibold small">
                <i id="toastIcon" class="fa-solid fa-circle-check me-2"></i>
                <span id="toastMessage">Cập nhật thành công!</span>
            </div>
        </div>
    </div>
</div>

<!-- Khung bộ lọc & tìm kiếm -->
<div class="order-toolbar mb-3 d-flex flex-column gap-2.5">
    <!-- Hàng 1: Trạng thái đơn hàng & Thanh toán -->
    <div class="row g-2">
        <div class="col-xl-7">
            <div class="order-filter-group d-flex align-items-center gap-1.5 flex-wrap h-100">
                <span class="order-filter-label me-1">
                    <i class="fa-solid fa-tags me-1"></i>Trạng thái đơn:
                </span>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="" onclick="selectStatus('')">Tất cả</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="pending" onclick="selectStatus('pending')">Chờ xác nhận</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="processing" onclick="selectStatus('processing')">Đang cắm hoa</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="shipping" onclick="selectStatus('shipping')">Đang giao</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="completed" onclick="selectStatus('completed')">Hoàn thành</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn status-filter-btn" data-status="cancelled" onclick="selectStatus('cancelled')">Đã hủy</button>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="order-filter-group d-flex align-items-center gap-1.5 flex-wrap h-100">
                <span class="order-filter-label me-1">
                    <i class="fa-solid fa-building-columns me-1"></i>Thanh toán:
                </span>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn payment-filter-btn" data-payment-status="" onclick="selectPaymentStatus('')">Tất cả</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn payment-filter-btn" data-payment-status="paid" onclick="selectPaymentStatus('paid')">Đã thanh toán</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn payment-filter-btn" data-payment-status="unpaid" onclick="selectPaymentStatus('unpaid')">Chưa thanh toán</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn payment-filter-btn" data-payment-status="failed" onclick="selectPaymentStatus('failed')">Thất bại</button>
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn payment-filter-btn" data-payment-status="refunded" onclick="selectPaymentStatus('refunded')">Đã hoàn tiền</button>
            </div>
        </div>
    </div>

    <!-- Hàng 2: Thời gian -->
    <div class="order-filter-group d-flex align-items-center gap-1.5 flex-wrap">
        <span class="order-filter-label me-1">
            <i class="fa-regular fa-clock me-1"></i>Thời gian:
        </span>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="" onclick="selectTimePeriod('')">Tất cả</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="today" onclick="selectTimePeriod('today')">Hôm nay</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="yesterday" onclick="selectTimePeriod('yesterday')">Hôm qua</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="7days" onclick="selectTimePeriod('7days')">7 ngày</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="30days" onclick="selectTimePeriod('30days')">30 ngày</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="this_month" onclick="selectTimePeriod('this_month')">Tháng này</button>
        <button type="button" class="btn rounded-pill fw-semibold order-filter-btn time-filter-btn" data-period="this_year" onclick="selectTimePeriod('this_year')">Năm nay</button>
    </div>

    <!-- Hàng 3: Tìm kiếm & Ngày cụ thể -->
    <div class="order-filter-group d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-1.5 flex-wrap">
            <div class="position-relative d-flex align-items-center">
                <i class="fa-solid fa-barcode text-muted position-absolute" style="left: 10px; font-size: 0.68rem; pointer-events: none;"></i>
                <input type="text"
                       id="orderCodeSearchInput"
                       class="form-control rounded-pill order-control-input order-search-input"
                       placeholder="Mã đơn (BAF-...)"
                       oninput="onOrderCodeSearchInput(this.value)">
            </div>

            <div class="position-relative d-flex align-items-center">
                <i class="fa-solid fa-magnifying-glass text-muted position-absolute" style="left: 10px; font-size: 0.68rem; pointer-events: none;"></i>
                <input type="text"
                       id="customerSearchInput"
                       class="form-control rounded-pill order-control-input order-search-input"
                       placeholder="Tên / SĐT..."
                       oninput="onCustomerSearchInput(this.value)">
            </div>

        </div>

        <div class="d-flex align-items-center gap-1.5 flex-wrap">
            <span class="order-filter-label">Ngày:</span>
            <input type="date" id="filterDateInput" class="form-control rounded-pill order-control-input order-date-input" onchange="selectExactDate(this.value)">

            <button type="button" class="btn rounded-pill fw-semibold order-filter-btn" onclick="resetFilters()">
                <i class="fa-solid fa-rotate-left me-1"></i>Xóa lọc
            </button>
        </div>
    </div>
</div>

<!-- Khung bảng danh sách đơn hàng -->
<div class="order-table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 order-table">
            <thead>
                <tr class="text-uppercase">
                    <th>MÃ ĐƠN</th>
                    <th>NGƯỜI ĐẶT</th>
                    <th>THỜI GIAN GIAO</th>
                    <th>TỔNG TIỀN</th>
                    <th>THANH TOÁN</th>
                    <th>TRẠNG THÁI ĐƠN</th>
                    <th class="text-end">THAO TÁC</th>
                </tr>
            </thead>
            <tbody id="adminOrdersTableBody">
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted small">
                        <i class="fa-solid fa-spinner fa-spin me-2"></i>Đang tải danh sách đơn hàng...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div id="adminOrdersPagination" class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 pt-2 border-top small text-muted"></div>
</div>
@endsection

@push('scripts')
<script>
    const STATUS_COLORS = {
        pending: '#f59e0b',
        processing: '#3b82f6',
        shipping: '#8b5cf6',
        completed: '#10b981',
        cancelled: '#ef4444'
    };

    const PAYMENT_BADGES = {
        paid: { label: 'Đã thanh toán', cls: 'bg-success-subtle text-success border border-success-subtle' },
        unpaid: { label: 'Chưa thanh toán', cls: 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' },
        failed: { label: 'Thất bại', cls: 'bg-danger-subtle text-danger border border-danger-subtle' },
        refunded: { label: 'Đã hoàn tiền', cls: 'bg-secondary-subtle text-secondary border border-secondary-subtle' }
    };

    const filterState = {
        status: '',
        paymentStatus: '',
        orderCode: '',
        period: '',
        exactDate: '',
        search: '',
        page: 1
    };

    let paginationMeta = {
        current_page: 1,
        last_page: 1,
        total: 0
    };

    let searchDebounceTimer = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getApiService() {
        if (!window.apiService) {
            throw new Error('window.apiService chưa được khởi tạo.');
        }
        return window.apiService;
    }

    let toastTimer = null;
    let isUpdatingOrderStatus = false;

function showAdminToast(msg, type = 'success') {
        const toast = document.getElementById('adminToast');
        const icon = document.getElementById('toastIcon');
        const messageEl = document.getElementById('toastMessage');

        const isError = type === 'error';
        toast.style.backgroundColor = isError ? '#7b1113' : '#10b981';
        toast.style.borderColor = isError ? 'rgba(92, 13, 15, 0.45)' : 'rgba(255, 255, 255, 0.25)';

        if (icon) {
            icon.className = isError
                ? 'fa-solid fa-circle-exclamation me-2'
                : 'fa-solid fa-circle-check me-2';
        }

        messageEl.innerText = msg;
        toast.style.display = 'block';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.style.display = 'none';
        }, 3500);
    }

    function syncButtonGroup(selector, attrName, activeValue) {
        document.querySelectorAll(selector).forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute(attrName) === activeValue);
        });
    }

    function syncAllFilterButtons() {
        syncButtonGroup('.status-filter-btn', 'data-status', filterState.status);
        syncButtonGroup('.payment-filter-btn', 'data-payment-status', filterState.paymentStatus);
        syncButtonGroup('.time-filter-btn', 'data-period', filterState.exactDate ? '__none__' : filterState.period);
    }

    window.selectStatus = function(status) {
        filterState.status = status;
        filterState.page = 1;
        syncAllFilterButtons();
        loadAdminOrders();
    };

    window.selectPaymentStatus = function(paymentStatus) {
        filterState.paymentStatus = paymentStatus;
        filterState.page = 1;
        syncAllFilterButtons();
        loadAdminOrders();
    };

    window.selectTimePeriod = function(period) {
        filterState.period = period;
        filterState.exactDate = '';
        filterState.page = 1;

        const dateInput = document.getElementById('filterDateInput');
        if (dateInput) dateInput.value = '';

        syncAllFilterButtons();
        loadAdminOrders();
    };

    window.selectExactDate = function(dateVal) {
        filterState.exactDate = dateVal || '';
        filterState.period = '';
        filterState.page = 1;

        syncAllFilterButtons();
        loadAdminOrders();
    };

    window.onOrderCodeSearchInput = function(value) {
        filterState.orderCode = (value || '').trim().replace(/^#+/, '');
        filterState.page = 1;
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            loadAdminOrders();
        }, 250);
    };

    window.onCustomerSearchInput = function(value) {
        filterState.search = (value || '').trim();
        filterState.page = 1;
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            loadAdminOrders();
        }, 250);
    };

    window.goToOrderPage = function(page) {
        if (page < 1 || page > paginationMeta.last_page || page === filterState.page) return;
        filterState.page = page;
        loadAdminOrders();
    };

    window.resetFilters = function() {
        filterState.status = '';
        filterState.paymentStatus = '';
        filterState.orderCode = '';
        filterState.period = '';
        filterState.exactDate = '';
        filterState.search = '';
        filterState.page = 1;

        const codeInput = document.getElementById('orderCodeSearchInput');
        const dateInput = document.getElementById('filterDateInput');
        const searchInput = document.getElementById('customerSearchInput');
        if (codeInput) codeInput.value = '';
        if (dateInput) dateInput.value = '';
        if (searchInput) searchInput.value = '';

        syncAllFilterButtons();
        loadAdminOrders();
    };

    function formatDeliveryTime(order) {
        if (order.delivery_time) {
            const parsed = new Date(order.delivery_time);
            if (!Number.isNaN(parsed.getTime())) {
                return parsed.toLocaleString('vi-VN', {
                    day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
                });
            }
        }
        if (order.note) {
            const matchNote = order.note.match(/Lịch giao:\s*([^|]+)/i);
            if (matchNote) return matchNote[1].trim();
            return order.note.length > 30 ? order.note.substring(0, 30) + '...' : order.note;
        }
        return 'Giao ngay theo yêu cầu';
    }

    function renderPagination() {
        const container = document.getElementById('adminOrdersPagination');
        if (!container) return;

        const { current_page, last_page, total } = paginationMeta;
        if (!total || last_page <= 1) {
            container.innerHTML = `<span>Tổng: <strong>${total || 0}</strong> đơn hàng</span>`;
            return;
        }

        let pagesHtml = '';
        const startPage = Math.max(1, current_page - 2);
        const endPage = Math.min(last_page, current_page + 2);

        for (let p = startPage; p <= endPage; p++) {
            pagesHtml += `
                <button type="button"
                        class="btn rounded-pill fw-semibold order-filter-btn ${p === current_page ? 'active' : ''}"
                        onclick="goToOrderPage(${p})">${p}</button>
            `;
        }

        container.innerHTML = `
            <span>Trang <strong>${current_page}</strong> / <strong>${last_page}</strong> (Tổng <strong>${total}</strong> đơn hàng)</span>
            <div class="d-flex align-items-center gap-1 flex-wrap">
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn" ${current_page <= 1 ? 'disabled' : ''} onclick="goToOrderPage(${current_page - 1})">
                    <i class="fa-solid fa-chevron-left"></i> Trước
                </button>
                ${pagesHtml}
                <button type="button" class="btn rounded-pill fw-semibold order-filter-btn" ${current_page >= last_page ? 'disabled' : ''} onclick="goToOrderPage(${current_page + 1})">
                    Sau <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>
        `;
    }

    function renderOrdersTable(orders) {
        const tbody = document.getElementById('adminOrdersTableBody');

        if (!orders || orders.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted small">Không có đơn hàng nào khớp với bộ lọc hiện tại.</td></tr>`;
            renderPagination();
            return;
        }

        tbody.innerHTML = orders.map(order => {
            // const senderName = escapeHtml(order.sender_name || (order.user ? order.user.name : 'Khách vãng lai'));
const isTerminalStatus = order.order_status === 'cancelled' || order.order_status === 'completed';
const senderName = escapeHtml(
    order.sender_name
    || (order.user ? order.user.name : '')
    || 'Khách hàng'
);        
    const senderPhone = escapeHtml(order.sender_phone || order.phone || (order.user ? order.user.phone : ''));
            const senderEmail = escapeHtml(order.email || (order.user ? order.user.email : ''));
            const deliveryTime = escapeHtml(formatDeliveryTime(order));
            const totalPrice = Number(order.total_price || 0).toLocaleString('vi-VN') + ' đ';
            const currentBg = STATUS_COLORS[order.order_status] || '#6b7280';
            const payInfo = PAYMENT_BADGES[order.payment_status] || {
                label: order.payment_status || 'unpaid',
                cls: 'bg-secondary-subtle text-secondary'
            };

            return `
                <tr>
                    <td><strong class="text-dark">#${escapeHtml(order.order_code)}</strong></td>
                    <td>
                        <div class="d-flex align-items-center flex-wrap">
                            <span class="fw-semibold text-dark">${senderName}</span>
                        </div>
                        ${senderPhone ? `<div class="text-muted" style="font-size: 0.73rem;">${senderPhone}</div>` : ''}
                        ${senderEmail ? `<div class="text-muted" style="font-size: 0.7rem;">${senderEmail}</div>` : ''}
                    </td>
                    <td><span class="text-muted small fw-medium">${deliveryTime}</span></td>
                    <td><span class="price-number fw-bold text-dark">${totalPrice}</span></td>
                    <td>
                        <span class="badge rounded-pill px-2.5 py-1 ${payInfo.cls}" style="font-size: 0.7rem;">
                            ${escapeHtml(payInfo.label)}
                        </span>
                        ${order.payment_review_required ? `<div class="mt-1"><span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 0.65rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i>Cần đối soát</span></div>` : ''}
                    </td>
                    <td>

                    
                    <select class="form-select form-select-sm text-white fw-semibold rounded-pill px-3 shadow-none border-0 order-status-select ${isTerminalStatus ? 'is-locked' : ''}"
        data-prev-status="${escapeHtml(order.order_status)}"
        style="background-color: ${currentBg};"
        title="${isTerminalStatus ? 'Trạng thái kết thúc, không thể chuyển tiếp' : 'Đổi trạng thái đơn hàng'}"
        ${isTerminalStatus ? 'disabled' : ''}
        onchange="changeOrderStatusInline(${Number(order.id)}, this)">

                            <option value="pending" ${order.order_status === 'pending' ? 'selected' : ''} style="background: #fff; color: #000;">Chờ xác nhận</option>
                            <option value="processing" ${order.order_status === 'processing' ? 'selected' : ''} style="background: #fff; color: #000;">Đang cắm hoa</option>
                            <option value="shipping" ${order.order_status === 'shipping' ? 'selected' : ''} style="background: #fff; color: #000;">Đang giao hàng</option>
                            <option value="completed" ${order.order_status === 'completed' ? 'selected' : ''} style="background: #fff; color: #000;">Đã giao thành công</option>
                            <option value="cancelled" ${order.order_status === 'cancelled' ? 'selected' : ''} style="background: #fff; color: #000;">Đã hủy đơn</option>
                        </select>
                    </td>
                    <td class="text-end">
                        <a href="/admin/orders/${Number(order.id)}" class="btn btn-sm btn-outline-primary px-3 fw-semibold rounded-pill shadow-sm">
                            <i class="fa-solid fa-eye me-1"></i>Xem
                        </a>
                    </td>
                </tr>
            `;
        }).join('');

        renderPagination();
    }

   window.changeOrderStatusInline = async function(orderId, selectElement) {
        const newStatus = selectElement.value;
        const prevStatus = selectElement.dataset.prevStatus || newStatus;

        selectElement.disabled = true;
        isUpdatingOrderStatus = true;

      try {
            const response = await getApiService().updateAdminOrderStatus(orderId, { order_status: newStatus });
            if (response && response.success) {
                selectElement.dataset.prevStatus = newStatus;
                selectElement.style.backgroundColor = STATUS_COLORS[newStatus] || '#6b7280';
                showAdminToast('Cập nhật trạng thái thành công!');
            } else {
                selectElement.value = prevStatus;
                selectElement.style.backgroundColor = STATUS_COLORS[prevStatus] || '#6b7280';
                const rawMsg = (response?.message || '').toLowerCase();
                const friendlyMsg = rawMsg.includes('luồng') || rawMsg.includes('trạng thái')
                    ? 'Trạng thái đơn hàng đã chọn không hợp lệ!'
                    : (response?.message || 'Chưa cập nhật được trạng thái đơn hàng.');
                showAdminToast(friendlyMsg, 'error');
            }
} catch (error) {
            console.error('Lỗi khi đổi trạng thái trực tiếp:', error);
            selectElement.value = prevStatus;
            selectElement.style.backgroundColor = STATUS_COLORS[prevStatus] || '#6b7280';
            showAdminToast('Chưa kết nối được với máy chủ, thử lại sau ít giây.', 'error');
        } finally {
            selectElement.disabled = false;
            isUpdatingOrderStatus = false;
        }
    };
  async function loadAdminOrders({ silent = false } = {}) {
        const tbody = document.getElementById('adminOrdersTableBody');
        if (!silent) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted small"><i class="fa-solid fa-spinner fa-spin me-2"></i>Đang tải dữ liệu đơn hàng...</td></tr>`;
        }

try {
            const response = await getApiService().getAdminOrders(filterState);

            if (response && response.success && response.data) {
                const liveOrders = Array.isArray(response.data.data)
                    ? response.data.data
                    : (Array.isArray(response.data) ? response.data : []);

                paginationMeta = {
                    current_page: Number(response.data.current_page || 1),
                    last_page: Number(response.data.last_page || 1),
                    total: Number(response.data.total ?? liveOrders.length)
                };

                renderOrdersTable(liveOrders);
            } else if (!silent) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger small">Không thể tải dữ liệu đơn hàng từ máy chủ.</td></tr>`;
            }
        } catch (error) {
            console.error('Lỗi khi tải danh sách đơn hàng:', error);
            if (!silent) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger small">Lỗi kết nối hoặc window.apiService chưa sẵn sàng.</td></tr>`;
            }
        }
    }
document.addEventListener('DOMContentLoaded', () => {
        syncAllFilterButtons();
        loadAdminOrders();
        window.setInterval(() => {
            const activeEl = document.activeElement;
            const isEditingSelect = activeEl && activeEl.classList && activeEl.classList.contains('order-status-select');
            if (!isUpdatingOrderStatus && !isEditingSelect) {
                loadAdminOrders({ silent: true });
            }
        }, 10000);
    });
</script>
@endpush