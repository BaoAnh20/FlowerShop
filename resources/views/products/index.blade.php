@extends('layouts.app')

@section('title', 'Danh Sách Sản Phẩm - BAFlorist')

@section('content')
<div class="container-fluid px-3 px-md-4 py-4">
    <div class="mb-4">
        <div class="text-center mb-4">
            <h1 class="fw-normal text-dark fs-2 mb-0" style="font-family: var(--font-heading);" id="pageTitle">
                Tất cả sản phẩm hoa
            </h1>
        </div>

        <div class="d-flex align-items-center justify-content-between pt-2 border-bottom pb-3 position-relative">
            <span class="text-secondary small fw-normal" id="productCountText">
                Đang tải số lượng sản phẩm...
            </span>

            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-link text-dark text-decoration-none p-0 d-flex align-items-center gap-2 small fw-normal shadow-none" type="button" onclick="toggleFilterDropdown(event)">
                    <i class="fa-solid fa-sliders fs-6 text-primary-custom"></i> Lọc
                </button>
                <span class="text-black-50">|</span>
                <div class="dropdown">
                    <button class="btn btn-link text-dark text-decoration-none p-0 d-flex align-items-center gap-2 small fw-normal dropdown-toggle shadow-none" type="button" id="sortDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-arrow-down-up-between fs-6 text-primary-custom"></i>
                        <span id="sortButtonLabel">Đề xuất</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-3 p-2 glass-dropdown" aria-labelledby="sortDropdown">
                        <li><a class="dropdown-item rounded-2 py-2 small sort-option" href="#" data-sort="latest" data-label="Mới nhất">Mới nhất</a></li>
                        <li><a class="dropdown-item rounded-2 py-2 small sort-option" href="#" data-sort="price_asc" data-label="Giá: Thấp đến Cao">Giá: Thấp đến Cao</a></li>
                        <li><a class="dropdown-item rounded-2 py-2 small sort-option" href="#" data-sort="price_desc" data-label="Giá: Cao đến Thấp">Giá: Cao đến Thấp</a></li>
                        <li><a class="dropdown-item rounded-2 py-2 small sort-option" href="#" data-sort="popular" data-label="Bán chạy nhất">Bán chạy nhất</a></li>
                    </ul>
                </div>
            </div>

            <!-- Bộ Lọc -->
            <div id="filterDropdownPanel" class="shadow-lg rounded-4 bg-white border p-4" style="display: none; position: absolute; right: 0; top: 45px; width: 460px; z-index: 1050; border-color: rgba(123, 17, 19, 0.12) !important;">
                <form id="filterForm">
                    <div class="row g-4 text-start">
                        <!-- giá -->
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                                <i class="fa-solid fa-tag text-primary-custom small"></i>
                                <h6 class="fw-bold mb-0 fs-6 text-primary-custom" style="font-family: var(--font-heading);">Mức giá</h6>
                            </div>
                            <div class="d-flex flex-column gap-2.5">
                                @foreach(['under_500' => 'Dưới 500k', '500_1000' => '500k - 1 triệu', '1000_1500' => '1tr - 1.5 triệu', '1500_2000' => '1.5tr - 2 triệu', '2000_3000' => '2tr - 3 triệu', 'above_3000' => 'Trên 3 triệu'] as $key => $label)
                                    <div class="form-check custom-checkbox-wrapper mb-1">
                                        <input class="form-check-input custom-checkbox price-range-checkbox" type="checkbox" value="{{ $key }}" id="price-{{ $key }}">
                                        <label class="form-check-label text-secondary small cursor-pointer" for="price-{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Danh mục -->
                        <div class="col-6">
                            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                                <i class="fa-solid fa-spa text-primary-custom small"></i>
                                <h6 class="fw-bold mb-0 fs-6 text-primary-custom" style="font-family: var(--font-heading);">Danh mục</h6>
                            </div>
                            <div class="d-flex flex-column gap-2.5">
                                @php
                                    $categories = [
                                        1 => 'Hoa Sinh Nhật',
                                        2 => 'Hoa Khai Trương',
                                        3 => 'Hoa Hồng',
                                        4 => 'Hộp Hoa Mica',
                                        5 => 'Hoa Tang Lễ'
                                    ];
                                @endphp
                                @foreach($categories as $catId => $catName)
                                    <div class="form-check custom-checkbox-wrapper mb-1">
                                        <input class="form-check-input custom-checkbox category-checkbox" type="checkbox" value="{{ $catId }}" id="cat-{{ $catId }}">
                                        <label class="form-check-label text-secondary small cursor-pointer" for="cat-{{ $catId }}">{{ $catName }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-link text-muted text-decoration-none small hover-burgundy p-0 shadow-none border-0 bg-transparent" onclick="resetFilters()">
                            <i class="fa-solid fa-rotate-left me-1"></i> Xóa bộ lọc
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1.5 small" onclick="closeFilterDropdown()">Đóng</button>
                            <button type="submit" class="btn btn-primary-custom btn-sm rounded-pill px-4 py-1.5 small fw-semibold">Áp dụng</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Thanh tiêu chí bóc được từ câu tìm kiếm -->
    <div id="smartCriteriaBar" class="d-none flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom" style="border-color: rgba(123, 17, 19, 0.12) !important;">
        <div id="smartCriteriaTags" class="d-flex flex-wrap align-items-center gap-2"></div>
        <a href="/products" class="btn btn-link text-muted text-decoration-none px-2 py-1 small hover-burgundy">
            <i class="fa-solid fa-xmark me-1"></i> Xem tất cả sản phẩm
        </a>
    </div>

    <div id="smartResultNotice" class="d-none alert border-0 rounded-4 px-3 py-3 mb-4" style="background-color: rgba(123, 17, 19, 0.06); color: var(--burgundy-primary);">
        <i class="fa-solid fa-wand-magic-sparkles me-2"></i>
        Đây là các mẫu hoa phù hợp với tiêu chí tìm kiếm của bạn
    </div>

    <!-- Khu vực hiển thị sản phẩm phân theo nhóm danh mục -->
    <div id="productsContainer" data-render-url="{{ route('products.cards') }}">
        <div class="text-center py-5">
            <i class="fa-solid fa-spinner fa-spin fs-2 text-primary-custom mb-3"></i>
            <p class="text-muted small">Đang tải danh sách hoa tươi...</p>
        </div>
    </div>
</div>

@push('styles')
<style>
    .custom-checkbox {
        width: 1.15rem;
        height: 1.15rem;
        margin-top: 0.1rem;
        border-color: #d1b5b6;
        cursor: pointer;
    }
    .custom-checkbox:checked {
        background-color: var(--burgundy-primary, #7b1113);
        border-color: var(--burgundy-primary, #7b1113);
    }
    .custom-checkbox:focus {
        box-shadow: 0 0 0 0.25rem rgba(123, 17, 19, 0.15);
        border-color: var(--burgundy-primary, #7b1113);
    }
    .cursor-pointer { cursor: pointer; }
    .hover-burgundy:hover { color: var(--burgundy-primary, #7b1113) !important; }
</style>
@endpush

@push('scripts')
<script>
let currentSort = '';
let useUngroupedGrid = false;

document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const smartQuery = (urlParams.get('smart_query') || '').trim();
    const searchKeyword = (urlParams.get('search') || '').trim();
    const categoryId = urlParams.get('category_id') || '';

    if (smartQuery) {
        const navInput = document.getElementById('navbarSearchInput');
        if (navInput) navInput.value = smartQuery;
        runSmartSearch(smartQuery);
    } else {
        let initialParams = {};

        if (searchKeyword) {
            document.getElementById('pageTitle').innerText = `Kết quả tìm kiếm cho "${searchKeyword}"`;
            initialParams.search = searchKeyword;
            useUngroupedGrid = true;
        }

        if (categoryId) {
            initialParams.category_id = categoryId;
            useUngroupedGrid = true;
            const targetCheckbox = document.getElementById(`cat-${categoryId}`);
            if (targetCheckbox) {
                targetCheckbox.checked = true;
            }
        }

        fetchProducts(initialParams);
    }

    window.addEventListener('baflorist:smart-search', function(e) {
        const q = (e.detail?.query || '').trim();
        if (q) {
            const navInput = document.getElementById('navbarSearchInput');
            if (navInput) navInput.value = q;
            runSmartSearch(q);
        }
    });

    document.getElementById('filterForm').addEventListener('submit', function(e) {
        e.preventDefault();
        renderSmartCriteriaBar(null);
        useUngroupedGrid = true;
        loadFilteredAndSortedProducts();
        closeFilterDropdown();
    });

    document.querySelectorAll('.sort-option').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            currentSort = this.getAttribute('data-sort');
            const labelText = this.getAttribute('data-label');
            document.getElementById('sortButtonLabel').innerText = labelText;
            useUngroupedGrid = true;
            loadFilteredAndSortedProducts();
        });
    });
});

