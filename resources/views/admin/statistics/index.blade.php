@extends('layouts.admin')

@section('title', 'Thống Kê & Báo Cáo - BAFlorist Admin')

@section('page_title', 'Báo Cáo Doanh Thu & Bán Hàng')

@push('styles')
<style>
    .stat-filter-select {
        min-height: 28px !important;
        height: 28px !important;
        padding-top: 2px !important;
        padding-bottom: 2px !important;
        padding-left: 10px !important;
        padding-right: 24px !important;
        font-size: 0.72rem !important;
        line-height: 1.2 !important;
        background-color: #ffffff !important;
        border: 1px solid rgba(92, 13, 15, 0.18) !important;
        color: #3f3a36 !important;
        box-shadow: none !important;
        width: auto !important;
    }
    .stat-filter-select:focus {
        border-color: #7b1113 !important;
        box-shadow: 0 0 0 0.12rem rgba(123, 17, 19, 0.14) !important;
    }
    .stat-filter-btn {
        font-size: 0.72rem;
        padding: 0.22rem 0.65rem;
        line-height: 1.25;
        background-color: #ffffff;
        color: #3f3a36;
        border: 1px solid rgba(92, 13, 15, 0.18);
        transition: all 0.15s ease;
    }
    .stat-filter-btn:hover {
        background-color: rgba(92, 13, 15, 0.06);
        color: #5c0d0f;
        border-color: rgba(92, 13, 15, 0.35);
    }
    .top-product-row {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .top-product-row:hover {
        background-color: rgba(123, 17, 19, 0.04) !important;
    }
    .top-product-link {
        color: #292321;
        font-weight: 600;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .top-product-row:hover .top-product-link {
        color: #7b1113;
        text-decoration: underline;
    }
    .product-detail-img {
        width: 100%;
        max-height: 240px;
        object-fit: cover;
        border-radius: 14px;
        border: 1px solid rgba(92, 13, 15, 0.12);
        background-color: #faf8f6;
    }
</style>
@endpush

@section('content')
<!-- Bộ lọc thời gian: Năm & Tháng -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom" style="border-color: rgba(92, 13, 15, 0.08) !important;">
    <div class="d-flex flex-wrap align-items-center gap-1.5">
        <label for="stat-year-select" class="fw-semibold text-muted mb-0" style="font-size: 0.72rem;">Năm:</label>
        <select id="stat-year-select" class="form-select rounded-pill stat-filter-select">
            <option value="2026" selected>2026</option>
        </select>

        <label for="stat-month-select" class="fw-semibold text-muted mb-0 ms-1" style="font-size: 0.72rem;">Tháng:</label>
        <select id="stat-month-select" class="form-select rounded-pill stat-filter-select">
            <option value="" selected>Tất cả</option>
            <option value="1">Tháng 1</option>
            <option value="2">Tháng 2</option>
            <option value="3">Tháng 3</option>
            <option value="4">Tháng 4</option>
            <option value="5">Tháng 5</option>
            <option value="6">Tháng 6</option>
            <option value="7">Tháng 7</option>
            <option value="8">Tháng 8</option>
            <option value="9">Tháng 9</option>
            <option value="10">Tháng 10</option>
            <option value="11">Tháng 11</option>
            <option value="12">Tháng 12</option>
        </select>

        <button type="button" id="stat-reset-btn" class="btn rounded-pill fw-semibold stat-filter-btn ms-0.5">
            <i class="fa-solid fa-rotate-left me-1"></i> Đặt lại
        </button>
    </div>

    <div class="text-muted" id="stat-filter-summary" style="font-size: 0.75rem;">Đang tải dữ liệu...</div>
</div>

<!-- Hàng 1: Biểu đồ doanh thu theo tháng + Thống kê đơn hàng theo trạng thái -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm bg-white p-4 h-100" style="border-radius: 16px;">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                <h6 class="fw-bold mb-0" style="font-family: var(--font-heading); color: #5c0d0f;">Doanh Thu Theo Tháng</h6>
                <div class="text-end">
                    <span class="price-number fw-bold" id="stat-revenue-value">0đ</span>
                    <div class="small text-muted" id="stat-revenue-sub">Cả năm</div>
                </div>
            </div>
            <div class="position-relative" style="min-height: 280px;">
                <canvas id="revenueChartCanvas"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm bg-white p-4 h-100" style="border-radius: 16px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="font-family: var(--font-heading); color: #5c0d0f;">Đơn Hàng Theo Trạng Thái</h6>
                <span class="small text-muted fw-semibold" id="stat-total-orders">0 đơn</span>
            </div>

            <div class="position-relative mb-3" style="height: 190px;">
                <canvas id="orderStatusChartCanvas"></canvas>
            </div>

            <div class="list-group list-group-flush small" id="order-status-list"></div>
        </div>
    </div>
</div>

<!-- Hàng 2: Top 5 sản phẩm bán chạy nhất -->
<div class="card border-0 shadow-sm bg-white p-4" style="border-radius: 16px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0" style="font-family: var(--font-heading); color: #5c0d0f;">Top 5 Sản Phẩm Bán Chạy Nhất</h6>
        <span class="small text-muted" id="top-products-scope">Theo số lượng bán</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="small border-bottom text-uppercase">
                    <th style="color: #5c0d0f !important; width: 64px;">HẠNG</th>
                    <th style="color: #5c0d0f !important;">SẢN PHẨM</th>
                    <th style="color: #5c0d0f !important; text-align: right;">SỐ LƯỢNG BÁN</th>
                    <th style="color: #5c0d0f !important; text-align: right;">DOANH THU SP</th>
                </tr>
            </thead>
            <tbody id="top-products-tbody"></tbody>
        </table>
    </div>
</div>

<!-- Modal thông tin chi tiết sản phẩm -->
<div class="modal fade" id="productInfoModal" tabindex="-1" aria-labelledby="productInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            <div class="modal-header border-bottom-0 pb-2 px-4 pt-4">
                <div>
                    <span class="badge rounded-pill mb-1" style="background-color: rgba(123, 17, 19, 0.1); color: #7b1113;">
                        Thông tin sản phẩm
                    </span>
                    <h5 class="modal-title fw-bold mb-0" id="productInfoModalLabel" style="font-family: var(--font-heading); color: #5c0d0f;">
                        Chi tiết sản phẩm
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body px-4 pb-4 pt-2">
                <div id="prod-modal-loading" class="text-center py-2 text-muted small d-none">
                    <i class="fa-solid fa-spinner fa-spin me-1"></i> Đang tải chi tiết sản phẩm...
                </div>

                <div class="row g-4 align-items-start">
                    <div class="col-md-5">
                        <img id="prod-modal-image" src="" alt="Ảnh sản phẩm" class="product-detail-img d-none">
                        <div id="prod-modal-no-image" class="product-detail-img d-flex flex-column align-items-center justify-content-center text-muted small" style="height: 210px;">
                            <i class="fa-regular fa-image fa-2x mb-2 opacity-50"></i>
                            <span>Chưa có ảnh sản phẩm</span>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span id="prod-modal-category" class="badge bg-light text-dark border">Danh mục: —</span>
                            <span id="prod-modal-status" class="badge bg-success-subtle text-success border border-success-subtle">Đang bán</span>
                        </div>

                        <h5 class="fw-bold mb-2" id="prod-modal-name" style="color: #292321;">—</h5>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="p-2.5 rounded-3" style="background-color: #faf8f6; border: 1px solid rgba(92, 13, 15, 0.08);">
                                    <div class="text-muted" style="font-size: 0.7rem;">Giá niêm yết</div>
                                    <div class="fw-bold price-number" id="prod-modal-price" style="color: #7b1113;">—</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2.5 rounded-3" style="background-color: #faf8f6; border: 1px solid rgba(92, 13, 15, 0.08);">
                                    <div class="text-muted" style="font-size: 0.7rem;">Tồn kho hiện tại</div>
                                    <div class="fw-bold" id="prod-modal-stock" style="color: #292321;">—</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2.5 rounded-3" style="background-color: #faf8f6; border: 1px solid rgba(92, 13, 15, 0.08);">
                                    <div class="text-muted" style="font-size: 0.7rem;">Số lượng đã bán (theo bộ lọc)</div>
                                    <div class="fw-bold" id="prod-modal-sold" style="color: #292321;">0</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2.5 rounded-3" style="background-color: #faf8f6; border: 1px solid rgba(92, 13, 15, 0.08);">
                                    <div class="text-muted" style="font-size: 0.7rem;">Doanh thu (theo bộ lọc)</div>
                                    <div class="fw-bold price-number" id="prod-modal-revenue" style="color: #292321;">0đ</div>
                                </div>
                            </div>
                        </div>

                        <div class="small text-muted mb-2" id="prod-modal-meta"></div>

                        <div>
                            <div class="small fw-semibold mb-1" style="color: #5c0d0f;">Mô tả / Chi tiết</div>
                            <div class="small text-muted" id="prod-modal-details" style="white-space: pre-line; max-height: 120px; overflow-y: auto;">
                                Không có mô tả chi tiết.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-0 justify-content-between">
          <a id="prod-modal-manage-link"
   href="{{ url('/admin/products') }}"
   class="btn btn-sm rounded-pill px-3 fw-semibold"
   style="background-color: #7b1113 !important; color: #ffffff !important;">
    <i class="fa-solid fa-box-open me-1" style="color: #ffffff !important;"></i>
    <span style="color: #ffffff !important;">Mở trang quản lý sản phẩm</span>
</a>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const yearSelect = document.getElementById('stat-year-select');
    const monthSelect = document.getElementById('stat-month-select');
    const resetBtn = document.getElementById('stat-reset-btn');
    const filterSummaryEl = document.getElementById('stat-filter-summary');
    const revenueValueEl = document.getElementById('stat-revenue-value');
    const revenueSubEl = document.getElementById('stat-revenue-sub');
    const totalOrdersEl = document.getElementById('stat-total-orders');
    const orderStatusListEl = document.getElementById('order-status-list');
    const topProductsTbody = document.getElementById('top-products-tbody');
    const topProductsScope = document.getElementById('top-products-scope');

    const revenueCanvas = document.getElementById('revenueChartCanvas');
    const statusCanvas = document.getElementById('orderStatusChartCanvas');

    const modalEl = document.getElementById('productInfoModal');
    const prodModal = modalEl && window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    const prodLoadingEl = document.getElementById('prod-modal-loading');
    const prodImgEl = document.getElementById('prod-modal-image');
    const prodNoImgEl = document.getElementById('prod-modal-no-image');
    const prodCategoryEl = document.getElementById('prod-modal-category');
    const prodStatusEl = document.getElementById('prod-modal-status');
    const prodNameEl = document.getElementById('prod-modal-name');
    const prodPriceEl = document.getElementById('prod-modal-price');
    const prodStockEl = document.getElementById('prod-modal-stock');
    const prodSoldEl = document.getElementById('prod-modal-sold');
    const prodRevenueEl = document.getElementById('prod-modal-revenue');
    const prodMetaEl = document.getElementById('prod-modal-meta');
    const prodDetailsEl = document.getElementById('prod-modal-details');
    const prodManageLinkEl = document.getElementById('prod-modal-manage-link');

    let revenueChart = null;
    let statusChart = null;
    let defaultYear = yearSelect ? (yearSelect.value || '2026') : '2026';

    const STATUS_COLORS = {
        pending: '#f59e0b',
        processing: '#3b82f6',
        shipping: '#8b5cf6',
        completed: '#10b981',
        cancelled: '#ef4444'
    };

    function unwrapApiResult(res) {
        if (!res || typeof res !== 'object') {
            return { ok: false, payload: null };
        }
        if ('ok' in res) {
            return { ok: Boolean(res.ok), payload: res.data ?? null };
        }
        return { ok: res.success !== false, payload: res };
    }

    function callApiServiceMethod(methodNames, ...args) {
        if (!window.apiService) return null;
        for (const fnName of methodNames) {
            if (typeof window.apiService[fnName] === 'function') {
                return window.apiService[fnName](...args);
            }
        }
        return null;
    }

    function formatVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + 'đ';
    }

    function resolveImageUrl(rawPath) {
        if (!rawPath) return '';
        const str = String(rawPath).trim();
        if (!str) return '';
        if (/^https?:\/\//i.test(str)) return str;
        if (str.startsWith('/')) return str;
        if (str.startsWith('storage/')) return '/' + str;
        return '/storage/images/' + str;
    }

    function fillProductModal(statItem, apiProduct) {
        const merged = Object.assign({}, statItem || {}, apiProduct || {});
        const name = merged.name || merged.product_name || 'Sản phẩm';

        if (prodNameEl) prodNameEl.textContent = name;
        if (prodSoldEl) prodSoldEl.textContent = Number(statItem?.sold_qty ?? 0).toLocaleString('vi-VN');
        if (prodRevenueEl) prodRevenueEl.textContent = formatVnd(statItem?.revenue ?? 0);

        if (prodPriceEl) {
            prodPriceEl.textContent = (merged.price !== undefined && merged.price !== null && merged.price !== '')
                ? formatVnd(merged.price)
                : '—';
        }

        if (prodStockEl) {
            prodStockEl.textContent = (merged.stock_quantity !== undefined && merged.stock_quantity !== null)
                ? Number(merged.stock_quantity).toLocaleString('vi-VN') + ' sp'
                : '—';
        }

        const catName = apiProduct?.category?.name || merged.category_name || '';
        if (prodCategoryEl) {
            prodCategoryEl.textContent = 'Danh mục: ' + (catName || 'Chưa phân loại');
        }

        if (prodStatusEl) {
            if (merged.is_active === false || Number(merged.is_active) === 0) {
                prodStatusEl.textContent = 'Ngừng bán';
                prodStatusEl.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle';
            } else {
                prodStatusEl.textContent = 'Đang bán';
                prodStatusEl.className = 'badge bg-success-subtle text-success border border-success-subtle';
            }
        }

        const metaParts = [];
        if (merged.primary_flower) metaParts.push('Hoa chủ đạo: ' + merged.primary_flower);
        if (merged.style) metaParts.push('Phong cách: ' + merged.style);
        if (merged.occasion) metaParts.push('Dịp tặng: ' + merged.occasion);
        if (prodMetaEl) {
            prodMetaEl.textContent = metaParts.join(' • ');
            prodMetaEl.classList.toggle('d-none', metaParts.length === 0);
        }

        if (prodDetailsEl) {
            const desc = merged.details || merged.description || '';
            prodDetailsEl.textContent = desc ? String(desc) : 'Không có mô tả chi tiết.';
        }

        const imgUrl = resolveImageUrl(merged.image || merged.image_path);
        if (prodImgEl && prodNoImgEl) {
            if (imgUrl) {
                prodImgEl.src = imgUrl;
                prodImgEl.alt = name;
                prodImgEl.classList.remove('d-none');
                prodNoImgEl.classList.add('d-none');
            } else {
                prodImgEl.src = '';
                prodImgEl.classList.add('d-none');
                prodNoImgEl.classList.remove('d-none');
            }
        }

        if (prodManageLinkEl) {
            const prodId = merged.id || merged.product_id || '';
            prodManageLinkEl.href = prodId
                ? `{{ url('/admin/products') }}?product_id=${encodeURIComponent(prodId)}`
                : `{{ url('/admin/products') }}`;
        }
    }

    async function openProductModal(prod) {
        fillProductModal(prod, null);
        if (prodModal) {
            prodModal.show();
        }

        const productId = prod.product_id || prod.id;
        if (!productId || !window.apiService) return;

        const requestPromise = callApiServiceMethod(
            ['getAdminProduct', 'getProductDetail', 'getProduct', 'showProduct', 'getAdminProducts'],
            productId
        );
        if (!requestPromise) return;

        if (prodLoadingEl) prodLoadingEl.classList.remove('d-none');
        try {
            const res = await requestPromise;
            const { ok, payload } = unwrapApiResult(res);
            if (!ok || !payload) return;

            let detailObj = payload?.data?.data || payload?.data || payload;
            if (Array.isArray(detailObj)) {
                detailObj = detailObj.find(function (item) {
                    return String(item?.id) === String(productId);
                }) || null;
            }

            if (detailObj && typeof detailObj === 'object' && (detailObj.name || detailObj.id)) {
                fillProductModal(prod, detailObj);
            }
        } catch (err) {
            console.warn('Không tải thêm được chi tiết sản phẩm qua window.apiService:', err);
        } finally {
            if (prodLoadingEl) prodLoadingEl.classList.add('d-none');
        }
    }

    function renderYearOptions(years, activeYear) {
        if (!yearSelect) return;
        const list = Array.isArray(years) && years.length > 0
            ? years
            : [Number(activeYear || defaultYear || 2026)];
        const targetValue = String(activeYear || yearSelect.value || list[0]);

        yearSelect.textContent = '';
        const frag = document.createDocumentFragment();
        list.forEach(function (yr) {
            const opt = document.createElement('option');
            opt.value = String(yr);
            opt.textContent = String(yr);
            if (String(yr) === targetValue) {
                opt.selected = true;
            }
            frag.appendChild(opt);
        });
        yearSelect.appendChild(frag);
    }

    function renderOrderStatusList(statuses) {
        orderStatusListEl.textContent = '';
        if (!Array.isArray(statuses) || statuses.length === 0) return;

        const frag = document.createDocumentFragment();
        statuses.forEach(function (item) {
            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-center py-1.5 border-bottom';

            const left = document.createElement('span');
            left.className = 'd-inline-flex align-items-center gap-2 fw-medium';

            const dot = document.createElement('span');
            dot.style.display = 'inline-block';
            dot.style.width = '9px';
            dot.style.height = '9px';
            dot.style.borderRadius = '50%';
            dot.style.backgroundColor = STATUS_COLORS[item.status] || '#7b1113';

            const nameSpan = document.createElement('span');
            nameSpan.textContent = item.label;

            left.append(dot, nameSpan);

            const countBadge = document.createElement('span');
            countBadge.className = 'badge bg-light text-dark border';
            countBadge.textContent = Number(item.count || 0) + ' đơn';

            row.append(left, countBadge);
            frag.appendChild(row);
        });
        orderStatusListEl.appendChild(frag);
    }

    function renderTopProducts(products) {
        topProductsTbody.textContent = '';
        if (!Array.isArray(products) || products.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'text-center py-4 text-muted small';
            td.textContent = 'Chưa có dữ liệu sản phẩm bán chạy trong khoảng thời gian này.';
            tr.appendChild(td);
            topProductsTbody.appendChild(tr);
            return;
        }

        const frag = document.createDocumentFragment();
        products.forEach(function (prod, idx) {
            const tr = document.createElement('tr');
            tr.className = 'top-product-row';
            tr.title = 'Nhấn để xem thông tin sản phẩm';
            tr.addEventListener('click', function () {
                openProductModal(prod);
            });

            const tdRank = document.createElement('td');
            const rankBadge = document.createElement('span');
            rankBadge.className = idx < 3 ? 'badge' : 'badge bg-light text-dark border';
            if (idx < 3) {
                rankBadge.style.setProperty('background-color', '#7b1113', 'important');
                rankBadge.style.setProperty('color', '#ffffff', 'important');
            }
            rankBadge.textContent = '#' + (idx + 1);
            tdRank.appendChild(rankBadge);

            const tdName = document.createElement('td');
            const prodLink = document.createElement('a');
            prodLink.href = 'javascript:void(0)';
            prodLink.className = 'top-product-link';
            prodLink.textContent = prod.name || 'Sản phẩm';
            tdName.appendChild(prodLink);

            const tdQty = document.createElement('td');
            tdQty.className = 'text-end fw-semibold';
            tdQty.textContent = Number(prod.sold_qty || 0).toLocaleString('vi-VN');

            const tdRev = document.createElement('td');
            tdRev.className = 'text-end price-number fw-bold';
            tdRev.textContent = formatVnd(prod.revenue);

            tr.append(tdRank, tdName, tdQty, tdRev);
            frag.appendChild(tr);
        });
        topProductsTbody.appendChild(frag);
    }

    function renderRevenueChart(labels, values, selectedMonth) {
        if (!revenueCanvas || typeof window.Chart === 'undefined') return;
        if (revenueChart) {
            revenueChart.destroy();
        }

        const bgColors = (values || []).map(function (_, index) {
            if (!selectedMonth) return '#7b1113';
            return (index + 1) === Number(selectedMonth) ? '#5c0d0f' : 'rgba(123, 17, 19, 0.25)';
        });

        revenueChart = new window.Chart(revenueCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Doanh thu (đ)',
                    data: values,
                    backgroundColor: bgColors,
                    hoverBackgroundColor: '#5c0d0f',
                    borderRadius: 8,
                    maxBarThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return formatVnd(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (val) {
                                return Number(val).toLocaleString('vi-VN') + 'đ';
                            }
                        }
                    }
                }
            }
        });
    }

    function renderOrderStatusChart(statuses) {
        if (!statusCanvas || typeof window.Chart === 'undefined') return;
        if (statusChart) {
            statusChart.destroy();
        }

        const labels = statuses.map(function (s) { return s.label; });
        const counts = statuses.map(function (s) { return Number(s.count || 0); });
        const colors = statuses.map(function (s) { return STATUS_COLORS[s.status] || '#7b1113'; });

        statusChart = new window.Chart(statusCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: counts,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    async function loadStatistics() {
        const year = yearSelect ? yearSelect.value : '2026';
        const month = monthSelect ? monthSelect.value : '';

        if (filterSummaryEl) filterSummaryEl.textContent = 'Đang tải dữ liệu...';

        if (!window.apiService || typeof window.apiService.getAdminStatistics !== 'function') {
            if (filterSummaryEl) filterSummaryEl.textContent = 'Không tìm thấy window.apiService.getAdminStatistics().';
            return;
        }

        try {
            const params = { year: year };
            if (month) params.month = month;

            const res = await window.apiService.getAdminStatistics(params);
            const { ok, payload } = unwrapApiResult(res);

            if (!ok || !payload || payload.success === false || !payload.data) {
                if (filterSummaryEl) {
                    filterSummaryEl.textContent = payload?.message || 'Không thể tải dữ liệu thống kê.';
                }
                return;
            }

            const data = payload.data;

            renderYearOptions(data.available_years, data.year || year);

            const rev = data.revenue_by_month || { labels: [], values: [], total_year_revenue: 0, filtered_revenue: 0 };
            const statuses = Array.isArray(data.order_statuses) ? data.order_statuses : [];
            const topProducts = Array.isArray(data.top_products) ? data.top_products : [];
            const activeMonth = data.month || null;

            const scopeLabel = activeMonth
                ? `Tháng ${activeMonth}/${data.year}`
                : `Năm ${data.year}`;

            if (filterSummaryEl) filterSummaryEl.textContent = 'Đang xem: ' + scopeLabel;
            if (topProductsScope) topProductsScope.textContent = 'Phạm vi: ' + scopeLabel;

            if (revenueValueEl) {
                revenueValueEl.textContent = formatVnd(
                    activeMonth ? rev.filtered_revenue : rev.total_year_revenue
                );
            }
            if (revenueSubEl) {
                revenueSubEl.textContent = activeMonth
                    ? `Tháng ${activeMonth} (Tổng năm ${data.year}: ${formatVnd(rev.total_year_revenue)})`
                    : `Tổng cả năm ${data.year}`;
            }
            if (totalOrdersEl) {
                totalOrdersEl.textContent = Number(data.total_orders || 0) + ' đơn';
            }

            renderRevenueChart(rev.labels || [], rev.values || [], activeMonth);
            renderOrderStatusChart(statuses);
            renderOrderStatusList(statuses);
            renderTopProducts(topProducts);
        } catch (err) {
            console.error(err);
            if (filterSummaryEl) filterSummaryEl.textContent = 'Lỗi kết nối khi tải thống kê.';
        }
    }

    if (yearSelect) {
        yearSelect.addEventListener('change', loadStatistics);
    }
    if (monthSelect) {
        monthSelect.addEventListener('change', loadStatistics);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (yearSelect) yearSelect.value = defaultYear;
            if (monthSelect) monthSelect.value = '';
            loadStatistics();
        });
    }

    loadStatistics();
});
</script>
@endpush