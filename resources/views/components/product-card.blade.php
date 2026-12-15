@props(['product'])

@php
    $stockQty = isset($product->stock_quantity) ? (int) $product->stock_quantity : null;
    $isOutOfStock = ($stockQty !== null && $stockQty <= 0) ||
                    (isset($product->status) && $product->status === 'out_of_stock');

    $regularPrice = (float) ($product->price ?? 0);
    $hasDiscount = $product->has_discount;
    $displayPrice = $product->effective_price;
    $displayOriginalPrice = $hasDiscount ? $regularPrice : null;
    $discountPercent = $hasDiscount
        ? (int) round((($regularPrice - $displayPrice) / $regularPrice) * 100)
        : 0;

    $rawImg = $product->image ?? $product->image_path ?? null;
    $fallbackImg = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?q=80&w=800';

    if (!$rawImg) {
        $imgSrc = $fallbackImg;
    } elseif (preg_match('/^https?:\/\//i', $rawImg)) {
        $imgSrc = $rawImg;
    } elseif (str_starts_with($rawImg, 'storage/')) {
        $imgSrc = asset($rawImg);
    } elseif (str_starts_with($rawImg, 'images/')) {
        $imgSrc = asset('storage/' . $rawImg);
    } else {
        $imgSrc = asset('storage/images/' . $rawImg);
    }
@endphp

<div class="product-item h-100 d-flex flex-column text-start bg-transparent border-0 p-0 position-relative" data-product-id="{{ $product->id ?? '' }}">
    <!-- Khung ảnh sản phẩm vuông & khuyến mãi -->
    <a href="/products/{{ $product->id ?? 1 }}" class="product-img-wrapper overflow-hidden d-block mb-2 position-relative rounded-4 bg-light aspect-square {{ $isOutOfStock ? 'opacity-50' : '' }}">

        <!-- Hiển thị giảm giá nếu có khuyến mãi (nếu còn hàng) -->
        @if($hasDiscount && !$isOutOfStock)
            <span class="position-absolute top-0 start-0 m-2 badge rounded-pill px-2 py-1 fw-bold shadow-sm" style="background-color: var(--burgundy-primary); color: #fff; font-size: 0.68rem; z-index: 2;">
                -{{ $discountPercent }}%
            </span>
        @endif

        <!-- NHÃN HẾT HÀNG -->
        @if($isOutOfStock)
            <div class="position-absolute top-50 start-50 translate-middle w-100 text-center" style="z-index: 3;">
                <span class="badge bg-danger text-white px-3.5 py-2 fw-bolder text-uppercase shadow-lg" style="font-size: 0.8rem; letter-spacing: 0.8px; opacity: 1; background-color: #dc3545 !important;">
                    Hết hàng
                </span>
            </div>
        @endif

        <img src="{{ $imgSrc }}"
             class="product-img-zoom w-100 h-100 object-fit-cover rounded-4 {{ $isOutOfStock ? 'filter-grayscale' : '' }}"
             alt="{{ $product->name ?? 'Bó hoa tươi' }}"
             onerror="this.src='{{ $fallbackImg }}'">
    </a>

    <!-- Tên sản phẩm -->
    <h6 class="mb-1 fw-normal">
        <a href="/products/{{ $product->id ?? 1 }}" class="text-decoration-none text-dark transition-all product-link-hover line-clamp-2 {{ $isOutOfStock ? 'text-muted' : '' }}" style="font-family: var(--font-body) !important; font-size: 0.88rem; line-height: 1.4;">
            {{ $product->name ?? 'Ohara Pastel Viences' }}
        </a>
    </h6>

    <!-- Cụm giá tiền -->
    <div class="d-flex align-items-baseline gap-2 mt-auto pt-1">
        <span class="fw-bold price-number {{ $isOutOfStock ? 'text-muted' : 'text-primary-custom' }}" style="font-size: 0.9rem; letter-spacing: -0.2px;">
            {{ number_format($displayPrice > 0 ? $displayPrice : 950000, 0, ',', '.') }}đ
        </span>
        @if($hasDiscount && !$isOutOfStock && $displayOriginalPrice)
            <span class="text-muted text-decoration-line-through price-number" style="font-size: 0.78rem; opacity: 0.7;">
                {{ number_format($displayOriginalPrice, 0, ',', '.') }}đ
            </span>
        @endif
    </div>
</div>