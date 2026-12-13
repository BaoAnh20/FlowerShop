export const categoryAdminApi = {
    getAdminCategories: async () => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get('/api/admin/categories', {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { ok: false, status: error.response?.status || 500, data: error.response?.data };
        }
    },

    createCategory: async (categoryData) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.post('/api/admin/categories', categoryData, {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { ok: false, status: error.response?.status || 500, data: error.response?.data };
        }
    },

    updateCategory: async (id, categoryData) => {
        try {
            const token = localStorage.getItem('auth_token');
            if (categoryData instanceof FormData) {
                if (!categoryData.has('_method')) {
                    categoryData.append('_method', 'PUT');
                }
                const response = await window.axios.post(`/api/admin/categories/${id}`, categoryData, {
                    headers: token ? { Authorization: `Bearer ${token}` } : {}
                });
                return { ok: true, data: response.data };
            }

            const response = await window.axios.put(`/api/admin/categories/${id}`, categoryData, {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { ok: false, status: error.response?.status || 500, data: error.response?.data };
        }
    },

    deleteCategory: async (id) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.delete(`/api/admin/categories/${id}`, {
                headers: token ? { Authorization: `Bearer ${token}` } : {}
            });
            return { ok: true, data: response.data };
        } catch (error) {
            return { ok: false, status: error.response?.status || 500, data: error.response?.data };
        }
    }
};