import { authApi } from './api/user/authApi';
import { productApi } from './api/user/productApi';
import { cartApi } from './api/user/cart';
import { checkoutApi } from './api/user/checkout';
import { orderApi } from './api/user/orderApi';
import { paymentStatusApi } from './api/user/paymentStatusApi';
import { recommendationApi } from './api/user/recommendationApi';

import { productAdminApi } from './api/admin/productAdminApi';
import { categoryAdminApi } from './api/admin/categoryAdminApi';
import { orderAdminApi } from './api/admin/orderAdminApi';
import { dashboardAdminApi } from './api/admin/dashboardAdminApi';
import { customerAdminApi } from './api/admin/customerAdminApi';
import { statisticAdminApi } from './api/admin/statisticAdminApi';

export const apiService = {
    ...authApi,
    ...productApi,
    ...cartApi,
    ...checkoutApi,
    ...orderApi,
    ...paymentStatusApi,
    ...recommendationApi,
    ...productAdminApi,
    ...categoryAdminApi,
    ...orderAdminApi,
    ...dashboardAdminApi,
    ...customerAdminApi,
    ...statisticAdminApi,
};

window.apiService = apiService;