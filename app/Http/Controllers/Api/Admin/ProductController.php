<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\CloudinaryService;
use App\Services\GeminiEmbeddingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'images']);

        if ($request->filled('is_active') || $request->has('is_active')) {
            $rawActive = $request->input('is_active');
            if ($rawActive !== null && $rawActive !== '') {
                $boolActive = filter_var($rawActive, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($boolActive !== null) {
                    $query->where('is_active', $boolActive);
                }
            }
        }

        if ($request->has('out_of_stock') && (int) $request->out_of_stock === 1) {
            $query->where('stock_quantity', 0);
        }

        if ($request->filled('category_id')) {
            $categoryIds = array_filter(array_map('trim', explode(',', (string) $request->category_id)));
            if (count($categoryIds) > 1) {
                $query->whereIn('category_id', $categoryIds);
            } elseif (count($categoryIds) === 1) {
                $query->where('category_id', $categoryIds[0]);
            }
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->search);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ilike', '%' . $keyword . '%')
                    ->orWhere('details', 'ilike', '%' . $keyword . '%');
            });
        }

        $query->orderBy('created_at', 'desc');
        $products = $query->get();

        return response()->json([
            'success' => true,
            'data' => $products
        ], 200);
    }

    public function show($id)
    {
        $product = Product::with(['category', 'images'])->find($id);
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm!'], 404);
        }
        return response()->json(['success' => true, 'data' => $product], 200);
    }

    public function store(Request $request, CloudinaryService $cloudinary, GeminiEmbeddingService $embeddingService)
    {
        if ($request->has('sale_price') && ($request->input('sale_price') === '' || $request->input('sale_price') === null)) {
            $request->merge(['sale_price' => null]);
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:100',
            'image' => 'nullable|sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'details' => 'required|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'stock_quantity' => 'required|integer|min:0',
            'style' => 'nullable|string|max:100',
            'primary_flower' => 'nullable|string|max:100',
            'occasion' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $cloudinary->uploadImage($request->file('image'), 'baflorist/products');
        }

        $product = Product::create($validated);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $subFile) {
                $subUrl = $cloudinary->uploadImage($subFile, 'baflorist/products/gallery');

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $subUrl,
                ]);
            }
        }

        $this->safeSyncEmbedding($embeddingService, $product);

        return response()->json([
            'success' => true,
            'message' => 'Thêm sản phẩm thành công!',
            'data' => $product->load(['category', 'images'])
        ], 201);
    }

    public function update(Request $request, $id, CloudinaryService $cloudinary, GeminiEmbeddingService $embeddingService)
    {
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm!'], 404);
        }

        if ($request->has('sale_price') && ($request->input('sale_price') === '' || $request->input('sale_price') === null)) {
            $request->merge(['sale_price' => null]);
        }

        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'name' => 'sometimes|string|max:100',
            'image' => 'nullable|sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'details' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'sometimes|integer|min:0',
            'style' => 'nullable|string|max:100',
            'primary_flower' => 'nullable|string|max:100',
            'occasion' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ]);

        $effectivePrice = isset($validated['price']) ? (float) $validated['price'] : (float) $product->price;
        if (array_key_exists('sale_price', $validated) && $validated['sale_price'] !== null) {
            if ((float) $validated['sale_price'] > $effectivePrice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giá khuyến mãi không được lớn hơn giá bán.',
                    'errors' => ['sale_price' => ['Giá khuyến mãi không được lớn hơn giá bán.']]
                ], 422);
            }
        }

        if ($request->hasFile('image')) {
            $validated['image'] = $cloudinary->uploadImage($request->file('image'), 'baflorist/products');
        }

        $product->update($validated);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $subFile) {
                $subUrl = $cloudinary->uploadImage($subFile, 'baflorist/products/gallery');

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $subUrl,
                ]);
            }
        }

        $this->safeSyncEmbedding($embeddingService, $product);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật sản phẩm thành công!',
            'data' => $product->load(['category', 'images'])
        ], 200);
    }

    public function destroy($id)
    {
        $product = Product::with('images')->find($id);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm!'
            ], 404);
        }

        try {
            if ($product->image && !preg_match('/^https?:\/\//i', $product->image)) {
                $mainPath = public_path('storage/images/' . $product->image);
                if (file_exists($mainPath)) {
                    @unlink($mainPath);
                }
            }

            if ($product->images && $product->images->count() > 0) {
                foreach ($product->images as $subImage) {
                    if ($subImage->image_path && !preg_match('/^https?:\/\//i', $subImage->image_path)) {
                        $subPath = public_path('storage/images/' . $subImage->image_path);
                        if (file_exists($subPath)) {
                            @unlink($subPath);
                        }
                    }
                    $subImage->delete();
                }
            }

            if (Schema::hasTable('cart')) {
                DB::table('cart')->where('product_id', $id)->delete();
            }

            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Xóa sản phẩm thành công!'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi hệ thống khi xóa: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroySubImage($id)
    {
        $subImage = ProductImage::find($id);
        if (!$subImage) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ảnh phụ!'], 404);
        }

        if ($subImage->image_path && !preg_match('/^https?:\/\//i', $subImage->image_path)) {
            $filePath = public_path('storage/images/' . $subImage->image_path);
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        $subImage->delete();

        return response()->json(['success' => true, 'message' => 'Xóa ảnh phụ thành công!'], 200);
    }

    public function setMainImage(Request $request, $id)
    {
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sản phẩm!'], 404);
        }

        $validated = $request->validate([
            'main_image_path' => 'required|string',
        ]);

        $rawPath = trim($validated['main_image_path']);
        $normalizedPath = preg_match('/^https?:\/\//i', $rawPath)
            ? $rawPath
            : basename($rawPath);

        $matchesCurrent = $product->image === $normalizedPath;
        $matchesSubImage = $product->images()
            ->where('image_path', $normalizedPath)
            ->exists();

        if (!$matchesCurrent && !$matchesSubImage) {
            return response()->json([
                'success' => false,
                'message' => 'Ảnh được chọn không thuộc sản phẩm này.',
            ], 422);
        }

        $product->image = $normalizedPath;

        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Đổi ảnh chính thành công!',
            'data' => $product->load(['category', 'images'])
        ], 200);
    }

    private function safeSyncEmbedding(GeminiEmbeddingService $embeddingService, Product $product): void
    {
        try {
            $product->unsetRelation('category');
            $embeddingService->syncProduct($product);
        } catch (\Throwable $e) {
            Log::warning("Không thể đồng bộ embedding cho Product #{$product->id}: " . $e->getMessage());
        }
    }
}