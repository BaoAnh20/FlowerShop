import './bootstrap';
import { apiService } from './api';

// để các file Blade view gọi trực tiếp 
window.apiService = apiService;

window.renderProductCards = async (container, products, { groupByCategory = false } = {}) => {
    const params = new URLSearchParams();
    products.forEach(product => params.append('ids[]', product.id));
    if (groupByCategory) {
        params.set('group_by_category', '1');
    }

    const response = await fetch(`${container.dataset.renderUrl}?${params}`, {
        headers: { Accept: 'text/html' },
    });

    if (!response.ok) {
        throw new Error(`Không thể tải thẻ sản phẩm (HTTP ${response.status}).`);
    }

    return response.text();
};