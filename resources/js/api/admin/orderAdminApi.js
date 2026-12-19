// resources/js/api/admin/orderAdminApi.js
export const orderAdminApi = {
    // 1. Lấy danh sách toàn bộ đơn hàng (hỗ trợ lọc trạng thái đơn, trạng thái thanh toán, mã đơn, thời gian, ngày, từ khóa và phân trang)
    async getAdminOrders(statusOrFilters = '', page = 1) {
        try {
            const token = localStorage.getItem('auth_token') || '';
            const filters = typeof statusOrFilters === 'object' && statusOrFilters !== null
                ? statusOrFilters
                : { status: statusOrFilters, page };

            const params = new URLSearchParams({
                page: filters.page || page || 1
            });

            if (filters.status) params.set('status', filters.status);
            if (filters.paymentStatus || filters.payment_status) {
                params.set('payment_status', filters.paymentStatus || filters.payment_status);
            }
            if (filters.orderCode) params.set('order_code', filters.orderCode);
            if (filters.period) params.set('period', filters.period);
            if (filters.exactDate) params.set('date', filters.exactDate);
            if (filters.search) params.set('search', filters.search);

            const response = await fetch(`/api/admin/orders?${params.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': token ? 'Bearer ' + token : ''
                }
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi khi lấy danh sách đơn hàng (Admin):', error);
            return { success: false, data: { data: [] } };
        }
    },

    // 2. Lấy chi tiết một đơn hàng cụ thể theo ID
    async getAdminOrderDetails(orderId) {
        try {
            const token = localStorage.getItem('auth_token') || '';
            const response = await fetch(`/api/admin/orders/${orderId}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': token ? 'Bearer ' + token : ''
                }
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi khi lấy chi tiết đơn hàng (Admin):', error);
            return { success: false, message: 'Lỗi kết nối máy chủ' };
        }
    },

    // 3. Cập nhật trạng thái đơn hàng hoặc trạng thái thanh toán
    async updateAdminOrderStatus(orderId, statusData) {
        try {
            const token = localStorage.getItem('auth_token') || '';
            const response = await fetch(`/api/admin/orders/${orderId}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': token ? 'Bearer ' + token : ''
                },
                body: JSON.stringify(statusData)
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi khi cập nhật trạng thái đơn hàng (Admin):', error);
            return { success: false, message: 'Lỗi kết nối máy chủ' };
        }
    },

    // 4. Xử lý đối soát thanh toán muộn
    async resolveAdminPaymentReview(orderId, reviewData) {
        try {
            const token = localStorage.getItem('auth_token') || '';
            const response = await fetch(`/api/admin/orders/${orderId}/payment-review`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': token ? 'Bearer ' + token : ''
                },
                body: JSON.stringify(reviewData)
            });
            return await response.json();
        } catch (error) {
            console.error('Lỗi khi xử lý đối soát thanh toán:', error);
            return { success: false, message: 'Lỗi kết nối máy chủ' };
        }
    }
};