function waitForApiService(timeoutMs = 3000) {
    return new Promise((resolve) => {
        if (window.apiService && typeof window.apiService.getRecommendations === 'function') {
            return resolve(true);
        }
        const start = Date.now();
        const timer = setInterval(() => {
            if (window.apiService && typeof window.apiService.getRecommendations === 'function') {
                clearInterval(timer);
                resolve(true);
            } else if (Date.now() - start >= timeoutMs) {
                clearInterval(timer);
                resolve(false);
            }
        }, 50);
    });
}

function renderSmartResultNotice(show) {
    const notice = document.getElementById('smartResultNotice');
    if (!notice) return;

    notice.classList.toggle('d-none', !show);
    notice.classList.toggle('d-flex', show);
}

function renderSmartCriteriaBar(criteria) {
    const bar = document.getElementById('smartCriteriaBar');
    const tagsEl = document.getElementById('smartCriteriaTags');
    if (!bar || !tagsEl) return;

    const tags = [];
    if (criteria?.occasion) tags.push(`Dịp: ${criteria.occasion}`);
    if (criteria?.style) tags.push(`Kiểu: ${criteria.style}`);
    if (criteria?.primary_flower) tags.push(`Hoa chính: ${criteria.primary_flower}`);
    if (criteria?.max_price) tags.push(`Ngân sách ≤ ${Number(criteria.max_price).toLocaleString('vi-VN')} đ`);
    if (Array.isArray(criteria?.visual_attributes)) {
        criteria.visual_attributes.forEach((attribute) => {
            if (attribute) tags.push(`Chi tiết: ${attribute}`);
        });
    }

    if (tags.length === 0) {
        bar.classList.add('d-none');
        bar.classList.remove('d-flex');
        tagsEl.innerHTML = '';
        return;
    }

    tagsEl.innerHTML =
        '<span class="text-secondary fw-medium me-1" style="font-size: 0.95rem;">Tiêu chí phù hợp:</span>' +
        tags.map((t) =>
            `<span class="badge rounded-pill bg-white text-dark fw-medium px-3 py-2" style="font-size: 0.92rem; border: 1px solid rgba(123, 17, 19, 0.22);">${t}</span>`
        ).join('');

    bar.classList.remove('d-none');
    bar.classList.add('d-flex');
}

