@if($products->isEmpty())
    <div class="text-center py-5">
        <i class="fa-solid fa-spa fs-1 text-primary-custom mb-3 opacity-50"></i>
        <p class="text-secondary mb-0">Không tìm thấy mẫu hoa nào phù hợp với lựa chọn của bạn!</p>
    </div>
@else
    @php
        $productGroups = $groupByCategory
            ? $products->groupBy(fn ($product) => $product->category->name ?? 'Danh mục khác')
            : collect(['' => $products]);
    @endphp

    @foreach($productGroups as $categoryName => $categoryProducts)
        <section class="{{ $groupByCategory ? 'mb-5' : '' }}">
            @if($groupByCategory)
                <h3 class="fw-bold mb-3 text-dark fs-4" style="font-family: var(--font-heading);">
                    {{ $categoryName }}
                </h3>
            @endif
            <div class="row g-3">
                @foreach($categoryProducts as $product)
                    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
@endif
