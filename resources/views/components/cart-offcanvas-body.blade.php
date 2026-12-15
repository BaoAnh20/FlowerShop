@php
    $cartTotal = collect($cartItems)->sum(function ($item) {
        return (($item->product->effective_price ?? $item->price ?? 0) * $item->quantity);
    });
@endphp

@if(count($cartItems) > 0)
    <div class="flex-grow-1 overflow-y-auto">
        @foreach($cartItems as $item)
            @php
                $pId = $item->product->id ?? $item->product_id ?? '#';
                $pName = $item->product->name ?? $item->name ?? 'Sản phẩm';
                $product = $item->product ?? null;
                $regularPrice = (float) ($product->price ?? $item->price ?? 0);
                $hasDiscount = $product?->has_discount ?? false;
                $pPrice = (float) ($product?->effective_price ?? $item->price ?? 0);
                $pImage = $item->product->image ?? $item->image ?? '';

                if (!$pImage) {
                    $imgUrl = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=300';
                } elseif (str_starts_with($pImage, 'http')) {
                    $imgUrl = $pImage;
                } elseif (str_starts_with($pImage, 'storage/')) {
                    $imgUrl = '/' . $pImage;
                } elseif (str_starts_with($pImage, 'images/')) {
                    $imgUrl = '/storage/' . $pImage;
                } else {
                    $imgUrl = '/storage/images/' . $pImage;
                }
            @endphp
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom position-relative" style="border-color: rgba(123, 17, 19, 0.08) !important;">
                <div class="d-flex align-items-center gap-3">
                    <a href="/products/{{ $pId }}">
                        <img src="{{ $imgUrl }}" class="rounded-3 object-fit-cover shadow-sm border" width="70" height="70" alt="{{ $pName }}" onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=300'">
                    </a>
                    <div>
                        <h6 class="mb-1" style="font-size: 0.9rem; line-height: 1.3;">
                            <a href="/products/{{ $pId }}" class="text-decoration-none text-dark fw-bold hover-burgundy">
                                {{ $pName }}
                            </a>
                        </h6>
                        <div class="fw-bold price-number mb-2 text-primary-custom" style="font-size: 0.92rem;">
                            {{ number_format($pPrice, 0, ',', '.') }} đ
                            @if($hasDiscount)
                                <small class="text-muted text-decoration-line-through fw-normal ms-1">{{ number_format($regularPrice, 0, ',', '.') }} đ</small>
                            @endif
                        </div>
                        <div class="input-group input-group-sm rounded-0" style="width: 105px;">
                            <span class="form-control text-center p-0 bg-white border-secondary-subtle shadow-none fw-bold rounded-0" style="font-size: 0.85rem;">SL: {{ $item->quantity }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-end d-flex flex-column align-items-end justify-content-between flex-shrink-0" style="height: 65px; min-width: 90px;">
                    <form action="{{ route('cart.remove', $item->id) }}" method="POST" class="ajax-remove-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link text-muted p-0 border-0 shadow-none hover-danger lh-1" style="font-size: 0.85rem;" title="Xóa">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </form>
                    <span class="fw-bold price-number text-dark text-nowrap" style="font-size: 0.88rem;">
                        {{ number_format($pPrice * $item->quantity, 0, ',', '.') }} đ
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="pt-3 border-top mt-auto" style="border-color: rgba(123, 17, 19, 0.1) !important;">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-secondary fw-medium">Tổng cộng</span>
            <span class="fw-bold fs-4 price-number text-primary-custom">
                {{ number_format($cartTotal, 0, ',', '.') }} đ
            </span>
        </div>
        <div class="d-grid gap-2">
            <a href="{{ route('cart.index') }}" class="btn btn-outline-custom rounded-pill py-2.5 fw-semibold text-dark bg-white shadow-sm text-decoration-none text-center">
                <i class="fa-solid fa-list-check me-1 text-primary-custom"></i> Xem chi tiết giỏ hàng
            </a>
            <a href="{{ route('checkout.index') }}" data-requires-login="true" class="btn btn-primary-custom w-100 rounded-pill py-3 fw-bold text-uppercase shadow-sm text-decoration-none text-center" style="letter-spacing: 0.5px;">
                Thanh toán <i class="fa-solid fa-arrow-right-long ms-2"></i>
            </a>
        </div>
    </div>
@else
    <div class="text-center py-5 my-auto">
        <i class="fa-solid fa-basket-shopping fs-1 text-muted mb-3 text-primary-custom"></i>
        <h6 class="fw-bold text-secondary">Giỏ hàng trống</h6>
        <p class="text-muted small">Hãy chọn thêm các mẫu hoa tươi tuyệt đẹp nhé.</p>
        <a href="/products" class="btn btn-primary-custom rounded-pill px-4 mt-2 text-decoration-none">
            <i class="fa-solid fa-spa me-1"></i> Khám phá hoa tươi
        </a>
    </div>
@endif
