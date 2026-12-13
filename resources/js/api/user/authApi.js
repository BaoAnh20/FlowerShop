export const authApi = {
    login: async (credentials) => {
        try {
            const response = await window.axios.post('/api/login', credentials);
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Lỗi kết nối máy chủ!' } 
            };
        }
    },

    sendRegisterOtp: async (userData) => {
        try {
            const response = await window.axios.post('/api/register/send-otp', userData);
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Lỗi gửi mã xác thực!' } 
            };
        }
    },

    verifyRegisterOtp: async (payload) => {
        try {
            const response = await window.axios.post('/api/register/verify-otp', payload);
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Lỗi xác thực mã OTP!' } 
            };
        }
    },

    register: async (userData) => {
        try {
            const response = await window.axios.post('/api/register', userData);
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Lỗi kết nối máy chủ!' } 
            };
        }
    },

    logout: async () => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.post('/api/logout', {}, {
                headers: { Authorization: `Bearer ${token}` }
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { 
                ok: false, 
                status: error.response?.status || 500, 
                data: error.response?.data || { message: 'Lỗi đăng xuất!' } 
            };
        }
    }
};