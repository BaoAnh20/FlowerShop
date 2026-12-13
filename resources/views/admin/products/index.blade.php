@extends('layouts.admin')

@section('title', 'Quản Lý Sản Phẩm & Danh Mục - BAFlorist Admin')
@section('page_title', 'Quản Lý Danh Mục & Mẫu Hoa')

@section('content')
<!-- NÚT CHUYỂN TRANG MẪU HOA / DANH MỤC -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('admin.products.index') }}"
        class="btn rounded-pill px-4 fw-bold shadow-sm text-white"
        style="background-color: #7b1113; border: 1px solid #7b1113;">
        <i class="fa-solid fa-spa me-2"></i> Quản Lý Mẫu Hoa
    </a>
    <a href="{{ route('admin.products.categories') }}"
        class="btn rounded-pill px-4 fw-bold shadow-sm"
        style="background-color: #ffffff; color: #5c0d0f; border: 1px solid #d1c7bd;">
        <i class="fa-solid fa-list me-2"></i> Quản Lý Danh Mục
    </a>
</div>

<!-- KHUNG TÌM KIẾM - BỘ LỌC -->
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-3 mb-4">
    <div class="d-flex flex-column flex-md-row gap-2 flex-grow-1 align-items-center" style="max-width: 850px;">
        <div class="search-box position-relative flex-grow-1 w-100">
            <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted">
                <i class="fa-solid fa-search"></i>
            </span>
            <input type="text" id="productSearchInput" class="form-control rounded-pill ps-5 pe-4 py-2 border shadow-sm text-dark bg-white" placeholder="Tìm kiếm tên mẫu hoa hoặc SKU..." style="border-color: #e5e2de !important;">
        </div>
        <div style="min-width: 170px;" class="w-100 w-md-auto">
            <select id="filterCategory" class="form-select rounded-pill px-3 py-2 border shadow-sm text-dark bg-white" style="border-color: #e5e2de !important;">
                <option value="">Lọc theo danh mục</option>
            </select>
        </div>
        <div style="min-width: 170px;" class="w-100 w-md-auto">
            <select id="filterStatus" class="form-select rounded-pill px-3 py-2 border shadow-sm text-dark bg-white" style="border-color: #e5e2de !important;">
                <option value="">Lọc theo trạng thái</option>
                <option value="active">Đang kinh doanh</option>
                <option value="inactive">Ngừng kinh doanh</option>
                <option value="out_of_stock">Hết hàng (Kho = 0)</option>
            </select>
        </div>
        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-2 shadow-sm d-flex align-items-center justify-content-center gap-1 flex-shrink-0" onclick="clearProductFilters()" title="Đặt lại bộ lọc">
            <i class="fa-solid fa-rotate-left"></i> <span>Xóa lọc</span>
        </button>
    </div>
    <button type="button" class="btn btn-primary rounded-pill px-4 py-2 text-white fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 flex-shrink-0" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetProductForm()" style="background-color: #7b1113; border: none;">
        <i class="fa-solid fa-plus-circle fs-5" style="color: #ffffff !important;"></i>
        <span style="color: #ffffff !important;">Thêm Mẫu Hoa Mới</span>
    </button>
</div>

