// resources/js/api/user/paymentStatusApi.js

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function buildHeaders(includeJson = false) {
    const token = localStorage.getItem('auth_token');
    const csrfToken = getCsrfToken();
    const headers = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (includeJson) {
        headers['Content-Type'] = 'application/json';
    }
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }
    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    return headers;
}

export const paymentStatusApi = {
    getPaymentStatus: async function (orderCode) {
        const cleanCode = encodeURIComponent(String(orderCode || '').trim().toUpperCase());
        try {
            const response = await fetch(`/api/payments/status/${cleanCode}`, {
                method: 'GET',
                headers: buildHeaders(false),
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => ({}));
            return {
                ok: response.ok && data?.success !== false,
                status: response.status,
                data,
            };
        } catch (error) {
            return {
                ok: false,
                status: 500,
                data: {
                    success: false,
                    message: error?.message || 'Không kiểm tra được trạng thái thanh toán.',
                },
            };
        }
    },

    cancelPayment: async function (orderCode, senderPhone) {
        const cleanCode = encodeURIComponent(String(orderCode || '').trim().toUpperCase());
        try {
            const response = await fetch(`/api/payments/cancel/${cleanCode}`, {
                method: 'POST',
                headers: buildHeaders(true),
                credentials: 'same-origin',
                body: JSON.stringify({
                    sender_phone: String(senderPhone || '').trim(),
                }),
            });

            const data = await response.json().catch(() => ({}));
            return {
                ok: response.ok && data?.success !== false,
                status: response.status,
                data,
            };
        } catch (error) {
            return {
                ok: false,
                status: 500,
                data: {
                    success: false,
                    message: error?.message || 'Không thể hủy đơn thanh toán.',
                },
            };
        }
    },
};