export const recommendationApi = {
    getRecommendations: async function ({ query, limit = null, filters = {} }) {
        const payload = {
            query,
            ...(limit ? { limit } : {}),
            ...(filters && Object.keys(filters).length > 0 ? { filters } : {}),
        };

        try {
            const response = await window.axios.post('/api/recommendations', payload);
            return {
                ok: response.data?.success !== false,
                status: response.status,
                data: response.data,
            };
        } catch (error) {
            return {
                ok: false,
                status: error.response?.status || 500,
                data: error.response?.data || {
                    success: false,
                    message: error.message || 'Không lấy được danh sách sản phẩm gợi ý.',
                },
            };
        }
    },
};