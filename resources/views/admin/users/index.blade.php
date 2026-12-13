@extends('layouts.admin')

@section('title', 'Quản Lý Khách Hàng - BAFlorist Admin')

@section('page_title', 'Danh Sách Tài Khoản Khách Hàng')

@push('styles')
<style>
    .customer-page-wrap {
        padding: 4px 2px;
    }
    .customer-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 16px;
        margin-bottom: 18px;
        padding-bottom: 14px;
        border-bottom: 1px solid rgba(92, 13, 15, 0.08);
    }
    .customer-filter-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .customer-filter-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #4b5563 !important;
        white-space: nowrap;
        margin: 0;
    }
    .customer-search-input,
    .customer-date-input {
        min-height: 36px !important;
        height: 36px !important;
        padding-top: 6px !important;
        padding-bottom: 6px !important;
        font-size: 0.82rem !important;
        line-height: 1.3 !important;
        background-color: #ffffff !important;
        border: 1px solid rgba(92, 13, 15, 0.18) !important;
        color: #1f2937 !important;
        box-shadow: none !important;
    }
    .customer-search-input {
        width: 230px;
        padding-left: 34px !important;
        padding-right: 12px !important;
    }
    .customer-date-input {
        width: 148px;
        padding-left: 10px !important;
        padding-right: 10px !important;
    }
    .customer-date-input:focus,
    .customer-search-input:focus {
        background-color: #ffffff !important;
        border-color: #7b1113 !important;
        box-shadow: 0 0 0 0.15rem rgba(123, 17, 19, 0.12) !important;
    }
    .customer-filter-btn {
        font-size: 0.78rem;
        padding: 0.36rem 0.85rem;
        line-height: 1.25;
        background-color: #ffffff;
        color: #3f3a36;
        border: 1px solid rgba(92, 13, 15, 0.18);
        transition: all 0.15s ease;
    }
    .customer-filter-btn:hover {
        background-color: rgba(92, 13, 15, 0.06);
        color: #5c0d0f;
        border-color: rgba(92, 13, 15, 0.35);
    }
    .customer-filter-btn.active,
    .customer-filter-btn.primary-submit {
        background-color: #5c0d0f !important;
        border-color: #5c0d0f !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(92, 13, 15, 0.18);
    }
    .customer-filter-btn.primary-submit:hover {
        background-color: #7b1113 !important;
        border-color: #7b1113 !important;
        color: #ffffff !important;
    }
    .customer-table thead th {
        padding: 13px 14px !important;
        white-space: nowrap;
    }
    .customer-table tbody td {
        padding: 14px 14px !important;
        vertical-align: middle;
    }
    .customer-action-btn {
        font-size: 0.76rem;
        padding: 0.28rem 0.72rem;
        line-height: 1.25;
        border-radius: 999px;
        font-weight: 600;
        background-color: #ffffff;
        color: #3f3a36;
        border: 1px solid rgba(92, 13, 15, 0.18);
        transition: all 0.15s ease;
    }
    .customer-action-btn:hover {
        background-color: rgba(92, 13, 15, 0.06);
        color: #5c0d0f;
        border-color: rgba(92, 13, 15, 0.35);
    }
    .customer-action-btn.primary {
        background-color: #5c0d0f;
        color: #ffffff;
        border-color: #5c0d0f;
    }
    .customer-action-btn.primary:hover {
        background-color: #7b1113;
        color: #ffffff;
    }
    .customer-orders-table thead th {
        padding: 11px 12px !important;
        white-space: nowrap;
    }
    .customer-orders-table tbody td {
        padding: 12px 12px !important;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
<div class="customer-page-wrap">
    <!-- Tìm kiếm & lọc theo ngày đăng ký -->
    <div class="customer-toolbar">
        <div class="customer-filter-group">
            <div class="position-relative d-flex align-items-center">
                <i class="fa-solid fa-magnifying-glass text-muted position-absolute" style="left: 12px; font-size: 0.78rem; pointer-events: none;"></i>
                <input type="text"
                       id="customer-search-input"
                       class="form-control rounded-pill customer-search-input"
                       placeholder="Tên, email hoặc SĐT...">
            </div>

            <span class="customer-filter-label ms-1">Từ ngày:</span>
            <input type="date" id="customer-date-from" class="form-control rounded-pill customer-date-input">

            <span class="customer-filter-label">Đến:</span>
            <input type="date" id="customer-date-to" class="form-control rounded-pill customer-date-input">

            <button type="button" id="customer-filter-btn" class="btn rounded-pill fw-semibold customer-filter-btn primary-submit">
                <i class="fa-solid fa-filter me-1"></i> Lọc
            </button>
            <button type="button" id="customer-reset-btn" class="btn rounded-pill fw-semibold customer-filter-btn">
                <i class="fa-solid fa-rotate-left me-1"></i> Đặt lại
            </button>
        </div>

        <div class="small text-muted fw-medium" id="customers-total-label" style="font-size: 0.8rem;">Đang cập nhật...</div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 customer-table">
            <thead>
                <tr class="small border-bottom text-uppercase">
                    <th style="color: #5c0d0f !important; width: 76px;">ID</th>
                    <th style="color: #5c0d0f !important;">HỌ VÀ TÊN</th>
                    <th style="color: #5c0d0f !important;">EMAIL / SĐT</th>
                    <th style="color: #5c0d0f !important;">NGÀY ĐĂNG KÝ</th>
                    <th style="color: #5c0d0f !important;">ĐƠN ĐẶT</th>
                    <th style="color: #5c0d0f !important; text-align: right;">THAO TÁC</th>
                </tr>
            </thead>
            <tbody id="customers-table-body"></tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 pt-2" id="customers-pagination"></div>
</div>

<!-- Modal Chi tiết & Cập nhật khách hàng -->
<div class="modal fade" id="customerDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header pb-3">
                <h5 class="modal-title fw-bold" style="color: #5c0d0f;" id="customer-modal-title">Thông Tin Khách Hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form id="customer-edit-form">
                <div class="modal-body py-3">
                    <input type="hidden" id="edit-customer-id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Họ và tên</label>
                            <input type="text" id="edit-customer-name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" id="edit-customer-email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại</label>
                            <input type="text" id="edit-customer-phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày đăng ký</label>
                            <input type="text" id="detail-customer-created" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Địa chỉ</label>
                            <input type="text" id="edit-customer-address" class="form-control">
                        </div>
                    </div>
                    <div class="text-danger small mt-2" id="customer-form-error"></div>
                </div>
                <div class="modal-footer pt-3">
                    <button type="button" class="btn rounded-pill customer-filter-btn" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" id="save-customer-btn" class="btn rounded-pill customer-filter-btn primary-submit">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Lịch sử đơn hàng -->
<div class="modal fade" id="customerOrdersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header pb-3">
                <h5 class="modal-title fw-bold" style="color: #5c0d0f;" id="customer-orders-title">Lịch Sử Đơn Hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body py-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 customer-orders-table">
                        <thead>
                            <tr class="small text-uppercase border-bottom">
                                <th>Mã đơn</th>
                                <th>Người đặt</th>
                                <th>Ngày đặt</th>
                                <th>Trạng thái đơn</th>
                                <th>Thanh toán</th>
                                <th class="text-end">Tổng tiền</th>
                            </tr>
                        </thead>
                        <tbody id="customer-orders-tbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer pt-3">
                <button type="button" class="btn rounded-pill customer-filter-btn" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('customers-table-body');
    const searchInput = document.getElementById('customer-search-input');
    const dateFromInput = document.getElementById('customer-date-from');
    const dateToInput = document.getElementById('customer-date-to');
    const filterBtn = document.getElementById('customer-filter-btn');
    const resetBtn = document.getElementById('customer-reset-btn');
    const totalLabel = document.getElementById('customers-total-label');
    const paginationBox = document.getElementById('customers-pagination');

    const editForm = document.getElementById('customer-edit-form');
    const editIdInput = document.getElementById('edit-customer-id');
    const editNameInput = document.getElementById('edit-customer-name');
    const editEmailInput = document.getElementById('edit-customer-email');
    const editPhoneInput = document.getElementById('edit-customer-phone');
    const editAddressInput = document.getElementById('edit-customer-address');
    const detailCreatedInput = document.getElementById('detail-customer-created');
    const formErrorEl = document.getElementById('customer-form-error');
    const modalTitleEl = document.getElementById('customer-modal-title');
    const saveCustomerBtn = document.getElementById('save-customer-btn');

    const ordersModalTitleEl = document.getElementById('customer-orders-title');
    const ordersTbody = document.getElementById('customer-orders-tbody');

    const detailModalEl = document.getElementById('customerDetailModal');
    const ordersModalEl = document.getElementById('customerOrdersModal');
    const detailModal = detailModalEl && window.bootstrap ? new window.bootstrap.Modal(detailModalEl) : null;
    const ordersModal = ordersModalEl && window.bootstrap ? new window.bootstrap.Modal(ordersModalEl) : null;

    let currentPage = 1;
    let searchTimer = null;

    function setStatusRow(message, isError) {
        tbody.textContent = '';
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.className = isError ? 'text-center py-5 text-danger' : 'text-center py-5';
        if (!isError) td.style.color = '#4b5563';
        td.textContent = message;
        tr.appendChild(td);
        tbody.appendChild(tr);
    }

    function openDetailModal(customer, readOnly) {
        if (!detailModal) return;
        formErrorEl.textContent = '';
        editIdInput.value = customer.id;
        editNameInput.value = customer.name || '';
        editEmailInput.value = customer.email || '';
        editPhoneInput.value = customer.phone || '';
        editAddressInput.value = customer.address || '';
        detailCreatedInput.value = customer.created_at_formatted || '—';

        editNameInput.disabled = readOnly;
        editEmailInput.disabled = readOnly;
        editPhoneInput.disabled = readOnly;
        editAddressInput.disabled = readOnly;
        saveCustomerBtn.classList.toggle('d-none', readOnly);
        modalTitleEl.textContent = readOnly
            ? 'Chi Tiết Khách Hàng #' + customer.id
            : 'Cập Nhật Khách Hàng #' + customer.id;

        detailModal.show();
    }

    async function openOrdersModal(customer) {
        if (!ordersModal || !window.apiService || typeof window.apiService.getCustomerOrders !== 'function') return;
        ordersModalTitleEl.textContent = 'Lịch Sử Đơn Hàng - ' + (customer.name || ('#' + customer.id));
        ordersTbody.textContent = '';

        const loadingTr = document.createElement('tr');
        const loadingTd = document.createElement('td');
        loadingTd.colSpan = 6;
        loadingTd.className = 'text-center py-4 text-muted';
        loadingTd.textContent = 'Đang tải đơn hàng...';
        loadingTr.appendChild(loadingTd);
        ordersTbody.appendChild(loadingTr);
        ordersModal.show();

        try {
            const res = await window.apiService.getCustomerOrders(customer.id);
            const orders = res && res.data && Array.isArray(res.data.data) ? res.data.data : [];
            ordersTbody.textContent = '';

            if (orders.length === 0) {
                const emptyTr = document.createElement('tr');
                const emptyTd = document.createElement('td');
                emptyTd.colSpan = 6;
                emptyTd.className = 'text-center py-4 text-muted';
                emptyTd.textContent = 'Khách hàng chưa có đơn hàng nào.';
                emptyTr.appendChild(emptyTd);
                ordersTbody.appendChild(emptyTr);
                return;
            }

            const frag = document.createDocumentFragment();
            orders.forEach(function (ord) {
                const tr = document.createElement('tr');

                const tdCode = document.createElement('td');
                const strongCode = document.createElement('strong');
                strongCode.textContent = ord.code;
                tdCode.appendChild(strongCode);

                const tdSender = document.createElement('td');
                tdSender.textContent = ord.sender_name || '—';

                const tdDate = document.createElement('td');
                tdDate.textContent = ord.created_at_formatted;

                const tdStatus = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'badge bg-secondary-subtle text-dark border';
                badge.textContent = ord.status;
                tdStatus.appendChild(badge);

                const tdPayment = document.createElement('td');
                const payBadge = document.createElement('span');
                payBadge.className = 'badge bg-light text-dark border';
                payBadge.textContent = ord.payment_status;
                tdPayment.appendChild(payBadge);

                const tdTotal = document.createElement('td');
                tdTotal.className = 'text-end fw-semibold';
                tdTotal.textContent = ord.total_amount;

                tr.append(tdCode, tdSender, tdDate, tdStatus, tdPayment, tdTotal);
                frag.appendChild(tr);
            });
            ordersTbody.appendChild(frag);
        } catch (err) {
            console.error(err);
            ordersTbody.textContent = '';
            const errTr = document.createElement('tr');
            const errTd = document.createElement('td');
            errTd.colSpan = 6;
            errTd.className = 'text-center py-4 text-danger';
            errTd.textContent = 'Không thể tải lịch sử đơn hàng.';
            errTr.appendChild(errTd);
            ordersTbody.appendChild(errTr);
        }
    }

    function buildCustomerRow(customer) {
        const tr = document.createElement('tr');

        const tdId = document.createElement('td');
        const strongId = document.createElement('strong');
        strongId.style.color = '#1f2937';
        strongId.textContent = '#' + customer.id;
        tdId.appendChild(strongId);

        const tdName = document.createElement('td');
        const strongName = document.createElement('strong');
        strongName.style.color = '#1f2937';
        strongName.textContent = customer.name || '—';
        tdName.appendChild(strongName);

        const tdContact = document.createElement('td');
        tdContact.style.color = '#4b5563';
        if (customer.email) {
            const emailDiv = document.createElement('div');
            emailDiv.textContent = customer.email;
            tdContact.appendChild(emailDiv);
        }
        if (customer.phone) {
            const phoneDiv = document.createElement('div');
            phoneDiv.className = 'small text-muted mt-0.5';
            phoneDiv.textContent = customer.phone;
            tdContact.appendChild(phoneDiv);
        }
        if (!customer.email && !customer.phone) {
            tdContact.textContent = '—';
        }

        const tdDate = document.createElement('td');
        tdDate.style.color = '#4b5563';
        tdDate.textContent = customer.created_at_formatted || '—';

        const tdOrders = document.createElement('td');
        const orderBtn = document.createElement('button');
        orderBtn.type = 'button';
        orderBtn.className = 'customer-action-btn';
        orderBtn.textContent = (customer.orders_count ?? 0) + ' đơn';
        orderBtn.addEventListener('click', function () {
            openOrdersModal(customer);
        });
        tdOrders.appendChild(orderBtn);

        const tdActions = document.createElement('td');
        tdActions.className = 'text-end';
        const actionGroup = document.createElement('div');
        actionGroup.className = 'd-inline-flex gap-2';

        const viewBtn = document.createElement('button');
        viewBtn.type = 'button';
        viewBtn.className = 'customer-action-btn';
        viewBtn.textContent = 'Chi tiết';
        viewBtn.addEventListener('click', function () {
            openDetailModal(customer, true);
        });

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'customer-action-btn primary';
        editBtn.textContent = 'Sửa';
        editBtn.addEventListener('click', function () {
            openDetailModal(customer, false);
        });

        actionGroup.append(viewBtn, editBtn);
        tdActions.appendChild(actionGroup);

        tr.append(tdId, tdName, tdContact, tdDate, tdOrders, tdActions);
        return tr;
    }

    function renderPagination(meta) {
        paginationBox.textContent = '';
        if (!meta || !meta.last_page || meta.last_page <= 1) return;

        const info = document.createElement('span');
        info.className = 'small text-muted';
        info.style.fontSize = '0.78rem';
        info.textContent = 'Trang ' + meta.current_page + ' / ' + meta.last_page;

        const btnGroup = document.createElement('div');
        btnGroup.className = 'd-flex gap-2';

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'btn rounded-pill customer-filter-btn';
        prevBtn.textContent = 'Trước';
        prevBtn.disabled = meta.current_page <= 1;
        prevBtn.addEventListener('click', function () {
            loadCustomers(meta.current_page - 1);
        });

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'btn rounded-pill customer-filter-btn';
        nextBtn.textContent = 'Sau';
        nextBtn.disabled = meta.current_page >= meta.last_page;
        nextBtn.addEventListener('click', function () {
            loadCustomers(meta.current_page + 1);
        });

        btnGroup.append(prevBtn, nextBtn);
        paginationBox.append(info, btnGroup);
    }

    function collectFilters(page) {
        const params = { page: page };
        const keyword = searchInput ? searchInput.value.trim() : '';
        const dateFrom = dateFromInput ? dateFromInput.value : '';
        const dateTo = dateToInput ? dateToInput.value : '';

        if (keyword) params.search = keyword;
        if (dateFrom) params.date_from = dateFrom;
        if (dateTo) params.date_to = dateTo;
        return params;
    }

    async function loadCustomers(page = 1) {
        currentPage = page;
        setStatusRow('Đang tải dữ liệu khách hàng...', false);

        if (!window.apiService || typeof window.apiService.getCustomers !== 'function') {
            setStatusRow('Không tìm thấy window.apiService.getCustomers().', true);
            return;
        }

        try {
            const res = await window.apiService.getCustomers(collectFilters(currentPage));
            const payload = res && res.data ? res.data : {};
            const list = Array.isArray(payload.data) ? payload.data : [];
            const meta = payload.meta || null;

            if (totalLabel && meta && typeof meta.total === 'number') {
                totalLabel.textContent = 'Tổng cộng: ' + meta.total + ' khách hàng';
            }

            tbody.textContent = '';
            if (list.length === 0) {
                setStatusRow('Không tìm thấy khách hàng phù hợp.', false);
                renderPagination(null);
                return;
            }

            const fragment = document.createDocumentFragment();
            list.forEach(function (item) {
                fragment.appendChild(buildCustomerRow(item));
            });
            tbody.appendChild(fragment);
            renderPagination(meta);
        } catch (err) {
            console.error(err);
            setStatusRow('Không thể tải danh sách khách hàng. Vui lòng thử lại.', true);
            renderPagination(null);
        }
    }

    if (editForm) {
        editForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!window.apiService || typeof window.apiService.updateCustomer !== 'function') return;

            formErrorEl.textContent = '';
            const id = editIdInput.value;
            const payload = {
                name: editNameInput.value.trim(),
                email: editEmailInput.value.trim(),
                phone: editPhoneInput.value.trim(),
                address: editAddressInput.value.trim(),
            };

            try {
                await window.apiService.updateCustomer(id, payload);
                if (detailModal) detailModal.hide();
                await loadCustomers(currentPage);
            } catch (err) {
                console.error(err);
                const msg = err && err.response && err.response.data && err.response.data.message
                    ? err.response.data.message
                    : 'Cập nhật thất bại. Kiểm tra lại dữ liệu nhập.';
                formErrorEl.textContent = msg;
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadCustomers(1);
            }, 300);
        });
    }

    if (filterBtn) {
        filterBtn.addEventListener('click', function () {
            loadCustomers(1);
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (dateFromInput) dateFromInput.value = '';
            if (dateToInput) dateToInput.value = '';
            loadCustomers(1);
        });
    }

    loadCustomers(1);
});
</script>
@endpush
@endsection