<div class="card border-0 shadow-sm bg-white p-3" style="border-radius: 16px;">
    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-uppercase fs-7 border-bottom" style="background-color: #f9f8f6;">
                    <th style="width: 110px; color: #5c0d0f !important;" class="py-3">Hình Ảnh</th>
                    <th class="py-3" style="color: #5c0d0f !important;">Tên Sản Phẩm</th>
                    <th class="py-3" style="color: #5c0d0f !important;">Danh Mục</th>
                    <th class="py-3" style="color: #5c0d0f !important;">Giá & Tồn Kho</th>
                    <th class="text-end py-3" style="width: 190px; color: #5c0d0f !important;">Thao Tác</th>
                </tr>
            </thead>
            <tbody id="productsTableBody">
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">Đang tải danh sách sản phẩm...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL SẢN PHẨM -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 p-4 shadow-lg bg-white">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: rgba(123, 17, 19, 0.1);">
                        <i class="fa-solid fa-spa" style="color: #7b1113;"></i>
                    </div>
                    <h5 class="modal-title fw-bold mb-0 text-dark" id="prodModalTitle">Thêm Mẫu Hoa Mới</h5>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="productApiForm" novalidate>
                <input type="hidden" id="prodId">
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Tên mẫu hoa <span class="text-danger">*</span></label>
                        <input type="text" id="prodName" class="form-control rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" placeholder="Nhập tên sản phẩm hoa..." required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Danh mục <span class="text-danger">*</span></label>
                            <select id="prodCat" class="form-select rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" required>
                                <option value="">-- Chọn danh mục --</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Dịp phù hợp</label>
                            <input type="text" id="prodOccasion" class="form-control rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" list="occasionSuggestions" placeholder="Sinh nhật, Khai trương, Tình yêu, Chia buồn...">
                            <datalist id="occasionSuggestions">
                                <option value="Sinh nhật">
                                <option value="Khai trương">
                                <option value="Tình yêu">
                                <option value="Chia buồn">
                                <option value="Chúc mừng">
                                <option value="Kỷ niệm">
                                <option value="Tri ân / Cảm ơn">
                            </datalist>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Kiểu dáng <span class="text-danger">*</span></label>
                            <select id="prodStyle" class="form-select rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" required>
                                <option value="">-- Chọn kiểu dáng --</option>
                                <option value="Bó hoa">Bó hoa</option>
                                <option value="Giỏ hoa">Giỏ hoa</option>
                                <option value="Lẵng hoa">Lẵng hoa</option>
                                <option value="Kệ hoa">Kệ hoa (Khai trương/Chia buồn)</option>
                                <option value="Hộp hoa / Hộp mica">Hộp hoa / Hộp mica</option>
                                <option value="Bình hoa / Lọ hoa">Bình hoa / Lọ hoa</option>
                                <option value="Trái cây kết hợp hoa">Trái cây kết hợp hoa</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Loại hoa chính</label>
                            <input type="text" id="prodPrimaryFlower" class="form-control rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" list="flowerSuggestions" placeholder="Nhập hoặc chọn loại hoa chính...">
                            <datalist id="flowerSuggestions">
                                <option value="Hoa Hồng">
                                <option value="Hoa Tulip">
                                <option value="Hoa Hướng Dương">
                                <option value="Hoa Sen">
                                <option value="Hoa Cẩm Tú Cầu">
                                <option value="Hoa Lan Hồ Điệp">
                                <option value="Hoa Baby">
                                <option value="Hoa Cát Tường">
                                <option value="Hoa Đồng Tiền">
                                <option value="Hoa Thạch Thảo">
                            </datalist>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Giá bán (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" id="prodPrice" class="form-control rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" placeholder="Ví dụ: 790000" min="1" step="1000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Số lượng tồn kho <span class="text-danger">*</span></label>
                            <input type="number" id="prodStock" class="form-control rounded-pill px-4 py-2.5 bg-light border-0 shadow-none text-dark" placeholder="Ví dụ: 50" min="0" step="1" required>
                        </div>
                    </div>

                    <div class="p-3 mb-3 rounded-4 bg-light border">
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-check-label small fw-bold text-dark mb-0" for="prodPromoEnabled">
                                Áp dụng khuyến mãi cho mẫu hoa
                            </label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="prodPromoEnabled">
                            </div>
                        </div>

                        <div id="prodPromoBox" class="mt-3 d-none">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark">Giá sau giảm (VNĐ) <span class="text-danger">*</span></label>
                                    <input type="number" id="prodSalePrice" class="form-control rounded-pill px-4 py-2 bg-white border shadow-none text-dark" placeholder="Phải nhỏ hơn giá bán..." min="1" step="1000">
                                </div>
                                <div class="col-md-6">
                                    <div class="small text-muted">Xem trước mức giảm:</div>
                                    <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                        <span id="promoOriginalPreview" class="text-decoration-line-through text-muted small">0 đ</span>
                                        <span id="promoFinalPreview" class="fw-bold text-danger">0 đ</span>
                                        <span id="promoPercentBadge" class="badge rounded-pill bg-danger text-white">-0%</span>
                                    </div>
                                </div>
                            </div>
                            <div id="promoErrorText" class="text-danger small mt-2 d-none"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            Ảnh Đại Diện Chính <span id="mainImgRequiredMark" class="text-danger">*</span>
                        </label>
                        <div class="d-flex align-items-center gap-3">
                            <div id="currentMainImgWrapper" class="position-relative overflow-hidden rounded-3 border shadow-sm bg-light" style="width: 70px; height: 70px;">
                                <img id="currentMainImgPreview" src="https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=200" class="w-100 h-100 object-fit-cover" alt="Main Preview">
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" id="prodImageFile" class="form-control rounded-pill px-4 py-2 bg-light border-0 shadow-none text-dark" accept="image/*">
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                    Bắt buộc chọn ảnh đại diện khi thêm mới; khi sửa có thể giữ ảnh hiện tại hoặc chọn ảnh mới.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3" id="existingSubImagesContainer">
                        <label class="form-label small fw-bold text-dark">Ảnh Phụ Hiện Có (Bấm vào ảnh để đặt làm ảnh chính, hoặc nhấn Xóa):</label>
                        <div id="existingSubImagesList" class="d-flex flex-wrap gap-2 p-3 bg-light rounded-4 border" style="min-height: 80px;">
                            <span class="text-muted small fst-italic">Chưa có ảnh phụ nào.</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Thêm Ảnh Phụ Mới (Không bắt buộc)</label>
                        <input type="file" id="prodSubImagesFiles" class="form-control rounded-pill px-4 py-2 bg-light border-0 shadow-none text-dark" accept="image/*" multiple>
                        <div id="newSubImagesPreviewList" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark">Mô tả chi tiết sản phẩm</label>
                        <textarea id="prodDesc" class="form-control rounded-4 p-3 bg-light border-0 shadow-none text-dark" rows="3" placeholder="Nêu đặc điểm, loại hoa, cách thiết kế bó/giỏ/lẵng và ý nghĩa tặng phẩm..."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-3">
                    <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-semibold text-secondary shadow-sm" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 text-white fw-bold shadow-sm" style="background-color: #7b1113;">Lưu Thay Đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.hover-scale { transition: transform 0.2s ease, box-shadow 0.2s ease; }
.hover-scale:hover { transform: translateY(-2px); }
.table-hover tbody tr:hover { background-color: rgba(123, 17, 19, 0.03) !important; }
</style>
@endpush

@push('scripts')
<script>
let allProducts = [];
let allCategories = [];
let pendingSubFiles = [];
const DEFAULT_IMG = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=200';
const FALLBACK_IMG = 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?q=80&w=200';

function getFormattedImageUrl(imgSrc) {
    if (!imgSrc) return FALLBACK_IMG;
    if (imgSrc.startsWith('http')) return imgSrc;
    if (imgSrc.startsWith('storage/')) return '/' + imgSrc;
    if (imgSrc.includes('categories/') || imgSrc.startsWith('categories')) {
        return '/storage/' + (imgSrc.startsWith('/') ? imgSrc.substring(1) : imgSrc);
    }
    return (!imgSrc.startsWith('images/') ? '/storage/images/' : '/storage/') + imgSrc;
}

function formatMoneyVnd(val) {
    return Number(val || 0).toLocaleString('vi-VN') + ' đ';
}

function getPromotionInfo(product) {
    const price = Number(product.price || 0);
    const rawSale = product.sale_price ?? product.discount_price ?? null;
    const salePrice = rawSale !== null && rawSale !== '' ? Number(rawSale) : null;
    const promoFlag = product.is_on_sale ?? product.has_promotion ?? (salePrice !== null);

    if (!promoFlag || salePrice === null || Number.isNaN(salePrice) || salePrice <= 0 || price <= 0 || salePrice >= price) {
        return { active: false, price, salePrice: null, percent: 0 };
    }
    const percent = Math.round(((price - salePrice) / price) * 100);
    return { active: true, price, salePrice, percent };
}

function updatePromoPreview() {
    const enabled = !!document.getElementById('prodPromoEnabled')?.checked;
    const box = document.getElementById('prodPromoBox');
    const errEl = document.getElementById('promoErrorText');
    const origEl = document.getElementById('promoOriginalPreview');
    const finalEl = document.getElementById('promoFinalPreview');
    const pctEl = document.getElementById('promoPercentBadge');

    if (box) box.classList.toggle('d-none', !enabled);
    if (!enabled) {
        if (errEl) { errEl.textContent = ''; errEl.classList.add('d-none'); }
        return { valid: true };
    }

    const price = Number(document.getElementById('prodPrice')?.value || 0);
    const salePrice = Number(document.getElementById('prodSalePrice')?.value || 0);

    if (origEl) origEl.textContent = formatMoneyVnd(price);
    if (finalEl) finalEl.textContent = formatMoneyVnd(salePrice);

    if (price <= 0 || salePrice <= 0 || salePrice >= price) {
        if (pctEl) pctEl.textContent = '0%';
        const msg = price <= 0
            ? 'Vui lòng nhập giá bán lớn hơn 0 trước khi đặt giá khuyến mãi.'
            : (salePrice <= 0 ? 'Giá sau giảm phải lớn hơn 0.' : 'Giá sau giảm phải nhỏ hơn giá bán.');
        if (errEl) { errEl.textContent = msg; errEl.classList.remove('d-none'); }
        return { valid: false, message: msg };
    }

    const percent = Math.round(((price - salePrice) / price) * 100);
    if (pctEl) pctEl.textContent = `-${percent}%`;
    if (errEl) { errEl.textContent = ''; errEl.classList.add('d-none'); }
    return { valid: true, salePrice };
}

function renderNewSubImagesPreview() {
    const container = document.getElementById('newSubImagesPreviewList');
    if (!container) return;
    container.innerHTML = '';

    pendingSubFiles.forEach((file, idx) => {
        const wrap = document.createElement('div');
        wrap.className = 'position-relative d-flex flex-column align-items-center p-1 border rounded-3 bg-light';
        wrap.style.width = '76px';

        const img = document.createElement('img');
        img.className = 'rounded-2 mb-1';
        img.style.cssText = 'width: 66px; height: 48px; object-fit: cover;';
        img.alt = file.name;

        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; };
        reader.readAsDataURL(file);

        const rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.className = 'btn btn-sm btn-link text-danger p-0 text-decoration-none';
        rmBtn.style.fontSize = '11px';
        rmBtn.textContent = 'Bỏ ảnh';
        rmBtn.addEventListener('click', () => {
            pendingSubFiles.splice(idx, 1);
            renderNewSubImagesPreview();
        });

        wrap.append(img, rmBtn);
        container.appendChild(wrap);
    });
}

function validateProductFormData(isEdit) {
    const name = (document.getElementById('prodName')?.value || '').trim();
    const categoryId = document.getElementById('prodCat')?.value || '';
    const style = document.getElementById('prodStyle')?.value || '';
    const price = Number(document.getElementById('prodPrice')?.value);
    const stock = Number(document.getElementById('prodStock')?.value);
    const mainImgFile = document.getElementById('prodImageFile')?.files?.[0];
    const hasExistingMainImg = !!document.getElementById('prodId')?.dataset?.hasMainImage;

    if (!name) return 'Vui lòng nhập tên mẫu hoa.';
    if (!categoryId) return 'Vui lòng chọn danh mục sản phẩm.';
    if (!style) return 'Vui lòng chọn kiểu dáng sản phẩm.';
    if (Number.isNaN(price) || price <= 0) return 'Giá bán phải là số lớn hơn 0.';
    if (Number.isNaN(stock) || stock < 0 || !Number.isInteger(stock)) return 'Số lượng tồn kho phải là số nguyên không âm.';
    if (!isEdit && !mainImgFile) return 'Vui lòng tải lên ảnh đại diện chính cho mẫu hoa.';
    if (isEdit && !mainImgFile && !hasExistingMainImg) return 'Vui lòng chọn ảnh đại diện chính.';

    const promoCheck = updatePromoPreview();
    if (!promoCheck.valid) return promoCheck.message || 'Giá khuyến mãi không hợp lệ.';

    return null;
}

document.addEventListener("DOMContentLoaded", function() {
    loadAdminProducts();
    loadCategoryDropdown();

    const prodNameInput = document.getElementById('prodName');
    if (prodNameInput) {
        prodNameInput.addEventListener('input', function() {
            const name = this.value.toLowerCase();
            const primaryFlowerInput = document.getElementById('prodPrimaryFlower');
            if (!primaryFlowerInput || primaryFlowerInput.value) return;
            const map = [
                [['hồng'], 'Hoa Hồng'], [['tulip'], 'Hoa Tulip'], [['hướng dương'], 'Hoa Hướng Dương'],
                [['sen'], 'Hoa Sen'], [['tú cầu', 'cẩm tú cầu'], 'Hoa Cẩm Tú Cầu'],
                [['lan'], 'Hoa Lan Hồ Điệp'], [['baby'], 'Hoa Baby'], [['cát tường'], 'Hoa Cát Tường']
            ];
            const found = map.find(([keys]) => keys.some(k => name.includes(k)));
            if (found) primaryFlowerInput.value = found[1];
        });
    }

    const prodImageFileInput = document.getElementById('prodImageFile');
    if (prodImageFileInput) {
        prodImageFileInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            const mainImgPreview = document.getElementById('currentMainImgPreview');
            if (file && mainImgPreview) {
                const reader = new FileReader();
                reader.onload = e => { mainImgPreview.src = e.target.result; };
                reader.readAsDataURL(file);
            }
        });
    }

    const subFilesInput = document.getElementById('prodSubImagesFiles');
    if (subFilesInput) {
        subFilesInput.addEventListener('change', function(event) {
            const selected = Array.from(event.target.files || []);
            if (selected.length > 0) {
                pendingSubFiles = pendingSubFiles.concat(selected);
                renderNewSubImagesPreview();
                event.target.value = '';
            }
        });
    }

    const promoToggle = document.getElementById('prodPromoEnabled');
    const prodPriceInput = document.getElementById('prodPrice');
    const prodSalePriceInput = document.getElementById('prodSalePrice');
    if (promoToggle) promoToggle.addEventListener('change', updatePromoPreview);
    if (prodPriceInput) prodPriceInput.addEventListener('input', updatePromoPreview);
    if (prodSalePriceInput) prodSalePriceInput.addEventListener('input', updatePromoPreview);

    const searchInput = document.getElementById('productSearchInput');
    const filterCategory = document.getElementById('filterCategory');
    const filterStatus = document.getElementById('filterStatus');
    if (searchInput) searchInput.addEventListener('input', loadFilteredAdminProducts);
    if (filterCategory) filterCategory.addEventListener('change', loadFilteredAdminProducts);
    if (filterStatus) filterStatus.addEventListener('change', loadFilteredAdminProducts);

    const productForm = document.getElementById('productApiForm');
    if (productForm) {
        productForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const id = document.getElementById('prodId').value;
            const validationError = validateProductFormData(!!id);
            if (validationError) {
                alert(validationError);
                return;
            }

            const formData = new FormData();
            formData.append('name', document.getElementById('prodName').value.trim());
            formData.append('category_id', document.getElementById('prodCat').value);
            formData.append('occasion', (document.getElementById('prodOccasion')?.value || '').trim());
            formData.append('style', document.getElementById('prodStyle').value);
            formData.append('primary_flower', (document.getElementById('prodPrimaryFlower')?.value || '').trim());
            formData.append('price', document.getElementById('prodPrice').value);
            formData.append('stock_quantity', document.getElementById('prodStock').value);
            formData.append('details', document.getElementById('prodDesc').value);

            const promoEnabled = !!document.getElementById('prodPromoEnabled')?.checked;
            if (promoEnabled) {
                const salePriceVal = document.getElementById('prodSalePrice').value;
                formData.append('is_on_sale', '1');
                formData.append('sale_price', salePriceVal);
                formData.append('discount_price', salePriceVal);
            } else {
                formData.append('is_on_sale', '0');
                formData.append('sale_price', '');
                formData.append('discount_price', '');
            }

            const mainImageFile = document.getElementById('prodImageFile').files[0];
            if (mainImageFile) formData.append('image', mainImageFile);

            for (let i = 0; i < pendingSubFiles.length; i++) {
                formData.append('images[]', pendingSubFiles[i]);
            }
            if (id) formData.append('_method', 'PUT');

            try {
                const res = id
                    ? await window.apiService.updateProduct(id, formData)
                    : await window.apiService.createProduct(formData);
                const result = res.data || {};

                if (res.ok && result.success !== false) {
                    alert(id ? 'Cập nhật sản phẩm thành công!' : 'Thêm sản phẩm thành công!');
                    const modalInstance = bootstrap.Modal.getInstance(document.getElementById('productModal'));
                    if (modalInstance) modalInstance.hide();
                    loadFilteredAdminProducts();
                } else {
                    alert('Lỗi: ' + (result.message || JSON.stringify(result.errors || 'Không thể lưu sản phẩm.')));
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối đến máy chủ.');
            }
        });
    }
});

function loadFilteredAdminProducts() {
    const keyword = (document.getElementById('productSearchInput')?.value || '').trim();
    const catId = document.getElementById('filterCategory')?.value || '';
    const statusVal = document.getElementById('filterStatus')?.value || '';

    const params = [];
    if (keyword) params.push(`search=${encodeURIComponent(keyword)}`);
    if (catId) params.push(`category_id=${encodeURIComponent(catId)}`);
    if (statusVal === 'active') params.push('is_active=1');
    else if (statusVal === 'inactive') params.push('is_active=0');
    else if (statusVal === 'out_of_stock') params.push('out_of_stock=1');

    loadAdminProducts(params.join('&'));
}

async function loadAdminProducts(queryString = '') {
    const tbody = document.getElementById('productsTableBody');
    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">Đang lọc dữ liệu sản phẩm...</td></tr>`;
    try {
        const res = await window.apiService.getAdminProducts(queryString);
        if (!res.ok) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-danger">Lỗi tải dữ liệu sản phẩm.</td></tr>`;
            return;
        }
        const json = res.data || {};
        const resData = json.data || json;
        allProducts = Array.isArray(resData) ? resData : (resData.data || []);
        renderProducts(allProducts);
    } catch (err) {
        console.error(err);
        tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-danger">Lỗi kết nối tải dữ liệu sản phẩm.</td></tr>`;
    }
}

function renderProducts(products) {
    const tbody = document.getElementById('productsTableBody');
    if (!products || products.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">Không tìm thấy mẫu hoa phù hợp.</td></tr>`;
        return;
    }
    tbody.innerHTML = products.map(p => {
        const promo = getPromotionInfo(p);
        const priceHtml = promo.active
            ? `<div>
                    <span class="price-number fw-bold fs-6 text-danger">${formatMoneyVnd(promo.salePrice)}</span>
                    <span class="badge rounded-pill bg-danger text-white ms-1" style="font-size: 10px;">-${promo.percent}%</span>
               </div>
               <small class="text-decoration-line-through text-muted d-block">${formatMoneyVnd(promo.price)}</small>`
            : `<span class="price-number fw-bold fs-6 text-dark">${formatMoneyVnd(promo.price)}</span>`;

        const stockQty = Number(p.stock_quantity ?? 0);
        const catName = p.category ? p.category.name : 'Chưa phân loại';
        const mainImg = getFormattedImageUrl(p.image);

        const subImgsHtml = (p.images && Array.isArray(p.images) && p.images.length > 0)
            ? `<div class="d-flex gap-1 mt-1 flex-wrap">${p.images.map(sub => {
                const subUrl = typeof sub === 'string' ? getFormattedImageUrl(sub) : getFormattedImageUrl(sub.image_path);
                return `<img src="${subUrl}" class="rounded border" style="width: 22px; height: 22px; object-fit: cover;" onerror="this.style.display='none'">`;
            }).join('')}</div>`
            : '';

        const isActive = (p.is_active == 1 || p.is_active === true || p.is_active === undefined);
        const statusBadge = isActive
            ? `<span class="badge rounded-pill px-3 py-1 mt-1 hover-scale" style="font-size: 10px; font-weight: 600; background-color: #0071FF; color: #ffffff; cursor: pointer;" onclick="toggleProductStatus(${p.id}, 1)" title="Bấm để chuyển sang Ngừng kinh doanh">Đang kinh doanh <i class="fa-solid fa-rotate ms-1"></i></span>`
            : `<span class="badge rounded-pill px-3 py-1 mt-1 hover-scale" style="font-size: 10px; font-weight: 600; background-color: #FF3A41; color: #ffffff; cursor: pointer;" onclick="toggleProductStatus(${p.id}, 0)" title="Bấm để chuyển sang Đang kinh doanh">Ngừng kinh doanh <i class="fa-solid fa-rotate ms-1"></i></span>`;

        const stockBadge = stockQty > 0
            ? `<small class="text-muted d-block">Kho: <strong class="text-dark">${stockQty}</strong></small>`
            : `<small class="text-danger d-block">Kho: <strong>Hết hàng</strong></small>`;

        const productJson = encodeURIComponent(JSON.stringify(p));
        return `
            <tr>
                <td class="py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="position-relative overflow-hidden rounded-3 border shadow-sm flex-shrink-0" style="width: 50px; height: 50px; border-color: #e5e2de !important;">
                            <img src="${mainImg}" class="w-100 h-100 object-fit-cover" alt="Mẫu hoa" onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=600'">
                        </div>
                        <div>${subImgsHtml}</div>
                    </div>
                </td>
                <td class="py-3">
                    <strong class="d-block mb-1 text-dark">${p.name}</strong>
                    <small class="text-muted">Mã SKU: BAF-SP${p.id}</small>
                    <div>${statusBadge}</div>
                </td>
                <td class="py-3">
                    <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: rgba(123, 17, 19, 0.08); color: #7b1113; border: 1px solid rgba(123, 17, 19, 0.15);">
                        ${catName}
                    </span>
                </td>
                <td class="py-3">
                    ${priceHtml}
                    ${stockBadge}
                </td>
                <td class="text-end py-3">
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 shadow-sm hover-scale" data-bs-toggle="modal" data-bs-target="#productModal" onclick='editProductFromObj("${productJson}")' title="Chỉnh sửa">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Sửa
                        </button>
                        <button onclick="deleteProduct(${p.id})" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 shadow-sm hover-scale" title="Xóa">
                            <i class="fa-solid fa-trash me-1"></i> Xóa
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

async function loadCategoryDropdown() {
    const select = document.getElementById('prodCat');
    const filterSelect = document.getElementById('filterCategory');
    try {
        const res = await window.apiService.getAdminCategories();
        const json = res.data || {};
        const catRes = json.data || json;
        allCategories = Array.isArray(catRes) ? catRes : (catRes.data || []);

        const catItems = allCategories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
        if (select) select.innerHTML = '<option value="">-- Chọn danh mục --</option>' + catItems;
        if (filterSelect) filterSelect.innerHTML = '<option value="">Lọc theo danh mục</option>' + catItems;
    } catch (err) {
        console.error('Lỗi tải dropdown danh mục Admin:', err);
        allCategories = [];
    }
}

function resetProductForm() {
    document.getElementById('prodModalTitle').innerText = 'Thêm Mẫu Hoa Mới';
    document.getElementById('productApiForm').reset();
    const idEl = document.getElementById('prodId');
    idEl.value = '';
    delete idEl.dataset.hasMainImage;

    document.getElementById('prodStock').value = '20';
    document.getElementById('prodPromoEnabled').checked = false;
    document.getElementById('prodSalePrice').value = '';
    updatePromoPreview();

    const reqMark = document.getElementById('mainImgRequiredMark');
    if (reqMark) reqMark.classList.remove('d-none');

    pendingSubFiles = [];
    renderNewSubImagesPreview();

    const mainImgPreview = document.getElementById('currentMainImgPreview');
    if (mainImgPreview) mainImgPreview.src = DEFAULT_IMG;

    const subList = document.getElementById('existingSubImagesList');
    if (subList) subList.innerHTML = `<span class="text-muted small fst-italic">Chưa có ảnh phụ nào cho sản phẩm này.</span>`;
}

function editProductFromObj(encodedJson) {
    const p = JSON.parse(decodeURIComponent(encodedJson));

    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };
    const titleEl = document.getElementById('prodModalTitle');
    if (titleEl) titleEl.innerText = 'Chỉnh Sửa Mẫu Hoa #' + p.id;

    const idEl = document.getElementById('prodId');
    if (idEl) {
        idEl.value = p.id;
        if (p.image) idEl.dataset.hasMainImage = '1';
        else delete idEl.dataset.hasMainImage;
    }

    const reqMark = document.getElementById('mainImgRequiredMark');
    if (reqMark) reqMark.classList.toggle('d-none', !!p.image);

    setVal('prodName', p.name || '');
    setVal('prodCat', p.category_id || '');
    setVal('prodOccasion', p.occasion || '');
    setVal('prodPrice', p.price || 0);
    setVal('prodStock', p.stock_quantity ?? 0);
    setVal('prodPrimaryFlower', p.primary_flower || '');
    setVal('prodStyle', p.style || '');
    setVal('prodDesc', p.details || '');
    setVal('prodImageFile', '');
    setVal('prodSubImagesFiles', '');

    const promo = getPromotionInfo(p);
    const promoToggle = document.getElementById('prodPromoEnabled');
    if (promoToggle) promoToggle.checked = promo.active;
    setVal('prodSalePrice', promo.active ? promo.salePrice : '');
    updatePromoPreview();

    pendingSubFiles = [];
    renderNewSubImagesPreview();

    const mainImgPreview = document.getElementById('currentMainImgPreview');
    if (mainImgPreview) {
        mainImgPreview.src = p.image ? getFormattedImageUrl(p.image) : DEFAULT_IMG;
    }

    const subList = document.getElementById('existingSubImagesList');
    if (subList) {
        subList.innerHTML = '';
        const imagesList = p.images || p.product_images || [];
        if (Array.isArray(imagesList) && imagesList.length > 0) {
            imagesList.forEach(sub => {
                const subId = sub.id;
                const subPath = sub.image_path || sub;
                const subUrl = getFormattedImageUrl(subPath);

                const itemDiv = document.createElement('div');
                itemDiv.className = 'position-relative d-flex flex-column align-items-center p-1';
                itemDiv.style.width = '80px';

                const img = document.createElement('img');
                img.src = subUrl;
                img.className = 'rounded-3 shadow-sm mb-1 hover-scale';
                img.style.cssText = 'width: 70px; height: 50px; object-fit: cover; cursor: pointer; transition: transform 0.2s;';
                img.title = 'Bấm vào ảnh để chọn làm ảnh chính';
                img.addEventListener('click', () => confirmSetMainImage(subPath));
                img.addEventListener('error', () => { img.src = DEFAULT_IMG; });

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-sm btn-outline-danger w-100 py-0 border-0 text-danger bg-transparent';
                delBtn.style.fontSize = '11px';
                delBtn.title = 'Xóa ảnh này';
                delBtn.textContent = 'Xóa';
                delBtn.addEventListener('click', () => deleteSubImage(subId, delBtn));

                itemDiv.append(img, delBtn);
                subList.appendChild(itemDiv);
            });
        } else {
            subList.innerHTML = `<span class="text-muted small fst-italic">Chưa có ảnh phụ nào cho sản phẩm này.</span>`;
        }
    }
}

function confirmSetMainImage(imagePath) {
    if (confirm('Chọn ảnh này làm ảnh chính của sản phẩm?')) {
        setMainImageFromSub(imagePath);
    }
}

async function deleteSubImage(subImageId, btnElement) {
    if (!confirm('Bạn có chắc muốn xóa ảnh phụ này?')) return;
    try {
        const res = await window.apiService.deleteSubImage(subImageId);
        if (res.ok) {
            btnElement.closest('div.position-relative')?.remove();
            alert('Đã xóa ảnh phụ!');
            loadFilteredAdminProducts();
        } else {
            alert('Không thể xóa ảnh phụ này.');
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối máy chủ khi xóa ảnh.');
    }
}

async function setMainImageFromSub(imagePath) {
    const productId = document.getElementById('prodId').value;
    if (!productId) return;
    try {
        const res = await window.apiService.setMainImage(productId, imagePath);
        const result = res.data || {};
        if (res.ok && result.success !== false) {
            alert('Đã đổi ảnh đại diện chính thành công!');
            const mainImgPreview = document.getElementById('currentMainImgPreview');
            if (mainImgPreview) mainImgPreview.src = getFormattedImageUrl(imagePath);
            loadFilteredAdminProducts();
        } else {
            alert(result.message || 'Không thể đổi ảnh chính.');
        }
    } catch (err) {
        console.error(err);
    }
}

async function deleteProduct(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa mẫu hoa này khỏi hệ thống?')) return;
    try {
        const res = await window.apiService.deleteProduct(id);
        const result = res.data || {};
        if (res.ok && result.success !== false) {
            alert('Xóa sản phẩm thành công!');
            loadFilteredAdminProducts();
        } else {
            alert('Không thể xóa: ' + (result.message || 'Lỗi không xác định'));
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối máy chủ khi xóa sản phẩm.');
    }
}

function clearProductFilters() {
    ['productSearchInput', 'filterCategory', 'filterStatus'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    loadAdminProducts();
}

async function toggleProductStatus(id, currentStatus) {
    const newStatus = currentStatus == 1 ? 0 : 1;
    const formData = new FormData();
    formData.append('_method', 'PUT');
    formData.append('is_active', newStatus);

    try {
        const res = await window.apiService.updateProduct(id, formData);
        const result = res.data || {};
        if (res.ok && result.success !== false) {
            loadFilteredAdminProducts();
        } else {
            alert('Không thể đổi trạng thái: ' + (result.message || 'Lỗi không xác định'));
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối máy chủ khi cập nhật trạng thái.');
    }
}
</script>
@endpush