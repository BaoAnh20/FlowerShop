@extends('layouts.app')

@section('title', 'Thanh Toán Mã QR - BAFlorist')

@section('content')
<div class="container py-5" style="max-width: 720px;">
    <div id="successCompleteContainer" class="glass-blur-card p-4 p-md-5 shadow-sm rounded-4 bg-white border-0 text-center">
        <div class="mb-3">
            <span class="fa-stack fa-2x text-primary-custom">
                <i class="fa-solid fa-circle fa-stack-2x" style="color: var(--burgundy-subtle);"></i>
                <i class="fa-solid fa-check fa-stack-1x" style="color: var(--burgundy-primary);"></i>
            </span>
        </div>
        <h3 class="fw-bold text-primary-custom mb-2">Thanh Toán Ngay</h3>
        <div class="alert alert-danger py-2 px-3 rounded-3 small mb-3 border-0" id="countdownAlertBox" style="background-color: #fdf2f2; color: #991b1b;">
            <i class="fa-solid fa-clock me-1"></i> Đơn hàng sẽ tự động hủy nếu không thanh toán trong:
            <strong class="fs-6" id="countdownTimer">--:--</strong>
            phút
        </div>
        <p class="text-muted small mb-1" id="orderCodeRow">
            Mã đơn hàng của bạn: <strong class="text-dark fs-6" id="createdOrderCodeDisplay"></strong>
        </p>
        <p class="text-muted small mb-4 mx-auto" id="orderNotifyText" style="max-width: 460px;">
            Vui lòng quét mã QR bên dưới để hoàn tất thanh toán. Hệ thống sẽ tự động xác nhận ngay khi nhận được chuyển khoản.
        </p>

        <!-- KHUNG QR HIỂN THỊ SAU KHI ĐẶT HÀNG -->
        <div id="qrCodeContainer" class="p-4 mb-4 rounded-4 bg-light border text-center mx-auto" style="max-width: 460px; border-style: dashed !important; border-color: var(--burgundy-primary) !important;">
            <h6 class="fw-bold text-primary-custom mb-2">Quét mã QR để chuyển khoản 100%</h6>
            <p class="text-muted small mb-3">Sử dụng ứng dụng Ngân hàng hoặc MoMo để quét mã</p>

            <div class="bg-white p-3 rounded-4 d-inline-block shadow-sm border mb-3">
                <img src="" alt="QR Chuyển Khoản" class="img-fluid rounded-2" style="max-width: 210px; height: auto;" id="qrImage">
            </div>

            <div class="small text-secondary bg-white p-3 rounded-3 text-start border-0 shadow-sm mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <span>Ngân hàng:</span>
                    <strong class="text-dark" id="qrBankDisplay"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Số tài khoản:</span>
                    <strong class="text-dark" id="qrAccountDisplay"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Chủ tài khoản:</span>
                    <strong class="text-dark" id="qrAccountNameDisplay"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Số tiền chuyển khoản:</span>
                    <strong class="text-danger price-number" id="qrAmountDisplay"></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Nội dung chuyển khoản:</span>
                    <strong class="text-primary-custom" id="qrMemoDisplay"></strong>
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-center gap-2 small text-muted">
                <span id="paymentPollStatus">
                    <i class="fa-solid fa-spinner fa-spin me-1 text-primary-custom"></i> Đang chờ thanh toán...
                </span>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-center gap-3 flex-wrap">
            <a href="/products" class="btn btn-primary-custom rounded-pill px-4 py-2 fw-semibold small text-decoration-none text-white shadow-sm d-inline-flex align-items-center justify-content-center" style="height: 44px;">
                <i class="fa-solid fa-spa me-2"></i> Xem thêm các sản phẩm khác
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-custom rounded-pill px-4 py-2 fw-semibold small text-decoration-none d-inline-flex align-items-center justify-content-center" style="height: 44px;">
                <i class="fa-solid fa-house me-2"></i> Về trang chủ
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const CONFIG_TIMEOUT_SECONDS = {{ (int) (config('baflorist.payment.timeout_seconds') ?? config('baflorist.payment.timeout') ?? 0) }};
    const PAYMENT_POLL_INTERVAL_MS = {{ (int) (config('baflorist.payment.poll_interval_ms') ?? 3000) }};
    const ACTIVE_ORDER_STORAGE_KEY = 'baf_active_order';
    const PAID_ORDER_STORAGE_KEY = 'baf_paid_order';

    const PAYMENT_CONFIG = {
        bankId: @json(config('baflorist.bank.id') ?? config('baflorist.payment.bank_id') ?? ''),
        accountNo: @json(config('baflorist.bank.account_no') ?? config('baflorist.payment.account_no') ?? ''),
        accountName: @json(config('baflorist.bank.account_name') ?? config('baflorist.payment.account_name') ?? '')
    };

    let countdownInterval = null;
    let pollInterval = null;
    let isCheckingPayment = false;
    let isPaymentCompleted = false;
    let isPaymentExpired = false;
    let isHandlingPaymentTimeout = false;

    function stopTimers() {
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    }

    function setOrderMetaVisibility(showCodeRow, showNotifyText) {
        const orderCodeRow = document.getElementById('orderCodeRow');
        if (orderCodeRow) {
            orderCodeRow.style.display = showCodeRow ? '' : 'none';
        }

        const notifyEl = document.getElementById('orderNotifyText');
        if (notifyEl) {
            notifyEl.style.display = showNotifyText ? '' : 'none';
        }
    }

    function generatePaymentQR(orderData) {
        const orderCode = orderData.orderCode || '';
        const senderPhone = orderData.senderPhone || '';
        const totalAmount = Number(orderData.totalAmount || 0);

        const bankId = orderData.bankId || PAYMENT_CONFIG.bankId || '';
        const accountNo = orderData.accountNo || PAYMENT_CONFIG.accountNo || '';
        const accountName = orderData.accountName || PAYMENT_CONFIG.accountName || '';

        const cleanPhone = String(senderPhone || '').replace(/\D/g, '').trim();
        const normalizedOrderCode = String(orderCode || '').trim().toUpperCase();
        const memoText = cleanPhone
            ? `${normalizedOrderCode}-${cleanPhone}`
            : normalizedOrderCode;
        const encodedMemo = encodeURIComponent(memoText);
        const encodedAccountName = encodeURIComponent(accountName);

        setOrderMetaVisibility(Boolean(normalizedOrderCode), true);

        const codeDisplay = document.getElementById('createdOrderCodeDisplay');
        if (codeDisplay) codeDisplay.innerText = normalizedOrderCode;

        document.getElementById('qrBankDisplay').innerText = bankId;
        document.getElementById('qrAccountDisplay').innerText = accountNo;
        document.getElementById('qrAccountNameDisplay').innerText = accountName;
        document.getElementById('qrAmountDisplay').innerText = totalAmount.toLocaleString('vi-VN') + ' ₫';
        document.getElementById('qrMemoDisplay').innerText = memoText;

        const qrImageEl = document.getElementById('qrImage');
        if (bankId && accountNo && totalAmount > 0) {
            qrImageEl.src = `https://img.vietqr.io/image/${encodeURIComponent(bankId)}-${encodeURIComponent(accountNo)}-compact2.png?amount=${totalAmount}&addInfo=${encodedMemo}&accountName=${encodedAccountName}`;
        } else {
            qrImageEl.removeAttribute('src');
        }
    }

    function startPaymentCountdown(durationInSeconds, onExpireCallback) {
        let timer = Math.max(0, Number(durationInSeconds) || 0);
        const display = document.getElementById('countdownTimer');

        if (countdownInterval) clearInterval(countdownInterval);

        const renderTime = (sec) => {
            const minutes = String(Math.floor(sec / 60)).padStart(2, '0');
            const seconds = String(sec % 60).padStart(2, '0');
            if (display) display.innerText = `${minutes}:${seconds}`;
        };

        renderTime(timer);

        countdownInterval = setInterval(function () {
            if (isPaymentCompleted) {
                stopTimers();
                return;
            }
            timer -= 1;
            if (timer < 0) {
                clearInterval(countdownInterval);
                countdownInterval = null;
                if (typeof onExpireCallback === 'function') {
                    onExpireCallback();
                }
                return;
            }
            renderTime(timer);
        }, 1000);
    }

    function renderPaymentSuccess(orderCode, senderPhone = '', fromReload = false) {
        if (isPaymentCompleted) return;
        isPaymentCompleted = true;
        stopTimers();

        const normalizedCode = String(orderCode || '').trim().toUpperCase();

        let fallbackPhone = senderPhone;
        try {
            const rawSaved = sessionStorage.getItem(ACTIVE_ORDER_STORAGE_KEY);
            if (!fallbackPhone && rawSaved) {
                fallbackPhone = JSON.parse(rawSaved)?.senderPhone || '';
            }
        } catch (e) {}

        sessionStorage.removeItem(ACTIVE_ORDER_STORAGE_KEY);

        if (!fromReload && normalizedCode) {
            try {
                sessionStorage.setItem(PAID_ORDER_STORAGE_KEY, JSON.stringify({
                    orderCode: normalizedCode,
                    senderPhone: fallbackPhone || '',
                    timestamp: Date.now()
                }));
            } catch (e) {}
        }

        setOrderMetaVisibility(Boolean(normalizedCode), Boolean(normalizedCode));

        const codeDisplay = document.getElementById('createdOrderCodeDisplay');
        if (codeDisplay && normalizedCode) codeDisplay.innerText = normalizedCode;

        const countdownBox = document.getElementById('countdownAlertBox');
        if (countdownBox) countdownBox.style.display = 'none';

        const notifyEl = document.getElementById('orderNotifyText');
        if (notifyEl && normalizedCode) {
            notifyEl.textContent = `Đơn hàng ${normalizedCode} đã được thanh toán thành công.`;
        }

        const isAuthenticated = @json(Auth::check()) || Boolean(localStorage.getItem('auth_token'));
        const lookupParams = new URLSearchParams();
        if (normalizedCode) lookupParams.set('order_code', normalizedCode);
        if (fallbackPhone) lookupParams.set('phone', fallbackPhone);

        const viewOrderUrl = isAuthenticated
            ? '/orders'
            : `/orders/lookup${lookupParams.toString() ? '?' + lookupParams.toString() : ''}`;

        const qrContainer = document.getElementById('qrCodeContainer');
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="text-center py-4 px-3">
                    <i class="fa-solid fa-circle-check text-success fs-1 mb-3"></i>
                    <h5 class="fw-bold text-success mb-2" style="font-family: var(--font-heading);">Thanh Toán Thành Công</h5>
                    <p class="text-muted small mb-4">
                        Hệ thống đã ghi nhận giao dịch cho đơn hàng <strong>${normalizedCode}</strong>. Tiệm hoa đang chuẩn bị đơn hàng cho bạn.
                    </p>
                    <a href="${viewOrderUrl}" class="btn btn-primary-custom rounded-pill px-4 py-2 small fw-semibold text-decoration-none text-white">
                        <i class="fa-solid fa-receipt me-1"></i> Xem đơn hàng
                    </a>
                </div>
            `;
        }
    }

    async function checkPaymentStatusOnce(orderCode) {
        if (!orderCode || isCheckingPayment || isPaymentCompleted) return;
        if (!window.apiService || typeof window.apiService.getPaymentStatus !== 'function') return;

        isCheckingPayment = true;
        const statusEl = document.getElementById('paymentPollStatus');
        try {
            const res = await window.apiService.getPaymentStatus(orderCode);
            const paymentStatus = String(res?.data?.payment_status || '').toLowerCase();
            const orderStatus = String(res?.data?.order_status || '').toLowerCase();
            if (res?.ok && paymentStatus === 'paid') {
                if (orderStatus === 'cancelled') {
                    renderLatePaymentReview(res.data.order_code || orderCode);
                } else {
                    renderPaymentSuccess(res.data.order_code || orderCode);
                }
            } else if (res?.ok && (paymentStatus === 'failed' || orderStatus === 'cancelled')) {
                renderPaymentExpired();
            } else if (statusEl) {
                statusEl.innerHTML = res?.ok
                    ? '<i class="fa-solid fa-spinner fa-spin me-1 text-primary-custom"></i> Đang chờ thanh toán...'
                    : '<i class="fa-solid fa-rotate me-1"></i> Đang thử kết nối lại...';
            }
        } catch (err) {
            if (statusEl) {
                statusEl.innerHTML = '<i class="fa-solid fa-rotate me-1"></i> Đang thử kết nối lại...';
            }
        } finally {
            isCheckingPayment = false;
        }
    }

    function startPaymentPolling(orderCode) {
        if (pollInterval) clearInterval(pollInterval);
        checkPaymentStatusOnce(orderCode);
        pollInterval = setInterval(() => {
            checkPaymentStatusOnce(orderCode);
        }, PAYMENT_POLL_INTERVAL_MS);
    }

    function renderPaymentExpired() {
        if (isPaymentCompleted || isPaymentExpired) return;
        isPaymentExpired = true;
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }

        setOrderMetaVisibility(false, false);

        const countdownBox = document.getElementById('countdownAlertBox');
        if (countdownBox) countdownBox.style.display = 'none';

        const qrContainer = document.getElementById('qrCodeContainer');
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="text-center py-4 px-3">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h5 class="fw-bold text-danger mb-2" style="font-family: var(--font-heading);">Đã Hết Thời Gian Thanh Toán</h5>
                    <p class="text-muted small mb-4">
                        Đơn hàng đã hết hạn. Nếu bạn đã chuyển khoản, hệ thống vẫn đang chờ ngân hàng xác nhận. Vui lòng không chuyển khoản lần nữa.
                    </p>
                    <p class="text-muted small mb-3" id="paymentPollStatus">Đang kiểm tra xác nhận giao dịch...</p>
                    <a href="/products" class="btn btn-primary-custom rounded-pill px-4 py-2 small fw-semibold text-decoration-none text-white">
                        <i class="fa-solid fa-arrow-rotate-left me-1"></i> Chọn mua lại sản phẩm
                    </a>
                </div>
            `;
        }
    }

    function renderLatePaymentReview(orderCode) {
        if (isPaymentCompleted) return;
        isPaymentCompleted = true;
        stopTimers();

        const code = String(orderCode || '').trim().toUpperCase();
        const qrContainer = document.getElementById('qrCodeContainer');
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="text-center py-4 px-3">
                    <i class="fa-solid fa-circle-check text-success fs-1 mb-3"></i>
                    <h5 class="fw-bold text-success mb-2" style="font-family: var(--font-heading);">Đã Nhận Được Thanh Toán</h5>
                    <p class="text-muted small mb-2">
                        Ngân hàng đã xác nhận khoản thanh toán cho đơn <strong id="latePaymentOrderCode"></strong>.
                    </p>
                    <p class="text-muted small mb-4">
                        Đơn đã hết hạn trước khi nhận xác nhận nên cửa hàng cần kiểm tra và liên hệ bạn để xử lý. Vui lòng không thanh toán lần nữa.
                    </p>
                    <a href="/products" class="btn btn-primary-custom rounded-pill px-4 py-2 small fw-semibold text-decoration-none text-white">
                        <i class="fa-solid fa-spa me-1"></i> Tiếp tục mua sắm
                    </a>
                </div>
            `;
            const orderCodeEl = document.getElementById('latePaymentOrderCode');
            if (orderCodeEl) orderCodeEl.textContent = code;
        }

        const countdownBox = document.getElementById('countdownAlertBox');
        if (countdownBox) countdownBox.style.display = 'none';
        setOrderMetaVisibility(false, false);
    }

    async function handlePaymentTimeout() {
        if (isPaymentCompleted || isHandlingPaymentTimeout) return;
        isHandlingPaymentTimeout = true;

        const statusEl = document.getElementById('paymentPollStatus');
        if (statusEl) {
            statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang xác nhận trạng thái đơn hàng...';
        }

        try {
            const activeOrder = JSON.parse(sessionStorage.getItem(ACTIVE_ORDER_STORAGE_KEY) || 'null');
            if (!activeOrder?.orderCode || !activeOrder.senderPhone) {
                if (statusEl) {
                    statusEl.textContent = 'Chưa thể xác nhận đơn hàng. Hệ thống sẽ tiếp tục kiểm tra trạng thái.';
                }
                return;
            }

            const statusResult = await window.apiService.getPaymentStatus(activeOrder.orderCode);
            const statusData = statusResult?.data || {};
            if (statusResult?.ok && String(statusData.payment_status || '').toLowerCase() === 'paid') {
                if (String(statusData.order_status || '').toLowerCase() === 'cancelled') {
                    renderLatePaymentReview(statusData.order_code || activeOrder.orderCode);
                } else {
                    renderPaymentSuccess(statusData.order_code || activeOrder.orderCode, activeOrder.senderPhone);
                }
                return;
            }
            if (statusResult?.ok && (
                String(statusData.payment_status || '').toLowerCase() === 'failed'
                || String(statusData.order_status || '').toLowerCase() === 'cancelled'
            )) {
                renderPaymentExpired();
                return;
            }

            const cancelResult = await window.apiService.cancelPayment(
                activeOrder.orderCode,
                activeOrder.senderPhone
            );
            const cancelData = cancelResult?.data || {};
            if (cancelResult?.ok && String(cancelData.payment_status || '').toLowerCase() === 'paid') {
                if (String(cancelData.order_status || '').toLowerCase() === 'cancelled') {
                    renderLatePaymentReview(cancelData.order_code || activeOrder.orderCode);
                } else {
                    renderPaymentSuccess(cancelData.order_code || activeOrder.orderCode, activeOrder.senderPhone);
                }
                return;
            }
            if (cancelResult?.ok && String(cancelData.order_status || '').toLowerCase() === 'cancelled') {
                renderPaymentExpired();
                return;
            }

            if (statusEl) {
                statusEl.textContent = 'Chưa xác nhận được việc hủy đơn. Hệ thống sẽ tiếp tục kiểm tra trạng thái.';
            }
        } catch (error) {
            if (statusEl) {
                statusEl.textContent = 'Không thể xác nhận trạng thái lúc này. Hệ thống sẽ tiếp tục thử lại.';
            }
            console.error('Không thể xác nhận trạng thái thanh toán khi hết giờ:', error);
        } finally {
            isHandlingPaymentTimeout = false;
        }
    }

    function renderNoActiveOrder() {
        stopTimers();
        sessionStorage.removeItem(PAID_ORDER_STORAGE_KEY);

        setOrderMetaVisibility(false, false);

        const countdownBox = document.getElementById('countdownAlertBox');
        if (countdownBox) countdownBox.style.display = 'none';

        const qrContainer = document.getElementById('qrCodeContainer');
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="text-center py-4 px-3">
                    <p class="text-muted small mb-4">
                        Không tìm thấy phiên thanh toán đơn hàng đang hoạt động hoặc thời gian thanh toán đã hết.
                    </p>
                    <a href="/products" class="btn btn-primary-custom rounded-pill px-4 py-2 small fw-semibold text-decoration-none text-white">
                        <i class="fa-solid fa-spa me-1"></i> Tiếp tục mua sắm
                    </a>
                </div>
            `;
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        const savedOrder = sessionStorage.getItem(ACTIVE_ORDER_STORAGE_KEY);
        const savedPaid = sessionStorage.getItem(PAID_ORDER_STORAGE_KEY);

        let activeOrder = null;
        if (savedOrder) {
            try {
                activeOrder = JSON.parse(savedOrder);
            } catch (e) {
                sessionStorage.removeItem(ACTIVE_ORDER_STORAGE_KEY);
            }
        }

        if (!activeOrder || !activeOrder.orderCode) {
            renderNoActiveOrder();
            return;
        }

        const activeCode = String(activeOrder.orderCode).trim().toUpperCase();

        if (savedPaid) {
            try {
                const paidData = JSON.parse(savedPaid);
                const paidCode = String(paidData?.orderCode || '').trim().toUpperCase();
                if (paidCode && paidCode === activeCode) {
                    renderPaymentSuccess(paidCode, paidData.senderPhone || '', true);
                    return;
                }
                sessionStorage.removeItem(PAID_ORDER_STORAGE_KEY);
            } catch (e) {
                sessionStorage.removeItem(PAID_ORDER_STORAGE_KEY);
            }
        }

        const timeoutSec = Number(activeOrder.timeoutSeconds || CONFIG_TIMEOUT_SECONDS);
        if (!timeoutSec || timeoutSec <= 0) {
            renderNoActiveOrder();
            return;
        }

        const elapsedSeconds = Math.floor((Date.now() - Number(activeOrder.timestamp || Date.now())) / 1000);
        const remainingSeconds = timeoutSec - elapsedSeconds;

        if (remainingSeconds > 0) {
            if (activeOrder.message) {
                const notifyEl = document.getElementById('orderNotifyText');
                if (notifyEl) notifyEl.textContent = activeOrder.message;
            }

            generatePaymentQR({ ...activeOrder, orderCode: activeCode });
            startPaymentCountdown(remainingSeconds, handlePaymentTimeout);
            startPaymentPolling(activeCode);
        } else {
            startPaymentPolling(activeCode);
            handlePaymentTimeout();
        }
    });
</script>
@endpush