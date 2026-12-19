@extends('layouts.app')

@section('title', 'Thanh Toán Đơn Hàng - BAFlorist')

@php
    $timeSlots = $timeSlots ?? (function () {
        $slots = [];
        for ($minutes = 9 * 60; $minutes <= 20 * 60; $minutes += 30) {
            $slots[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }
        return $slots;
    })();

    $shippingZones = $shippingZones ?? [];
@endphp

@section('content')
<div class="container py-5" style="max-width: 720px;">
    <!-- Toast đặt thành công -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1080;">
        <div id="successToast" class="toast align-items-center text-white border-0 shadow-lg rounded-pill px-3 py-2" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: var(--burgundy-primary); display: none;">
            <div class="d-flex align-items-center">
                <div class="toast-body fw-semibold small">
                    <i class="fa-solid fa-circle-check me-2"></i><span id="toastMessage">Đã đặt hàng thành công!</span>
                </div>
            </div>
        </div>
    </div>

    <!-- KHỐI 1: FORM NHẬP THÔNG TIN -->
    <div id="checkoutFormContainer">
        <div class="p-3 mb-4 rounded-4 shadow-sm border-0" style="background-color: var(--burgundy-subtle); color: var(--burgundy-dark);">
            <div class="d-flex align-items-start gap-2 small">
                <i class="fa-solid fa-circle-info mt-0.5 text-warning"></i>
                <div>
                    <strong>BAFlorist giao hoa tại TP. Hồ Chí Minh.</strong><br>
                    Vui lòng điền đầy đủ thông tin bên dưới. Mã QR thanh toán sẽ hiển thị ngay sau khi bạn xác nhận đặt hàng.
                </div>
            </div>
        </div>

        <form action="javascript:void(0);" method="POST" id="checkoutForm" onsubmit="handleCheckout(event)">
            @csrf

            <!-- 1. SẢN PHẨM -->
            <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border-0">
                <h5 class="fw-bold mb-3 text-primary-custom">Sản phẩm</h5>
                <div id="checkoutItemsList">
                    <div class="text-center py-4 text-muted small">
                        <i class="fa-solid fa-spinner fa-spin text-primary-custom me-2"></i>Đang tải danh sách sản phẩm...
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 pt-3 border-top flex-wrap">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1.5 small fw-semibold text-dark border" onclick="toggleSection('cardMessageSection')">
                        <i class="fa-solid fa-plus text-primary-custom me-1"></i>Nội dung thiệp
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1.5 small fw-semibold text-dark border" onclick="toggleSection('specialRequestSection')">
                        <i class="fa-solid fa-plus text-primary-custom me-1"></i>Yêu cầu riêng
                    </button>
                </div>

                <div id="cardMessageSection" class="mt-3" style="display: none;">
                    <label class="form-label small text-muted fw-semibold">Nội dung thiệp chúc mừng</label>
                    <textarea name="card_message" id="cardMessageInput" class="form-control rounded-4 p-3 bg-light border-0 shadow-none small" rows="2" placeholder="Lời chúc ngọt ngào gửi đến người nhận..."></textarea>
                </div>

                <div id="specialRequestSection" class="mt-3" style="display: none;">
                    <label class="form-label small text-muted fw-semibold">Yêu cầu riêng / Ghi chú cho tiệm hoa</label>
                    <textarea name="note" id="noteInput" class="form-control rounded-4 p-3 bg-light border-0 shadow-none small" rows="2" placeholder="Ví dụ: Giao hoa cẩn thận, gọi trước khi tới..."></textarea>
                </div>
            </div>

            <!-- 2. THỜI GIAN GIAO HOA -->
            <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border-0">
                <h5 class="fw-bold mb-3 text-primary-custom">Thời gian giao hoa</h5>

                <div class="mb-3">
                    <label class="form-label small text-muted fw-semibold mb-2">Chọn ngày giao <span class="text-danger">*</span></label>
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="delivery_date_option" id="dateToday" value="today" autocomplete="off" checked onchange="handleDateOptionChange('today')">
                            <label class="btn btn-outline-burgundy w-100 rounded-3 py-2 small fw-semibold" for="dateToday">Hôm nay</label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="delivery_date_option" id="dateTomorrow" value="tomorrow" autocomplete="off" onchange="handleDateOptionChange('tomorrow')">
                            <label class="btn btn-outline-burgundy w-100 rounded-3 py-2 small fw-semibold" for="dateTomorrow">Ngày mai</label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="delivery_date_option" id="dateOther" value="other" autocomplete="off" onchange="handleDateOptionChange('other')">
                            <label class="btn btn-outline-burgundy w-100 rounded-3 py-2 small fw-semibold" for="dateOther">Khác</label>
                        </div>
                    </div>
                    <div class="mt-2 d-flex align-items-center gap-2 text-primary-custom small fw-semibold" id="selectedDateDisplayBox">
                        <i class="fa-regular fa-calendar"></i>
                        <span id="formattedDateLabel">Đang tải ngày...</span>
                    </div>
                    <div id="customDateInputWrapper" class="mt-2" style="display: none;">
                        <input type="date" id="customDeliveryDateInput" class="form-control rounded-3 bg-light border-0 shadow-none small" onchange="handleCustomDateInput(this.value)">
                    </div>
                    <input type="hidden" name="delivery_date" id="finalDeliveryDate" value="">
                </div>

                <div class="mt-4">
                    <label class="form-label small text-muted fw-semibold mb-2">Chọn giờ giao <span class="text-danger">*</span></label>
                    <input type="hidden" name="delivery_time" id="finalDeliveryTime" required>

                    <div id="timeSlotsGridWrapper" class="time-slots-wrapper">
                        <div class="row g-2" id="timeSlotsRow">
                            @foreach($timeSlots as $slot)
                                <div class="col-4">
                                    <button type="button" class="btn btn-time-slot w-100 rounded-3 py-2 small fw-medium" data-time="{{ $slot }}" onclick="selectTimeSlot(this, '{{ $slot }}')">
                                        {{ $slot }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. NGƯỜI ĐẶT & NGƯỜI NHẬN -->
            <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border-0">
                <div class="mb-4">
                    <h5 class="fw-bold mb-3 text-primary-custom">Người đặt</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <input type="text" name="sender_name" id="senderName" class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small" placeholder="Tên người đặt *" value="{{ Auth::user()->name ?? '' }}" oninput="syncReceiverIfChecked()" required>
                        </div>
                        <div class="col-md-6">
                            <input type="tel" name="sender_phone" id="senderPhone" class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small" placeholder="Số điện thoại *" value="{{ Auth::user()->phone ?? '' }}" oninput="syncReceiverIfChecked()" required>
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="fw-bold mb-0 text-primary-custom">Người nhận</h5>
                        <div class="form-check m-0">
                            <input class="form-check-input custom-checkbox shadow-none" type="checkbox" id="sameAsSender" onchange="copySenderInfo(this)">
                            <label class="form-check-label small fw-semibold cursor-pointer text-dark" for="sameAsSender">
                                Là người đặt <span class="text-muted fw-normal">(tuỳ chọn)</span>
                            </label>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <input type="text" name="recipient_name" id="receiverName" class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small" placeholder="Tên người nhận *" required>
                        </div>
                        <div class="col-md-6">
                            <input type="tel" name="recipient_phone" id="receiverPhone" class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small" placeholder="Số điện thoại người nhận *" required>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-2 text-primary-custom">Email liên hệ</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <input type="email" name="email" id="senderEmail"
                                   class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small"
                                   placeholder="Email nhận chi tiết đơn & hóa đơn (không bắt buộc)"
                                   value="{{ Auth::user()->email ?? '' }}">
                        </div>
                        <div class="mt-1 text-muted small fst-italic">
                            Nếu để trống email, cửa hàng sẽ liên hệ qua số điện thoại đặt hàng. Đăng nhập để xem và theo dõi đơn hàng của bạn.
                        </div>
                    </div>

                    <h5 class="fw-bold mb-2 text-primary-custom">Địa chỉ giao hàng</h5>
                    <div class="mb-0">
                        <input type="text" name="address" id="addressInput" class="form-control rounded-3 px-3 py-2.5 bg-light border-0 shadow-none small" placeholder="Địa chỉ giao hàng: số nhà, đường, phường, quận *" required>
                    </div>
                </div>
            </div>

            <!-- 4. PHÍ GIAO HÀNG -->
            <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border-0">
                <h5 class="fw-bold mb-3 text-primary-custom">Phí giao hàng</h5>
                <div class="d-flex flex-column gap-2.5 small" id="shippingOptionsList">
                    @foreach($shippingZones as $index => $zone)
                        <div class="form-check">
                            <input class="form-check-input custom-checkbox" type="radio" name="shipping_fee_option"
                                   id="{{ $zone['id'] ?? ('ship_zone_' . $index) }}"
                                   value="{{ $zone['fee'] }}"
                                   data-base-fee="{{ $zone['fee'] }}"
                                   data-inner-city="{{ !empty($zone['inner_city']) ? '1' : '0' }}"
                                   data-contact-only="{{ !empty($zone['contact_only']) ? '1' : '0' }}"
                                   {{ $index === 0 ? 'checked' : '' }} onchange="calculateTotal()">
                            <label class="form-check-label text-dark cursor-pointer" for="{{ $zone['id'] ?? ('ship_zone_' . $index) }}">
                                {{ $zone['label'] }}: <strong class="price-number shipping-zone-price">{{ number_format($zone['fee'], 0, ',', '.') }} ₫</strong>
                            </label>
                        </div>
                    @endforeach
                    <div class="form-check">
                        <input class="form-check-input custom-checkbox" type="radio" name="shipping_fee_option" id="ship_pickup" value="0" {{ count($shippingZones) === 0 ? 'checked' : '' }} onchange="calculateTotal()">
                        <label class="form-check-label text-dark fw-bold cursor-pointer text-primary-custom" for="ship_pickup">
                            Lấy tại cửa hàng
                        </label>
                    </div>
                </div>
            </div>

            <!-- 5. TỔNG TIỀN & NÚT ĐẶT HÀNG -->
            <div class="glass-blur-card p-4 mb-4 shadow-sm rounded-4 bg-white border-0">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-5">Tổng cộng</span>
                    <span class="price-number text-primary-custom fs-3 fw-bold" id="grandTotalDisplay">0 ₫</span>
                </div>
                <p class="text-muted small mb-4">
                    Tạm tính · Phương thức thanh toán: Chuyển khoản ngân hàng
                </p>

                <button type="submit" id="submitOrderBtn" class="btn btn-primary-custom w-100 py-3 fw-bold text-uppercase fs-6 shadow-sm rounded-pill">
                    Đặt hàng
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/app.js'])
<script>
    const PAYMENT_PAGE_URL = "{{ route('checkout.payment') }}";
    const MIN_ADVANCE_MINUTES_TODAY = 120; // Đơn trong hôm nay phải đặt trước 2 tiếng
    let cartItemsData = [];
    let isBuyNowMode = false;
    let currentGrandTotal = 0;

    function apiHeaders(includeJson = false) {
        const token = localStorage.getItem('auth_token') || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        return {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(includeJson ? { 'Content-Type': 'application/json' } : {}),
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            ...(token ? { 'Authorization': 'Bearer ' + token } : {})
        };
    }

    function toIsoDate(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatVietnameseDate(dateObj) {
        const days = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
        const dd = String(dateObj.getDate()).padStart(2, '0');
        const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
        return `${days[dateObj.getDay()]}, ${dd}/${mm}/${dateObj.getFullYear()}`;
    }

    function resolveProductImage(rawImage) {
        if (!rawImage) return '';
        if (rawImage.startsWith('http://') || rawImage.startsWith('https://')) return rawImage;
        const cleanPath = rawImage.replace(/^(\/storage\/images\/|\/storage\/|\/images\/|storage\/images\/|storage\/|images\/)+/, '');
        return '/storage/images/' + cleanPath;
    }

    document.addEventListener("DOMContentLoaded", function() {
        const token = localStorage.getItem('auth_token');
        const userInfo = localStorage.getItem('user_info');
        if (!token || !userInfo) {
            alert('Cần đăng nhập trước khi đặt hàng.');
            window.location.href = '/login';
            return;
        }

        handleDateOptionChange('today');
        setInterval(updateTimeSlotsAvailability, 60000);

        const productId = new URLSearchParams(window.location.search).get('product_id');
        isBuyNowMode = !!productId;
        loadCheckoutDataFromBackend(productId);
    });

  async function loadCheckoutDataFromBackend(productId) {
    try {
        const res = await window.apiService.getCartSummary(productId);
        const result = res?.data ?? res;
        const itemsList = result?.items || result?.data || result?.cart || [];
        cartItemsData = (result?.success && itemsList.length > 0) ? itemsList : [];
    } catch (error) {
        console.error('Lỗi tải dữ liệu checkout từ API:', error);
        cartItemsData = [];
    }
    renderCheckoutItems();
    calculateTotal();
}

    function renderCheckoutItems() {
        const container = document.getElementById('checkoutItemsList');
        const submitBtn = document.getElementById('submitOrderBtn');

        if (!cartItemsData || cartItemsData.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 px-3">
                    <div class="alert alert-warning border-0 rounded-4 shadow-sm py-3 mb-3 text-start small" style="background-color: #fef3c7; color: #92400e;">
                        <i class="fa-solid fa-triangle-exclamation me-2 fs-6"></i><strong>Giỏ hàng trống:</strong> Không có sản phẩm nào trong giỏ hàng.
                    </div>
                    <a href="/cart" class="btn btn-sm btn-outline-custom rounded-pill px-4 fw-semibold me-2">Xem lại giỏ hàng</a>
                    <a href="/products" class="btn btn-sm btn-primary-custom rounded-pill px-4 fw-semibold">Chọn mẫu hoa khác</a>
                </div>
            `;
            submitBtn.disabled = true;
            return;
        }

        submitBtn.disabled = false;
        container.innerHTML = cartItemsData.map((item, index) => {
            const itemPrice = Number(item.price || 0);
            const originalPrice = Number(item.original_price || 0);
            const hasDiscount = originalPrice > itemPrice && itemPrice > 0;
            const itemTotal = itemPrice * Number(item.quantity);
            const imgSrc = resolveProductImage(item.image);
            return `
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 ${index > 0 ? 'border-top pt-3 mt-2' : ''}">
                    <div class="d-flex align-items-center gap-3">
                        ${imgSrc ? `<img src="${imgSrc}" class="rounded-3 object-fit-cover border shadow-sm" style="width: 65px; height: 65px;" alt="${item.name}">` : `<div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted" style="width: 65px; height: 65px;"><i class="fa-solid fa-seedling"></i></div>`}
                        <div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 0.95rem;">${item.name}</h6>
                            <div class="d-flex align-items-baseline gap-2 small mb-1">
                                <span class="${hasDiscount ? 'text-primary-custom fw-semibold' : 'text-muted'}">${itemPrice.toLocaleString('vi-VN')} ₫</span>
                                ${hasDiscount ? `<span class="text-muted text-decoration-line-through">${originalPrice.toLocaleString('vi-VN')} ₫</span>` : ''}
                            </div>
                            <div class="d-flex align-items-center gap-2 text-muted small">
                                <span>SL: <strong class="text-dark">${item.quantity}</strong></span>
                                <div class="btn-group btn-group-sm ms-2">
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 border-0 bg-light" onclick="updateItemQuantity(${index}, -1)">-</button>
                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 border-0 bg-light" onclick="updateItemQuantity(${index}, 1)">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <span class="fw-bold price-number text-dark fs-5">${itemTotal.toLocaleString('vi-VN')} ₫</span>
                </div>
            `;
        }).join('');
    }

    async function updateItemQuantity(index, delta) {
        const item = cartItemsData[index];
        if (!item) return;
        const newQty = Number(item.quantity) + delta;
        if (newQty < 1) return;

        item.quantity = newQty;
        renderCheckoutItems();
        calculateTotal();

        if (!isBuyNowMode && item.cart_id) {
            try {
                await fetch(`/api/cart/${item.cart_id}`, {
                    method: 'PUT',
                    headers: apiHeaders(true),
                    credentials: 'same-origin',
                    body: JSON.stringify({ quantity: newQty })
                });
            } catch (error) {
                console.error('Không thể đồng bộ số lượng giỏ hàng ngầm:', error);
            }
        }
    }

const FREE_SHIP_INNER_CITY_THRESHOLD = 1000000;

function getItemsSubtotal() {
    return cartItemsData.reduce((sum, item) => sum + (Number(item.price) * Number(item.quantity)), 0);
}

function getActiveShippingFee(itemsSubtotal = getItemsSubtotal()) {
    const selected = document.querySelector('input[name="shipping_fee_option"]:checked');
    if (!selected) return 0;

    const baseFee = parseFloat(selected.getAttribute('data-base-fee') ?? selected.value ?? 0) || 0;
    const isInnerCity = selected.getAttribute('data-inner-city') === '1';
    const isContactOnly = selected.getAttribute('data-contact-only') === '1';

    if (isContactOnly) return 0;
    if (isInnerCity && itemsSubtotal >= FREE_SHIP_INNER_CITY_THRESHOLD) return 0;
    return baseFee;
}

function calculateTotal() {
    const itemsSubtotal = getItemsSubtotal();
    const selected = document.querySelector('input[name="shipping_fee_option"]:checked');
    const isInnerCity = selected?.getAttribute('data-inner-city') === '1';
    const isContactOnly = selected?.getAttribute('data-contact-only') === '1';
    const qualifyFreeShip = isInnerCity && itemsSubtotal >= FREE_SHIP_INNER_CITY_THRESHOLD;

    document.querySelectorAll('input[name="shipping_fee_option"]').forEach(radio => {
        const labelPrice = radio.closest('.form-check')?.querySelector('.shipping-zone-price');
        if (!labelPrice) return;
        const baseFee = parseFloat(radio.getAttribute('data-base-fee') || 0);
        const inner = radio.getAttribute('data-inner-city') === '1';
        if (inner && itemsSubtotal >= FREE_SHIP_INNER_CITY_THRESHOLD) {
            labelPrice.innerHTML = `<span class="text-success fw-semibold">Miễn phí ship</span> <span class="text-muted text-decoration-line-through small">${baseFee.toLocaleString('vi-VN')} ₫</span>`;
        } else {
            labelPrice.textContent = baseFee.toLocaleString('vi-VN') + ' ₫';
        }
    });

    const shippingFee = getActiveShippingFee(itemsSubtotal);
    currentGrandTotal = Math.round(itemsSubtotal + shippingFee);

    const feeDisplayEl = document.getElementById('shippingFeeDisplay');
    if (feeDisplayEl) {
        if (isContactOnly) {
            feeDisplayEl.textContent = 'Liên hệ';
        } else if (qualifyFreeShip) {
            feeDisplayEl.textContent = 'Miễn phí ship (0 ₫)';
        } else {
            feeDisplayEl.textContent = shippingFee.toLocaleString('vi-VN') + ' ₫';
        }
    }

    document.getElementById('grandTotalDisplay').innerText = currentGrandTotal.toLocaleString('vi-VN') + ' ₫';
}

    function isSelectedDateToday() {
        if (document.getElementById('dateToday')?.checked) return true;
        const customInput = document.getElementById('customDeliveryDateInput');
        if (document.getElementById('dateOther')?.checked && customInput?.value) {
            return customInput.value === toIsoDate(new Date());
        }
        return false;
    }

    function isSlotInPastForToday(slotStr, nowDate = new Date()) {
        const [h, m] = (slotStr || '').split(':').map(Number);
        if (Number.isNaN(h) || Number.isNaN(m)) return false;

        const slotMinutes = h * 60 + m;
        const earliestAllowedMinutes = nowDate.getHours() * 60 + nowDate.getMinutes() + MIN_ADVANCE_MINUTES_TODAY;
        return slotMinutes < earliestAllowedMinutes;
    }

    function updateTimeSlotsAvailability() {
        const now = new Date();
        const isToday = isSelectedDateToday();
        const timeInput = document.getElementById('finalDeliveryTime');
        let hasAvailableSlot = false;

        document.querySelectorAll('.btn-time-slot').forEach(btn => {
            const slotValue = btn.getAttribute('data-time') || btn.textContent.trim();
            const isPast = isToday && isSlotInPastForToday(slotValue, now);

            btn.disabled = isPast;
            btn.classList.toggle('time-slot-disabled', isPast);

            if (isPast) {
                if (btn.classList.contains('active')) {
                    btn.classList.remove('active');
                    if (timeInput && timeInput.value === slotValue) timeInput.value = '';
                }
            } else {
                hasAvailableSlot = true;
            }
        });

        let notice = document.getElementById('noAvailableSlotNotice');
        const gridWrapper = document.getElementById('timeSlotsGridWrapper');
        if (!notice && gridWrapper) {
            notice = document.createElement('div');
            notice.id = 'noAvailableSlotNotice';
            notice.className = 'alert alert-warning py-2 px-3 rounded-3 small mt-2 border-0 d-none';
            notice.innerHTML = '<i class="fa-solid fa-clock me-1"></i> Đơn giao trong hôm nay cần đặt trước ít nhất <strong>2 tiếng</strong>. Hiện không còn khung giờ phù hợp cho hôm nay, vui lòng chọn <strong>Ngày mai</strong> hoặc <strong>Khác</strong>.';
            gridWrapper.insertAdjacentElement('afterend', notice);
        }
        if (notice) notice.classList.toggle('d-none', hasAvailableSlot);
    }

    function handleDateOptionChange(option) {
        const displayBox = document.getElementById('selectedDateDisplayBox');
        const formattedLabel = document.getElementById('formattedDateLabel');
        const customWrapper = document.getElementById('customDateInputWrapper');
        const customInput = document.getElementById('customDeliveryDateInput');
        const finalDateInput = document.getElementById('finalDeliveryDate');
        const timeGrid = document.getElementById('timeSlotsGridWrapper');

        timeGrid.style.animation = 'none';
        timeGrid.offsetHeight;
        timeGrid.style.animation = 'fadeInSlide 0.25s ease-out';

        const today = new Date();
        if (option === 'today' || option === 'tomorrow') {
            customWrapper.style.display = 'none';
            displayBox.style.display = 'flex';
            const targetDate = new Date(today);
            if (option === 'tomorrow') targetDate.setDate(today.getDate() + 1);
            const text = formatVietnameseDate(targetDate);
            formattedLabel.innerText = text;
            finalDateInput.value = text;
        } else {
            displayBox.style.display = 'none';
            customWrapper.style.display = 'block';
            const todayIso = toIsoDate(today);
            customInput.min = todayIso;
            if (!customInput.value) customInput.value = todayIso;
            handleCustomDateInput(customInput.value);
            return;
        }

        updateTimeSlotsAvailability();
    }

    function handleCustomDateInput(dateString) {
        if (!dateString) return;
        const [year, month, day] = dateString.split('-');
        document.getElementById('finalDeliveryDate').value = formatVietnameseDate(new Date(year, month - 1, day));
        updateTimeSlotsAvailability();
    }

    function selectTimeSlot(buttonEl, timeValue) {
        if (!buttonEl || buttonEl.disabled) return;
        document.querySelectorAll('.btn-time-slot').forEach(btn => btn.classList.remove('active'));
        buttonEl.classList.add('active');
        document.getElementById('finalDeliveryTime').value = timeValue;
    }

    function toggleSection(sectionId) {
        const el = document.getElementById(sectionId);
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
    }

    function copySenderInfo(checkbox) {
        const receiverName = document.getElementById('receiverName');
        const receiverPhone = document.getElementById('receiverPhone');
        receiverName.value = checkbox.checked ? document.getElementById('senderName').value : '';
        receiverPhone.value = checkbox.checked ? document.getElementById('senderPhone').value : '';
    }

    function syncReceiverIfChecked() {
        if (document.getElementById('sameAsSender')?.checked) {
            document.getElementById('receiverName').value = document.getElementById('senderName').value;
            document.getElementById('receiverPhone').value = document.getElementById('senderPhone').value;
        }
    }

    function showToast(message) {
        const toastEl = document.getElementById('successToast');
        document.getElementById('toastMessage').innerText = message;
        toastEl.style.display = 'block';
        setTimeout(() => { toastEl.style.display = 'none'; }, 3000);
    }

async function handleCheckout(event) {
    event.preventDefault();
    updateTimeSlotsAvailability();

    const form = document.getElementById('checkoutForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const selectedTime = document.getElementById('finalDeliveryTime').value;
    const selectedSlotBtn = selectedTime ? document.querySelector(`.btn-time-slot[data-time="${selectedTime}"]`) : null;
    if (!selectedTime || !selectedSlotBtn || selectedSlotBtn.disabled) {
        alert('Vui lòng chọn khung giờ giao hoa hợp lệ!');
        return;
    }

    if (cartItemsData.length === 0) {
        alert('Giỏ hàng của bạn đang trống!');
        return;
    }

    const submitBtn = document.getElementById('submitOrderBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-2"></i>Đang xử lý đơn hàng...`;

    const senderPhone = document.getElementById('senderPhone').value.trim();
    const emailInput = document.getElementById('senderEmail')?.value.trim() || '';

    const selectedShippingRadio = document.querySelector('input[name="shipping_fee_option"]:checked');
    const selectedShippingZoneId = selectedShippingRadio?.id || 'ship_pickup';

    const orderPayload = {
        sender_name: document.getElementById('senderName').value.trim(),
        sender_phone: senderPhone,
        email: emailInput !== '' ? emailInput : null,
        recipient_name: document.getElementById('receiverName').value.trim(),
        recipient_phone: document.getElementById('receiverPhone').value.trim(),
        address: document.getElementById('addressInput').value.trim(),
        delivery_date: document.getElementById('finalDeliveryDate').value,
        delivery_time: selectedTime,
        shipping_zone_id: selectedShippingZoneId,
        shipping_fee: getActiveShippingFee(),
        card_message: document.getElementById('cardMessageInput')?.value.trim() || null,
        note: document.getElementById('noteInput')?.value.trim() || null,
        items: cartItemsData.map(item => ({
            id: item.id,
            name: item.name,
            price: Number(item.price),
            quantity: Number(item.quantity),
            image: item.image || null
        })),
        is_buy_now: isBuyNowMode
    };

    try {
        const res = await window.apiService.submitOrder(orderPayload);
        const result = res?.data ?? res;

        if (res?.ok !== false && result?.success) {
            showToast('Đã tạo đơn hàng thành công!');
            localStorage.removeItem('cart');
            localStorage.removeItem('baf_cart');
            sessionStorage.removeItem('baf_paid_order');

            sessionStorage.setItem('baf_active_order', JSON.stringify({
                orderId: result.order_id,
                orderCode: result.order_code || 'BAF-ORDER',
                senderPhone: senderPhone,
                totalAmount: Number(result.total_price ?? currentGrandTotal),
                message: result.message || 'Vui lòng quét mã QR bên dưới để hoàn tất thanh toán. Tiệm hoa sẽ xác nhận và liên hệ giao đơn trong thời gian sớm nhất.',
                timestamp: Date.now(),
timeoutSeconds: {{ (int) (config('baflorist.payment.timeout_seconds') ?? config('baflorist.payment.timeout') ?? 0) }}            }));

            window.location.href = PAYMENT_PAGE_URL;
        } else {
            if (result?.login_required) {
                alert('Cần đăng nhập trước khi đặt hàng.');
                window.location.href = '/login';
                return;
            }
            alert(result?.message || 'Không thể đặt hàng, vui lòng kiểm tra lại thông tin.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Đặt hàng';
        }
    } catch (error) {
        console.error('Lỗi đặt hàng:', error);
        alert('Có lỗi xảy ra khi gửi đơn hàng. Vui lòng thử lại.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Đặt hàng';
    }
}
</script>
@endpush