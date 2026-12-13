export const dashboardAdminApi = {
    getAdminDashboard: async () => {
        try {
            const token = localStorage.getItem('auth_token');
            const response = await window.axios.get('/api/admin/dashboard', {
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