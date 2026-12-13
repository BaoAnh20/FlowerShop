@extends('layouts.admin')

@section('title', 'Quản Lý Danh Mục - BAFlorist Admin')
@section('page_title', 'Quản Lý Danh Mục Hoa')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.products.index') }}"
            class="btn rounded-pill px-4 fw-bold shadow-sm"
            style="background-color: #ffffff; color: #5c0d0f; border: 1px solid #d1c7bd;">
            <i class="fa-solid fa-spa me-2"></i> Quản Lý Mẫu Hoa
        </a>
        <a href="{{ route('admin.products.categories') }}"
            class="btn rounded-pill px-4 fw-bold shadow-sm text-white"
            style="background-color: #7b1113; border: 1px solid #7b1113;">
            <i class="fa-solid fa-list me-2"></i> Quản Lý Danh Mục
        </a>
    </div>

    <button type="button"
        class="btn btn-sm btn-primary px-4 py-2 fw-bold shadow-sm rounded-pill text-white"
        data-bs-toggle="modal"
        data-bs-target="#categoryModal"
        onclick="resetCategoryForm()"
        style="background-color: #7b1113; border: none;">
        <i class="fa-solid fa-plus me-1"></i> Thêm Danh Mục Mới
    </button>
</div>

<div class="card border-0 shadow-sm bg-white p-3" style="border-radius: 16px;">
    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="small border-bottom" style="background-color: #f9f8f6;">
                    <th style="width: 90px; color: #5c0d0f !important; padding: 14px 12px;">HÌNH ẢNH</th>
                    <th style="width: 80px; color: #5c0d0f !important; padding: 14px 12px;">STT</th>
                    <th style="color: #5c0d0f !important; padding: 14px 12px;">TÊN DANH MỤC</th>
                    <th style="color: #5c0d0f !important; padding: 14px 12px;">MÔ TẢ</th>
                    <th class="text-end" style="width: 180px; color: #5c0d0f !important; padding: 14px 12px;">THAO TÁC</th>
                </tr>
            </thead>
            <tbody id="categoriesTableBody">
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">Đang tải danh mục...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL DANH MỤC -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 p-3 shadow-lg bg-white">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="catModalTitle">Thêm Danh Mục Mới</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="categoryApiForm">
                <input type="hidden" id="catId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" id="catName" class="form-control px-3 py-2.5 bg-light border-0 shadow-none text-dark rounded-pill" placeholder="Nhập tên danh mục hoa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Ảnh đại diện danh mục</label>
                        <input type="file" id="catImageFile" class="form-control rounded-pill px-3 py-2 bg-light border-0 shadow-none text-dark" accept="image/*">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-dark">Mô tả ngắn</label>
                        <textarea id="catDesc" class="form-control p-3 bg-light border-0 shadow-none text-dark rounded-4" rows="3" placeholder="Nhập mô tả cho danh mục..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-4 rounded-pill shadow-sm" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-bold rounded-pill shadow-sm text-white" style="background-color: #7b1113; border: none;">Lưu Thay Đổi</button>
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
const DEFAULT_CAT_IMG = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=200';
const FALLBACK_CAT_IMG = 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?q=80&w=200';

document.addEventListener('DOMContentLoaded', function () {
    loadAdminCategories();

    const categoryForm = document.getElementById('categoryApiForm');
    if (categoryForm) {
        categoryForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const id = document.getElementById('catId').value;
            const formData = new FormData();
            formData.append('name', document.getElementById('catName').value);
            formData.append('description', document.getElementById('catDesc').value);

            const catImageFile = document.getElementById('catImageFile').files[0];
            if (catImageFile) formData.append('image', catImageFile);
            if (id) formData.append('_method', 'PUT');

            try {
                const res = id
                    ? await window.apiService.updateCategory(id, formData)
                    : await window.apiService.createCategory(formData);
                const result = res.data || {};

                if (res.ok && result.success !== false) {
                    alert(id ? 'Cập nhật danh mục thành công!' : 'Thêm danh mục thành công!');
                    const modalEl = document.getElementById('categoryModal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) modalInstance.hide();
                    loadAdminCategories();
                } else {
                    alert('Lỗi: ' + (result.message || JSON.stringify(result.errors || 'Không thể lưu danh mục.')));
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối đến máy chủ.');
            }
        });
    }
});

function getFormattedImageUrl(imgSrc) {
    if (!imgSrc) return FALLBACK_CAT_IMG;
    if (imgSrc.startsWith('http')) return imgSrc;
    if (imgSrc.startsWith('storage/')) return '/' + imgSrc;
    if (imgSrc.includes('categories/') || imgSrc.startsWith('categories')) {
        return '/storage/' + (imgSrc.startsWith('/') ? imgSrc.substring(1) : imgSrc);
    }
    return (!imgSrc.startsWith('images/') ? '/storage/images/' : '/storage/') + imgSrc;
}