async function renderGroupedProducts(products, groupByCategory = true) {
    const container = document.getElementById('productsContainer');
    const countText = document.getElementById('productCountText');
    countText.innerText = `${products.length} sản phẩm`;

    if (products.length > 0) {
        container.innerHTML = await window.renderProductCards(container, products, { groupByCategory });
        if (!groupByCategory) {
            products.forEach((product) => {
                if (!product.reason) return;
                const card = container.querySelector(`[data-product-id="${String(product.id).replace(/[^0-9]/g, '')}"]`);
                if (!card) return;

                const reason = document.createElement('p');
                reason.className = 'small text-secondary mt-2 mb-0';
                reason.style.lineHeight = '1.45';
                reason.innerHTML = '<i class="fa-solid fa-circle-check me-1 text-primary-custom"></i>';
                reason.append(document.createTextNode(product.reason));
                card.appendChild(reason);
            });
        }
    } else {
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="fa-solid fa-spa fs-1 text-primary-custom mb-3 opacity-50"></i>
                <p class="text-secondary mb-0">Không tìm thấy mẫu hoa nào phù hợp với lựa chọn của bạn!</p>
            </div>
        `;
    }
}

async function runSmartSearch(query) {
    const container = document.getElementById('productsContainer');
    const countText = document.getElementById('productCountText');
    const pageTitle = document.getElementById('pageTitle');

    if (pageTitle) {
        pageTitle.innerText = `Gợi ý hoa cho "${query}"`;
    }
    renderSmartCriteriaBar(null);
    renderSmartResultNotice(false);

    container.innerHTML = `
        <div class="text-center py-5">
            <i class="fa-solid fa-spinner fa-spin fs-2 text-primary-custom mb-3"></i>
            <p class="text-muted small">Đang phân tích yêu cầu và tìm mẫu hoa phù hợp...</p>
        </div>
    `;

    try {
        const ready = await waitForApiService(3000);
        if (!ready) {
            throw new Error('Dịch vụ gợi ý sản phẩm chưa sẵn sàng.');
        }

        const result = await window.apiService.getRecommendations({ query });
        if (!result.ok) {
            throw new Error(result.data?.message || 'Không lấy được danh sách sản phẩm gợi ý.');
        }

        const res = result.data;
        renderSmartCriteriaBar(res.criteria);
        const products = Array.isArray(res.data) ? res.data : [];
        renderSmartResultNotice(products.length > 0);
        await renderGroupedProducts(products, false);
    } catch (error) {
        console.error('Lỗi khi gọi gợi ý sản phẩm:', error);
        renderSmartResultNotice(false);
        if (countText) countText.innerText = '0 sản phẩm';
        container.innerHTML = `<div class="text-center text-danger py-4">${error.message || 'Không thể tải danh sách gợi ý sản phẩm.'}</div>`;
    }
}

function loadFilteredAndSortedProducts() {
    const urlParams = new URLSearchParams(window.location.search);
    const searchKeyword = urlParams.get('search') || '';
    const selectedCategories = Array.from(document.querySelectorAll('.category-checkbox:checked')).map(el => el.value);
    const selectedPrices = Array.from(document.querySelectorAll('.price-range-checkbox:checked')).map(el => el.value);

    let params = {};
    if (searchKeyword) params.search = searchKeyword;
    if (selectedCategories.length > 0) params.category_id = selectedCategories.join(',');
    if (selectedPrices.length > 0) params.price_ranges = selectedPrices.join(',');
    if (currentSort) params.sort = currentSort;

    fetchProducts(params);
}

async function fetchProducts(params = {}) {
    const container = document.getElementById('productsContainer');
    const countText = document.getElementById('productCountText');
    renderSmartResultNotice(false);
    container.innerHTML = `
        <div class="text-center py-5">
            <i class="fa-solid fa-spinner fa-spin fs-2 text-primary-custom mb-3"></i>
            <p class="text-muted small">Đang tải danh sách hoa tươi...</p>
        </div>
    `;
    try {
        const result = await window.apiService.getProducts(params);
        if (result.ok && result.data && result.data.success) {
            const paginatedObj = result.data.data;
            const products = Array.isArray(paginatedObj) ? paginatedObj : (paginatedObj.data || []);
            await renderGroupedProducts(products, !useUngroupedGrid);
        } else {
            container.innerHTML = '<div class="text-center text-danger py-4">Không thể tải dữ liệu sản phẩm từ máy chủ.</div>';
        }
    } catch (error) {
        console.error('Lỗi khi gọi API sản phẩm:', error);
        container.innerHTML = '<div class="text-center text-danger py-4">Lỗi kết nối đến máy chủ.</div>';
    }
}

function toggleFilterDropdown(event) {
    event.stopPropagation();
    const panel = document.getElementById('filterDropdownPanel');
    panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
}

function closeFilterDropdown() {
    document.getElementById('filterDropdownPanel').style.display = 'none';
}

function resetFilters() {
    document.querySelectorAll('.category-checkbox, .price-range-checkbox').forEach(el => el.checked = false);
    currentSort = '';
    document.getElementById('sortButtonLabel').innerText = 'Đề xuất';
    loadFilteredAndSortedProducts();
    closeFilterDropdown();
}

window.addEventListener('click', function(e) {
    const panel = document.getElementById('filterDropdownPanel');
    const filterBtn = document.querySelector('[onclick="toggleFilterDropdown(event)"]');
    if (panel && filterBtn) {
        if (!panel.contains(e.target) && !filterBtn.contains(e.target)) {
            panel.style.display = 'none';
        }
    }
});
</script>
@endpush
@endsection