/**
 * Order API Service - Xử lý các thao tác liên quan đến Đơn hàng (Đặt hàng, Tra cứu, Xem chi tiết)
 */
export const orderApi = {
    // Hàm phụ trợ lấy token từ localStorage
    _getAuthHeaders() {
        const token = localStorage.getItem('auth_token') || '';
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': token ? `Bearer ${token}` : ''
        };
    },

    // 1. Gửi yêu cầu đặt hàng từ trang thanh toán (Checkout)
    createOrder: async (orderData) => {
        try {
            const response = await window.axios.post('/orders/store', orderData, {
                headers: orderApi._getAuthHeaders()
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Không thể hoàn tất quá trình đặt hàng. Vui lòng thử lại!' } 
            };
        }
    },

    // 2. Tra cứu đơn hàng dành cho khách vãng lai (Chỉ cần Số điện thoại)
    lookupOrder: async (phone) => {
        try {
            const response = await window.axios.post('/api/orders/lookup', { phone: phone });
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Không tìm thấy thông tin đơn hàng với số điện thoại này.' } 
            };
        }
    },

    // 3. Lấy danh sách đơn hàng cá nhân (Dành cho User đã đăng nhập) -> Có đính kèm Token chuẩn xác
    getMyOrders: async () => {
        try {
            const response = await window.axios.get('/api/orders', {
                headers: orderApi._getAuthHeaders()
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Không thể tải danh sách đơn hàng.' } 
            };
        }
    },

    // 4. Lấy chi tiết một đơn hàng cụ thể theo ID -> Có đính kèm Token chuẩn xác
    getOrderDetail: async (orderId) => {
        try {
            const response = await window.axios.get(`/api/orders/${orderId}`, {
                headers: orderApi._getAuthHeaders()
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Không thể tải chi tiết đơn hàng.' } 
            };
        }
    }
};