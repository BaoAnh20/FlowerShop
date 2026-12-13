// resources/js/api/user/checkout.js

export const checkoutApi = {
    getCartSummary: async function(productId = null) {
        let url = '/api/checkout/summary';
        if (productId) {
            url += `?product_id=${encodeURIComponent(productId)}`;
        }
        try {
            const authToken = localStorage.getItem('auth_token') || '';
            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };
            if (authToken) {
                headers['Authorization'] = 'Bearer ' + authToken;
            }

            const response = await fetch(url, {
                method: 'GET',
                headers,
                credentials: 'same-origin'
            });
            const data = await response.json();
            return { ok: response.ok, data };
        } catch (error) {
            console.error('Lỗi gọi API getCartSummary:', error);
            return { ok: false, data: { success: false, message: 'Lỗi kết nối máy chủ.' } };
        }
    },

    submitOrder: async function(orderData) {
        try {
            const authToken = localStorage.getItem('auth_token') || '';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };
            if (authToken) {
                headers['Authorization'] = 'Bearer ' + authToken;
            }
            if (csrfToken) {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }

            const response = await fetch('/api/checkout/store', {
                method: 'POST',
                headers,
                credentials: 'same-origin',
                body: JSON.stringify(orderData)
            });
            const data = await response.json();
            return { ok: response.ok, data };
        } catch (error) {
            console.error('Lỗi gọi API submitOrder:', error);
            return { ok: false, data: { success: false, message: 'Lỗi kết nối khi gửi đơn hàng.' } };
        }
    }
};