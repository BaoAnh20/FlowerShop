@extends('layouts.admin')

@section('title', 'Chi Tiết Đơn Hàng - BAFlorist Admin')

@section('page_title')
<div class="d-flex justify-content-between align-items-center w-100">
    <div>
        <h4 class="fw-bold mb-1" style="font-family: var(--font-heading) !important; color: #5c0d0f !important;">
            Chi Tiết Đơn Hàng <span id="headerOrderCode">#{{ $order->order_code ?? '---' }}</span>
        </h4>
        <small class="fw-semibold text-muted">Xem thông tin chi tiết đơn hàng</small>
    </div>
</div>
@endsection

@section('content')
@php
    $orderStatusLabels = [
        'pending'    => ['label' => 'Chờ xác nhận', 'bg' => '#f59e0b'],
        'processing' => ['label' => 'Đang cắm hoa', 'bg' => '#3b82f6'],
        'shipping'   => ['label' => 'Đang giao hàng', 'bg' => '#8b5cf6'],
        'completed'  => ['label' => 'Đã giao thành công', 'bg' => '#10b981'],
        'cancelled'  => ['label' => 'Đã hủy đơn', 'bg' => '#ef4444'],
    ];
    $currentOrderStatus = $orderStatusLabels[$order->order_status] ?? [
        'label' => strtoupper((string) $order->order_status),
        'bg'    => '#7b1113',
    ];

    $paymentStatusLabels = [
        'paid'   => ['label' => 'Đã thanh toán', 'cls' => 'bg-success-subtle text-success border border-success-subtle'],
        'unpaid' => ['label' => 'Chưa thanh toán', 'cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        'failed' => ['label' => 'Thanh toán thất bại', 'cls' => 'bg-danger-subtle text-danger border border-danger-subtle'],
        'refunded' => ['label' => 'Đã hoàn tiền', 'cls' => 'bg-secondary-subtle text-secondary border border-secondary-subtle'],
    ];
    $currentPaymentStatus = $paymentStatusLabels[$order->payment_status] ?? [
        'label' => strtoupper((string) ($order->payment_status ?? 'unpaid')),
        'cls'   => 'bg-secondary-subtle text-secondary',
    ];

    $fallbackImg = 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?q=80&w=200';
    $orderItems = $order->orderItems ?? collect();
    $itemsSubtotal = $orderItems->sum(fn($item) => $item->subtotal ?? ($item->price * $item->quantity));
    $shippingFee = (float) ($order->shipping_fee ?? 0);
@endphp

<!-- Toast thông báo nhỏ góc phải -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="adminDetailToast" class="toast align-items-center text-white border-0 shadow-lg rounded-pill px-3 py-2" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: #10b981; display: none;">
        <div class="d-flex align-items-center">
            <div class="toast-body fw-semibold small">
                <i class="fa-solid fa-circle-check me-2"></i>
                <span id="detailToastMessage">Cập nhật thành công!</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Cột thông tin đơn & Sản phẩm (col-md-8) -->
    <div class="col-md-8">
        <!-- Card Sản Phẩm Đặt Mua -->
        <div class="card border-0 shadow-sm bg-white p-4 mb-4" style="border-radius: 16px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="font-family: var(--font-heading); color: #5c0d0f;">Sản Phẩm Đặt Mua</h6>
                @if(!$order->user_id)
                    <span class="badge bg-warning text-dark px-2 py-1 small fw-semibold">Đơn hàng từ Khách vãng lai (Guest)</span>
                @else
                    <span class="badge bg-success-subtle text-success px-2 py-1 small fw-semibold">Thành viên: {{ $order->user->name ?? 'Đã đăng ký' }}</span>
                @endif
            </div>

            @forelse($orderItems as $item)
                @php
                    $pImage = $item->image ?? '';
                    if (!$pImage) {
                        $imgUrl = $fallbackImg;
                    } elseif (str_starts_with($pImage, 'http')) {
                        $imgUrl = $pImage;
                    } elseif (str_starts_with($pImage, 'storage/')) {
                        $imgUrl = '/' . $pImage;
                    } else {
                        $imgUrl = '/storage/images/' . ltrim($pImage, '/');
                    }
                @endphp
                <div class="d-flex align-items-center justify-content-between py-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ $imgUrl }}"
                             class="rounded-3 border shadow-sm object-fit-cover"
                             width="60"
                             height="60"
                             alt="{{ $item->product_name }}"
                             style="border-color: #e5e2de !important;"
                             onerror="this.onerror=null;this.src='{{ $fallbackImg }}';">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark small">{{ $item->product_name }}</h6>
                            <small class="text-muted">
                                @if($item->product_id)
                                    Mã SP: #{{ $item->product_id }} |
                                @else
                                    Sản phẩm đã xóa |
                                @endif
                                Số lượng: x{{ $item->quantity }}
                            </small>
                        </div>
                    </div>
                    <span class="price-number fw-bold text-dark">{{ number_format($item->subtotal ?? ($item->price * $item->quantity), 0, ',', '.') }} đ</span>
                </div>
            @empty
                <div class="text-center py-3 text-muted small">Không có sản phẩm chi tiết trong đơn hàng này.</div>
            @endforelse

            <div class="pt-3 text-end">
                <span class="fw-bold text-dark">Tạm tính: </span>
                <span class="price-number fs-5 fw-bold ms-2 text-dark">{{ number_format($itemsSubtotal, 0, ',', '.') }} đ</span>
            </div>

            @if($shippingFee > 0)
                <div class="text-end small text-muted mt-1">
                    Phí vận chuyển: <span class="price-number fw-semibold">{{ number_format($shippingFee, 0, ',', '.') }} đ</span>
                </div>
            @endif

            <div class="text-end mt-2 pt-2 border-top">
                <span class="fw-bold text-dark">Tổng thanh toán: </span>
                <span class="price-number fs-4 fw-bold ms-2" style="color: #7b1113;">{{ number_format($order->total_price, 0, ',', '.') }} đ</span>
            </div>
        </div>

        <!-- Card Nội Dung Thiệp & Ghi Chú -->
        @php
            $rawNote = $order->note ?? '';
            $cleanNote = str_contains($rawNote, '| Lịch giao:')
                ? trim(explode('| Lịch giao:', $rawNote)[0])
                : trim($rawNote);
        @endphp
        <div class="card border-0 shadow-sm bg-white p-4 mb-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="font-family: var(--font-heading); color: #5c0d0f;">Nội Dung Thiệp & Ghi Chú</h6>
            <div class="p-3 rounded-3 fst-italic small border text-dark bg-light mb-2" style="border-color: #e5e2de !important;">
                <strong>Thiệp:</strong> {{ $order->card_message ?? 'Không có nội dung thiệp.' }}
            </div>
            <div class="p-3 rounded-3 small border text-dark bg-light" style="border-color: #e5e2de !important;">
                <strong>Ghi chú đơn hàng:</strong> {{ $cleanNote !== '' ? $cleanNote : 'Không có ghi chú riêng từ khách hàng.' }}
            </div>
        </div>

        <!-- Card Lịch Sử Thanh Toán (Chuyển khoản / SePay) -->
        @php $payments = $order->payments ?? collect(); @endphp
        <div class="card border-0 shadow-sm bg-white p-4" style="border-radius: 16px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="font-family: var(--font-heading); color: #5c0d0f;">Lịch Sử Thanh Toán (Chuyển Khoản)</h6>
                <span id="detailPaymentBadge" class="badge rounded-pill px-3 py-1 {{ $currentPaymentStatus['cls'] }}">
                    {{ $currentPaymentStatus['label'] }}
                </span>
            </div>

            <div id="detailPaymentsContainer">
                @if($payments->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã GD</th>
                                    <th>Số tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Thời gian nhận</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $pmt)
                                    <tr>
                                        <td class="fw-semibold">{{ $pmt->transaction_code ?? '---' }}</td>
                                        <td class="price-number fw-bold">{{ number_format($pmt->amount, 0, ',', '.') }} đ</td>
                                        <td><span class="badge bg-light text-dark border">{{ $pmt->payment_status }}</span></td>
                                        <td>
                                            {{ $pmt->paid_at ? \Carbon\Carbon::parse($pmt->paid_at)->format('d/m/Y H:i:s') : ($pmt->created_at ? \Carbon\Carbon::parse($pmt->created_at)->format('d/m/Y H:i:s') : '---') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-muted small">Chưa có giao dịch chuyển khoản nào được ghi nhận cho đơn hàng này.</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Cột Thông tin khách hàng & Giao nhận (col-md-4) -->
    <div class="col-md-4">
        <div class="d-flex justify-content-end mb-2">
            <a href="{{ route('admin.orders.index') }}" class="text-decoration-none fw-semibold d-inline-flex align-items-center gap-1" style="color: #7b1113; font-size: 0.85rem !important;">
                <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
            </a>
        </div>

        <!-- Trạng thái & điều khiển nhanh qua window.apiService -->
        <div class="card border-0 shadow-sm bg-white p-4 mb-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-2" style="font-family: var(--font-heading); color: #5c0d0f;">Trạng Thái Đơn Hàng</h6>
            <div id="detailOrderStatusBanner" class="p-2.5 rounded-3 text-center fw-bold text-white small mb-3" style="background-color: {{ $currentOrderStatus['bg'] }};">
                {{ $currentOrderStatus['label'] }}
            </div>

            <label class="form-label small fw-semibold text-muted mb-1">Cập nhật trạng thái đơn</label>
            <select id="detailOrderStatusSelect" class="form-select form-select-sm mb-3" onchange="onDetailOrderStatusChange(this.value)">
                <option value="pending" {{ $order->order_status === 'pending' ? 'selected' : '' }}>Chờ xác nhận</option>
                <option value="processing" {{ $order->order_status === 'processing' ? 'selected' : '' }}>Đang cắm hoa</option>
                <option value="shipping" {{ $order->order_status === 'shipping' ? 'selected' : '' }}>Đang giao hàng</option>
                <option value="completed" {{ $order->order_status === 'completed' ? 'selected' : '' }}>Đã giao thành công</option>
                <option value="cancelled" {{ $order->order_status === 'cancelled' ? 'selected' : '' }}>Đã hủy đơn</option>
            </select>

            <label class="form-label small fw-semibold text-muted mb-1">Trạng thái thanh toán</label>
            <select id="detailPaymentStatusSelect" class="form-select form-select-sm" onchange="onDetailPaymentStatusChange(this.value)">
                <option value="unpaid" {{ ($order->payment_status ?? 'unpaid') === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
                <option value="paid" {{ ($order->payment_status ?? '') === 'paid' ? 'selected' : '' }}>Đã thanh toán</option>
                <option value="failed" {{ ($order->payment_status ?? '') === 'failed' ? 'selected' : '' }}>Thất bại</option>
                @if($order->payment_status === 'refunded')
                    <option value="refunded" selected disabled>Đã hoàn tiền</option>
                @endif
            </select>
        </div>

        @if($order->payment_review_required)
            <div class="card border-warning shadow-sm bg-white p-4 mb-4" style="border-radius: 16px;">
                <h6 class="fw-bold mb-2 text-warning">Cần đối soát thanh toán</h6>
                <p class="small text-muted mb-3">{{ $order->payment_review_reason }}</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="resolvePaymentReview('refund')">
                        Hoàn tiền
                    </button>
                    <button type="button" class="btn btn-success btn-sm" onclick="resolvePaymentReview('fulfill')">
                        Xác nhận giao hàng
                    </button>
                </div>
            </div>
        @endif

        <!-- Thông tin người đặt -->
        <div class="card border-0 shadow-sm bg-white p-4 mb-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="font-family: var(--font-heading); color: #5c0d0f;">Thông Tin Người Đặt</h6>
            <div class="small d-flex flex-column gap-2 text-dark">
                <div>Họ tên: <strong class="text-dark">{{ $order->sender_name ?? ($order->user->name ?? 'Không rõ') }}</strong></div>
                <div>Số điện thoại: <strong class="text-dark">{{ $order->sender_phone ?? ($order->user->phone ?? 'Không có') }}</strong></div>
                <div>Email: <strong class="text-dark">{{ $order->email ?? ($order->user->email ?? 'Không có') }}</strong></div>
            </div>
        </div>

        <!-- Thông tin giao hoa -->
        @php
            $displayDeliveryTime = 'Giao ngay theo yêu cầu';
            if (!empty($order->delivery_time)) {
                try {
                    $displayDeliveryTime = \Carbon\Carbon::parse($order->delivery_time)->format('d/m/Y H:i');
                } catch (\Exception $e) {
                    $displayDeliveryTime = $order->delivery_time;
                }
            } elseif (!empty($order->note) && str_contains($order->note, 'Lịch giao:')) {
                preg_match('/Lịch giao:\s*([^|]+)/i', $order->note, $matches);
                $displayDeliveryTime = trim($matches[1] ?? $order->note);
            }
        @endphp
        <div class="card border-0 shadow-sm bg-white p-4" style="border-radius: 16px;">
            <h6 class="fw-bold mb-3" style="font-family: var(--font-heading); color: #5c0d0f;">Thông Tin Giao Hoa</h6>
            <div class="small d-flex flex-column gap-2 text-dark">
                <div>Người nhận: <strong class="text-dark">{{ $order->recipient_name ?? $order->name }}</strong></div>
                <div>Số điện thoại: <strong class="text-dark">{{ $order->recipient_phone ?? $order->phone }}</strong></div>
                <div>Địa chỉ giao: <strong class="text-dark">{{ $order->address }}</strong></div>
                <div>Thời gian giao: <strong class="text-dark">{{ $displayDeliveryTime }}</strong></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const DETAIL_ORDER_ID = {{ (int) $order->id }};

    const DETAIL_STATUS_MAP = {
        pending: { label: 'Chờ xác nhận', bg: '#f59e0b' },
        processing: { label: 'Đang cắm hoa', bg: '#3b82f6' },
        shipping: { label: 'Đang giao hàng', bg: '#8b5cf6' },
        completed: { label: 'Đã giao thành công', bg: '#10b981' },
        cancelled: { label: 'Đã hủy đơn', bg: '#ef4444' }
    };

    const DETAIL_PAYMENT_MAP = {
        paid: { label: 'Đã thanh toán', cls: 'bg-success-subtle text-success border border-success-subtle' },
        unpaid: { label: 'Chưa thanh toán', cls: 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' },
        failed: { label: 'Thanh toán thất bại', cls: 'bg-danger-subtle text-danger border border-danger-subtle' },
        refunded: { label: 'Đã hoàn tiền', cls: 'bg-secondary-subtle text-secondary border border-secondary-subtle' }
    };

    function getApiService() {
        if (!window.apiService) {
            throw new Error('window.apiService chưa được khởi tạo.');
        }
        return window.apiService;
    }

    function showDetailToast(msg) {
        const toast = document.getElementById('adminDetailToast');
        document.getElementById('detailToastMessage').innerText = msg;
        toast.style.display = 'block';
        setTimeout(() => {
            toast.style.display = 'none';
        }, 3000);
    }

    function syncDetailUiFromOrder(order) {
        if (!order) return;

        const st = DETAIL_STATUS_MAP[order.order_status] || { label: order.order_status, bg: '#7b1113' };
        const banner = document.getElementById('detailOrderStatusBanner');
        if (banner) {
            banner.innerText = st.label;
            banner.style.backgroundColor = st.bg;
        }

        const statusSelect = document.getElementById('detailOrderStatusSelect');
        if (statusSelect && order.order_status) {
            statusSelect.value = order.order_status;
        }

        const pm = DETAIL_PAYMENT_MAP[order.payment_status] || {
            label: order.payment_status || 'unpaid',
            cls: 'bg-secondary-subtle text-secondary'
        };
        const badge = document.getElementById('detailPaymentBadge');
        if (badge) {
            badge.className = `badge rounded-pill px-3 py-1 ${pm.cls}`;
            badge.innerText = pm.label;
        }

        const paySelect = document.getElementById('detailPaymentStatusSelect');
        if (paySelect && order.payment_status) {
            paySelect.value = order.payment_status;
        }
    }

    async function refreshOrderDetail() {
        try {
            const res = await getApiService().getAdminOrderDetails(DETAIL_ORDER_ID);
            if (res && res.success && res.data) {
                syncDetailUiFromOrder(res.data);
            }
        } catch (err) {
            console.error('Lỗi đồng bộ chi tiết đơn hàng:', err);
        }
    }

    window.onDetailOrderStatusChange = async function(newStatus) {
        const selectEl = document.getElementById('detailOrderStatusSelect');
        if (selectEl) selectEl.disabled = true;
        try {
            const res = await getApiService().updateAdminOrderStatus(DETAIL_ORDER_ID, { order_status: newStatus });
            if (res && res.success) {
                showDetailToast('Đã cập nhật trạng thái đơn hàng!');
                await refreshOrderDetail();
            } else {
                alert(res.message || 'Không thể cập nhật trạng thái đơn.');
            }
        } catch (err) {
            console.error('Lỗi cập nhật trạng thái đơn:', err);
            alert('Lỗi kết nối hoặc thiếu apiService.');
        } finally {
            if (selectEl) selectEl.disabled = false;
        }
    };

    window.onDetailPaymentStatusChange = async function(newPaymentStatus) {
        const selectEl = document.getElementById('detailPaymentStatusSelect');
        if (selectEl) selectEl.disabled = true;
        try {
            const reason = window.prompt('Nhập lý do cập nhật trạng thái thanh toán:');
            if (!reason || reason.trim() === '') {
                await refreshOrderDetail();
                return;
            }

            const payload = {
                payment_status: newPaymentStatus,
                reason: reason.trim()
            };

            if (newPaymentStatus === 'paid') {
                const transactionCode = window.prompt('Nhập mã giao dịch thanh toán:');
                if (!transactionCode || transactionCode.trim() === '') {
                    await refreshOrderDetail();
                    return;
                }
                payload.transaction_code = transactionCode.trim();
            }

            const res = await getApiService().updateAdminOrderStatus(DETAIL_ORDER_ID, payload);
            if (res && res.success) {
                showDetailToast('Đã cập nhật trạng thái thanh toán!');
                await refreshOrderDetail();
            } else {
                alert(res.message || 'Không thể cập nhật trạng thái thanh toán.');
            }
        } catch (err) {
            console.error('Lỗi cập nhật trạng thái thanh toán:', err);
            alert('Lỗi kết nối hoặc thiếu apiService.');
        } finally {
            if (selectEl) selectEl.disabled = false;
        }
    };

    window.resolvePaymentReview = async function(resolution) {
        const reason = window.prompt(
            resolution === 'refund'
                ? 'Nhập lý do hoàn tiền:'
                : 'Nhập lý do xác nhận giao hàng:'
        );
        if (!reason || reason.trim() === '') return;

        const res = await getApiService().resolveAdminPaymentReview(DETAIL_ORDER_ID, {
            resolution,
            reason: reason.trim()
        });

        if (res && res.success) {
            showDetailToast('Đã xử lý đối soát thanh toán!');
            window.location.reload();
        } else {
            alert(res.message || 'Không thể xử lý đối soát thanh toán.');
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        refreshOrderDetail();
        window.setInterval(refreshOrderDetail, 10000);
    });
</script>
@endpush