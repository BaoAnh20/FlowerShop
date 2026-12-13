@extends('layouts.app')

@section('title', 'Thanh Toán Mã QR - BAFlorist')

@php
    $paymentConfig = config('baflorist.payment', []);
    $sepayConfig = config('baflorist.sepay', []);
    $timeoutSeconds = (int) ($paymentConfig['timeout_seconds'] ?? 300);
    $bankId = (string) ($paymentConfig['bank_id'] ?? '');
    $accountNo = (string) ($paymentConfig['account_no'] ?? $sepayConfig['account_number'] ?? '');
    $accountName = (string) ($paymentConfig['account_name'] ?? '');
    $orderPrefix = (string) ($sepayConfig['prefix'] ?? '');
@endphp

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

        <div class="alert alert-danger py-2 px-3 rounded-3 small mb-3 border-0" id="countdownAlertBox" style="display: none; background-color: #fdf2f2; color: #991b1b;">
            <i class="fa-solid fa-clock me-1"></i> Đơn hàng sẽ tự động hủy nếu không thanh toán trong:
            <strong class="fs-6" id="countdownTimer"></strong>
            phút
        </div>

        <p class="text-muted small mb-1" id="orderCodeRow" style="display: none;">
            Mã đơn hàng của bạn: <strong class="text-dark fs-6" id="createdOrderCodeDisplay"></strong>
        </p>
        <p class="text-muted small mb-4 mx-auto" id="orderNotifyText" style="display: none; max-width: 460px;">
            Vui lòng quét mã QR bên dưới để hoàn tất thanh toán. Hệ thống sẽ tự động xác nhận ngay khi nhận được chuyển khoản.
        </p>

        <!-- KHUNG QR HIỂN THỊ SAU KHI ĐẶT HÀNG -->
        <div id="qrCodeContainer" class="p-4 mb-4 rounded-4 bg-light border text-center mx-auto" style="display: none; max-width: 460px; border-style: dashed !important; border-color: var(--burgundy-primary) !important;">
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

        <div id="paymentStateMessageBox" class="p-4 mb-4 rounded-4 bg-light border text-center mx-auto" style="max-width: 460px;"></div>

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
    const PAYMENT_CONFIG = {
        timeoutSeconds: {{ (int) $timeoutSeconds }},
        bankId: @json($bankId),
        accountNo: @json($accountNo),
        accountName: @json($accountName),
        orderPrefix: @json($orderPrefix),
    };

    const PAYMENT_POLL_INTERVAL_MS = 3000;
    const ACTIVE_ORDER_STORAGE_KEY = 'baf_active_order';
    const LAST_ORDER_STORAGE_KEY = 'baf_last_order';
    const PAID_ORDER_STORAGE_KEY = 'baf_paid_order';

    let countdownInterval = null;
    let pollInterval = null;
    let isCheckingPayment = false;
    let isPaymentCompleted = false;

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

    function readJsonStorage(storage, key) {
        try {
            const raw = storage.getItem(key);
            if (!raw) return null;
            return JSON.parse(raw);
        } catch (e) {
            try { storage.removeItem(key); } catch (_) {}
            return null;
        }
    }

    function writeJsonStorage(storage, key, payload) {
        try {
            storage.setItem(key, JSON.stringify(payload));
        } catch (e) {}
    }

    function getQueryOrderCode() {
        try {
            const params = new URLSearchParams(window.location.search || '');
            const code = params.get('order_code') || params.get('code') || '';
            return String(code).trim().toUpperCase();
        } catch (e) {
            return '';
        }
    }

    function extractStatusPayload(res) {
        if (!res) return null;
        if (res.data && typeof res.data === 'object' && (
            'payment_status' in res.data ||
            'order_code' in res.data ||
            'total_amount' in res.data ||
            'total_price' in res.data
        )) {
            return res.data;
        }
        return res;
    }

    function setActiveViewMode(mode) {
        const countdownBox = document.getElementById('countdownAlertBox');
        const orderCodeRow = document.getElementById('orderCodeRow');
        const notifyEl = document.getElementById('orderNotifyText');
        const qrContainer = document.getElementById('qrCodeContainer');
        const stateBox = document.getElementById('paymentStateMessageBox');

        if (mode === 'qr') {
            if (countdownBox) countdownBox.style.display = '';
            if (orderCodeRow) orderCodeRow.style.display = '';
            if (notifyEl) notifyEl.style.display = '';
            if (qrContainer) qrContainer.style.display = '';
            if (stateBox) {
                stateBox.style.display = 'none';
                stateBox.innerHTML = '';
            }
            return;
        }

        if (countdownBox) countdownBox.style.display = 'none';
        if (qrContainer) qrContainer.style.display = 'none';
        if (stateBox) stateBox.style.display = '';

        if (mode === 'paid') {
            if (orderCodeRow) orderCodeRow.style.display = '';
            if (notifyEl) notifyEl.style.display = '';
        } else {
            if (orderCodeRow) orderCodeRow.style.display = 'none';
            if (notifyEl) notifyEl.style.display = 'none';
        }
    }

    function generatePaymentQR(orderData) {
        const normalizedOrderCode = String(orderData.orderCode || orderData.order_code || '').trim().toUpperCase();
        const senderPhone = orderData.senderPhone || orderData.phone || '';
        const totalAmount = Number(orderData.totalAmount ?? orderData.total_amount ?? orderData.total_price ?? 0);

        const bankId = String(orderData.bankId || orderData.bank_id || PAYMENT_CONFIG.bankId || '').trim();
        const accountNo = String(orderData.accountNo || orderData.account_no || PAYMENT_CONFIG.accountNo || '').trim();
        const accountName = String(orderData.accountName || orderData.account_name || PAYMENT_CONFIG.accountName || '').trim();
        const prefix = String(PAYMENT_CONFIG.orderPrefix || '').trim().toUpperCase();

        const cleanPhone = String(senderPhone || '').replace(/\D/g, '').trim();
        const baseCode = normalizedOrderCode || prefix;
        const memoText = cleanPhone && baseCode
            ? `${baseCode}-${cleanPhone}`
            : baseCode;

        setActiveViewMode('qr');

        const codeDisplay = document.getElementById('createdOrderCodeDisplay');
        if (codeDisplay) codeDisplay.innerText = normalizedOrderCode;

        document.getElementById('qrBankDisplay').innerText = bankId;
        document.getElementById('qrAccountDisplay').innerText = accountNo;
        document.getElementById('qrAccountNameDisplay').innerText = accountName;
        document.getElementById('qrAmountDisplay').innerText = totalAmount.toLocaleString('vi-VN') + ' ₫';
        document.getElementById('qrMemoDisplay').innerText = memoText;

        const qrImageEl = document.getElementById('qrImage');
        if (bankId && accountNo) {
            const qrUrl = `https://img.vietqr.io/image/${encodeURIComponent(bankId)}-${encodeURIComponent(accountNo)}-compact2.png?amount=${totalAmount}&addInfo=${encodeURIComponent(memoText)}&accountName=${encodeURIComponent(accountName)}`;
            qrImageEl.src = qrUrl;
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
                stopTimers();
                if (typeof onExpireCallback === 'function') {
                    onExpireCallback();
                }
                return;
            }
            renderTime(timer);
        }, 1000);
    }

    function renderPaymentSuccess(orderCode, senderPhone = '') {
        if (isPaymentCompleted) return;
        isPaymentCompleted = true;
        stopTimers();

        const normalizedCode = String(orderCode || '').trim().toUpperCase();
        const savedActive = readJsonStorage(sessionStorage, ACTIVE_ORDER_STORAGE_KEY) || readJsonStorage(localStorage, LAST_ORDER_STORAGE_KEY);
        const fallbackPhone = senderPhone || savedActive?.senderPhone || savedActive?.phone || '';

        const paidPayload = {
            orderCode: normalizedCode,
            senderPhone: fallbackPhone || '',
            timestamp: Date.now(),
        };
        writeJsonStorage(sessionStorage, PAID_ORDER_STORAGE_KEY, paidPayload);
        writeJsonStorage(localStorage, PAID_ORDER_STORAGE_KEY, paidPayload);

        setActiveViewMode('paid');

        const codeDisplay = document.getElementById('createdOrderCodeDisplay');
        if (codeDisplay) codeDisplay.innerText = normalizedCode;

        const notifyEl = document.getElementById('orderNotifyText');
        if (notifyEl && normalizedCode) {
            notifyEl.textContent = `Đơn hàng ${normalizedCode} đã được thanh toán thành công.`;
        }

        const isAuthenticated = {{ Auth::check() ? 'true' : 'false' }} || Boolean(localStorage.getItem('auth_token'));
        const lookupParams = new URLSearchParams();
        if (normalizedCode) lookupParams.set('order_code', normalizedCode);
        if (fallbackPhone) lookupParams.set('phone', fallbackPhone);

        const viewOrderUrl = isAuthenticated
            ? '/orders'
            : `/orders/lookup${lookupParams.toString() ? '?' + lookupParams.toString() : ''}`;

        const stateBox = document.getElementById('paymentStateMessageBox');
        if (stateBox) {
            stateBox.innerHTML = `
                <div class="text-center py-3 px-2">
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

    async function fetchServerPaymentStatus(orderCode) {
        if (!orderCode) return null;
        if (window.apiService && typeof window.apiService.getPaymentStatus === 'function') {
            const res = await window.apiService.getPaymentStatus(orderCode);
            return extractStatusPayload(res);
        }
        const response = await fetch(`/api/payments/status/${encodeURIComponent(orderCode)}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) return null;
        return await response.json();
    }

    async function checkPaymentStatusOnce(orderCode) {
        if (!orderCode || isCheckingPayment || isPaymentCompleted) return;

        isCheckingPayment = true;
        const statusEl = document.getElementById('paymentPollStatus');
        try {
            const payload = await fetchServerPaymentStatus(orderCode);
            const paymentStatus = String(payload?.payment_status || '').toLowerCase();
            if (paymentStatus === 'paid') {
                renderPaymentSuccess(payload.order_code || orderCode);
            } else if (statusEl) {
                statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1 text-primary-custom"></i> Đang chờ thanh toán...';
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

    function handlePaymentTimeout() {
        if (isPaymentCompleted) return;
        stopTimers();
        setActiveViewMode('expired');

        const stateBox = document.getElementById('paymentStateMessageBox');
        if (stateBox) {
            stateBox.innerHTML = `
                <div class="text-center py-3 px-2">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h5 class="fw-bold text-danger mb-2" style="font-family: var(--font-heading);">Đã Hết Thời Gian Thanh Toán</h5>
                    <p class="text-muted small mb-4">
                        Đơn hàng bị hủy do hệ thống ghi nhận quý khách chưa thực hiện chuyển khoản.
                    </p>

                </div>
            `;
        }
    }

    function renderNoActiveOrder() {
        stopTimers();
        setActiveViewMode('empty');

        const stateBox = document.getElementById('paymentStateMessageBox');
        if (stateBox) {
            stateBox.innerHTML = `
                <div class="text-center py-3 px-2">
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

    document.addEventListener("DOMContentLoaded", async function () {
        const queryCode = getQueryOrderCode();
        const savedSession = readJsonStorage(sessionStorage, ACTIVE_ORDER_STORAGE_KEY);
        const savedLocal = readJsonStorage(localStorage, LAST_ORDER_STORAGE_KEY);

        let activeOrder = savedSession || savedLocal || null;
        if (!activeOrder && queryCode) {
            activeOrder = { orderCode: queryCode, timestamp: Date.now() };
        }
        if (activeOrder && queryCode && !activeOrder.orderCode) {
            activeOrder.orderCode = queryCode;
        }

        if (!activeOrder || !activeOrder.orderCode) {
            renderNoActiveOrder();
            return;
        }

        const activeCode = String(activeOrder.orderCode).trim().toUpperCase();
        activeOrder.orderCode = activeCode;
        writeJsonStorage(sessionStorage, ACTIVE_ORDER_STORAGE_KEY, activeOrder);
        writeJsonStorage(localStorage, LAST_ORDER_STORAGE_KEY, activeOrder);

        try {
            const latestStatus = await fetchServerPaymentStatus(activeCode);
            if (latestStatus) {
                const serverCode = String(latestStatus.order_code || activeCode).trim().toUpperCase();
                if (String(latestStatus.payment_status || '').toLowerCase() === 'paid') {
                    renderPaymentSuccess(serverCode, activeOrder.senderPhone || activeOrder.phone || '');
                    return;
                }
                const serverAmount = latestStatus.total_amount ?? latestStatus.total_price;
                if (serverAmount !== undefined && serverAmount !== null) {
                    activeOrder.totalAmount = Number(serverAmount);
                }
                if (latestStatus.bank_id) activeOrder.bankId = latestStatus.bank_id;
                if (latestStatus.account_no) activeOrder.accountNo = latestStatus.account_no;
                if (latestStatus.account_name) activeOrder.accountName = latestStatus.account_name;
                writeJsonStorage(sessionStorage, ACTIVE_ORDER_STORAGE_KEY, activeOrder);
                writeJsonStorage(localStorage, LAST_ORDER_STORAGE_KEY, activeOrder);
            }
        } catch (_) {}

        const savedPaidSession = readJsonStorage(sessionStorage, PAID_ORDER_STORAGE_KEY);
        const savedPaidLocal = readJsonStorage(localStorage, PAID_ORDER_STORAGE_KEY);
        const paidData = savedPaidSession || savedPaidLocal;
        if (paidData && String(paidData.orderCode || '').trim().toUpperCase() === activeCode) {
            renderPaymentSuccess(activeCode, paidData.senderPhone || '');
            return;
        }

        const timeoutSec = Number(activeOrder.timeoutSeconds || PAYMENT_CONFIG.timeoutSeconds || 300);
        const timestampMs = Number(activeOrder.timestamp || Date.now());
        const elapsedSeconds = Math.max(0, Math.floor((Date.now() - timestampMs) / 1000));
        const remainingSeconds = timeoutSec - elapsedSeconds;

        if (activeOrder.message) {
            const notifyEl = document.getElementById('orderNotifyText');
            if (notifyEl) notifyEl.textContent = activeOrder.message;
        }

        generatePaymentQR(activeOrder);

        if (remainingSeconds > 0) {
            startPaymentCountdown(remainingSeconds, handlePaymentTimeout);
            startPaymentPolling(activeCode);
        } else {
            handlePaymentTimeout();
        }
    });
</script>
@endpush