function setCategoriesMessageRow(message, isError) {
    const tbody = document.getElementById('categoriesTableBody');
    if (!tbody) return;
    tbody.textContent = '';
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 5;
    td.className = isError ? 'text-center py-4 text-danger' : 'text-center py-4 text-muted';
    td.textContent = message;
    tr.appendChild(td);
    tbody.appendChild(tr);
}

function createActionButton(btnClass, iconClass, text, onClick, modalTarget) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = btnClass;
    if (modalTarget) {
        btn.setAttribute('data-bs-toggle', 'modal');
        btn.setAttribute('data-bs-target', modalTarget);
    }

    const icon = document.createElement('i');
    icon.className = iconClass;

    btn.append(icon, document.createTextNode(' ' + text));
    btn.addEventListener('click', onClick);
    return btn;
}

async function loadAdminCategories() {
    const tbody = document.getElementById('categoriesTableBody');
    if (!tbody) return;
    setCategoriesMessageRow('Đang tải danh mục...', false);

    try {
        const res = await window.apiService.getAdminCategories();
        if (!res.ok) {
            setCategoriesMessageRow('Lỗi kết nối tải danh mục.', true);
            return;
        }
        const json = res.data || {};
        const rawList = json.data || json;
        const categories = Array.isArray(rawList) ? rawList : (rawList.data || []);

        tbody.textContent = '';
        if (categories.length > 0) {
            const frag = document.createDocumentFragment();
            categories.forEach(function (cat, index) {
                const tr = document.createElement('tr');

                const tdImg = document.createElement('td');
                const imgBox = document.createElement('div');
                imgBox.className = 'position-relative overflow-hidden rounded-3 border shadow-sm';
                imgBox.style.cssText = 'width: 45px; height: 45px; border-color: #e5e2de;';

                const img = document.createElement('img');
                img.src = getFormattedImageUrl(cat.image);
                img.className = 'w-100 h-100 object-fit-cover';
                img.alt = 'Danh mục';
                img.addEventListener('error', function () {
                    img.src = DEFAULT_CAT_IMG;
                });
                imgBox.appendChild(img);
                tdImg.appendChild(imgBox);

                const tdIndex = document.createElement('td');
                const strongIdx = document.createElement('strong');
                strongIdx.className = 'text-dark';
                strongIdx.textContent = '#' + (index + 1);
                tdIndex.appendChild(strongIdx);

                const tdName = document.createElement('td');
                const strongName = document.createElement('strong');
                strongName.className = 'text-dark';
                strongName.textContent = cat.name || '';
                tdName.appendChild(strongName);

                const tdDesc = document.createElement('td');
                tdDesc.className = 'small text-muted';
                tdDesc.textContent = cat.description || 'Không có mô tả';

                const tdAction = document.createElement('td');
                tdAction.className = 'text-end';
                const actionWrap = document.createElement('div');
                actionWrap.className = 'd-flex justify-content-end gap-1';

                const editBtn = createActionButton(
                    'btn btn-sm btn-outline-primary px-3 rounded-pill',
                    'fa-solid fa-pen-to-square me-1',
                    'Sửa',
                    function () {
                        editCategory(cat.id, cat.name || '', cat.description || '');
                    },
                    '#categoryModal'
                );

                const delBtn = createActionButton(
                    'btn btn-sm btn-outline-danger px-3 rounded-pill',
                    'fa-solid fa-trash me-1',
                    'Xóa',
                    function () {
                        deleteCategory(cat.id);
                    }
                );

                actionWrap.append(editBtn, delBtn);
                tdAction.appendChild(actionWrap);
                tr.append(tdImg, tdIndex, tdName, tdDesc, tdAction);
                frag.appendChild(tr);
            });
            tbody.appendChild(frag);
        } else {
            setCategoriesMessageRow('Chưa có danh mục nào.', false);
        }
    } catch (err) {
        console.error(err);
        setCategoriesMessageRow('Lỗi kết nối tải danh mục.', true);
    }
}

function resetCategoryForm() {
    document.getElementById('catModalTitle').textContent = 'Thêm Danh Mục Mới';
    document.getElementById('categoryApiForm').reset();
    document.getElementById('catId').value = '';
    document.getElementById('catImageFile').value = '';
}

function editCategory(id, name, description) {
    document.getElementById('catModalTitle').textContent = 'Chỉnh Sửa Danh Mục #' + id;
    document.getElementById('catId').value = id;
    document.getElementById('catName').value = name;
    document.getElementById('catDesc').value = description;
    document.getElementById('catImageFile').value = '';
}

async function deleteCategory(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa danh mục này?')) return;
    try {
        const res = await window.apiService.deleteCategory(id);
        const result = res.data || {};
        if (res.ok && result.success !== false) {
            alert('Xóa danh mục thành công!');
            loadAdminCategories();
        } else {
            alert('Lỗi khi xóa danh mục.');
        }
    } catch (err) {
        console.error(err);
        alert('Không thể xóa danh mục này vì có thể đang chứa sản phẩm liên quan.');
    }
}
</script>
@endpush