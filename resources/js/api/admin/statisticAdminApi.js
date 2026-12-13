export const statisticAdminApi = {
    getAdminStatistics: async (params = {}) => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get('/api/admin/statistics', {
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