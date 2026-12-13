export const customerAdminApi = {
    getCustomers: async (params = {}) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get('/api/admin/customers/data', {
                params,
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return {
                ok: false,
                status: error.response?.status || 500,
                data: error.response?.data
            };
        }
    },

    getCustomerDetail: async (id) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get(`/api/admin/customers/${id}`, {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return {
                ok: false,
                status: error.response?.status || 500,
                data: error.response?.data
            };
        }
    },

    updateCustomer: async (id, customerData) => {
        try {
            const token = localStorage.getItem('auth_token');
            if (customerData instanceof FormData) {
                if (!customerData.has('_method')) {
                    customerData.append('_method', 'PUT');
                }
                const response = await window.axios.post(`/api/admin/customers/${id}`, customerData, {
                    headers: token ? { Authorization: `Bearer ${token}` } : {}
                });
                return { ok: true, data: response.data };
            }

            const response = await window.axios.put(`/api/admin/customers/${id}`, customerData, {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return {
                ok: false,
                status: error.response?.status || 500,
                data: error.response?.data
            };
        }
    },

    getCustomerOrders: async (id, params = {}) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get(`/api/admin/customers/${id}/orders`, {
                params,
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return {
                ok: false,
                status: error.response?.status || 500,
                data: error.response?.data
            };
        }
    }
};