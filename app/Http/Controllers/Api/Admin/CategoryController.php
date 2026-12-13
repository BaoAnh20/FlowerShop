<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('created_at', 'desc')->get();
        return response()->json([
            'success' => true,
            'data' => $categories
        ], 200);
    }

    public function store(Request $request, CloudinaryService $cloudinary)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
            'image' => 'nullable|sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_active' => 'boolean'
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
            'name.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'image.image' => 'File tải lên phải là hình ảnh.',
            'image.mimes' => 'Ảnh định dạng phải là: jpeg, png, jpg, webp.',
            'image.max' => 'Kích thước ảnh tối đa là 2MB.'
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $imageUrl = $cloudinary->uploadImage($request->file('image'), 'baflorist/categories');
        }

        $category = Category::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'image' => $imageUrl,
            'is_active' => $request->input('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thêm danh mục hoa thành công!',
            'data' => $category
        ], 201);
    }

    public function show($id)
    {
        $category = Category::with('products')->find($id);
        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy danh mục hoa này!'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $category
        ], 200);
    }

    public function update(Request $request, $id, CloudinaryService $cloudinary)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy danh mục hoa cần cập nhật!'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100|unique:categories,name,' . $id,
            'description' => 'nullable|string',
            'image' => 'nullable|sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_active' => 'boolean'
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
        ]);

        $updateData = [
            'name' => $validated['name'] ?? $category->name,
            'description' => $request->input('description', $category->description),
        ];

        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->input('is_active');
        }

        if ($request->hasFile('image')) {
            if ($category->image && !preg_match('/^https?:\/\//i', $category->image) && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            $updateData['image'] = $cloudinary->uploadImage($request->file('image'), 'baflorist/categories');
        }

        $category->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật danh mục thành công!',
            'data' => $category
        ], 200);
    }

    public function destroy($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy danh mục hoa cần xóa!'
            ], 404);
        }

        if ($category->products()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa vì danh mục này vẫn chứa sản phẩm!'
            ], 400);
        }

        if ($category->image && !preg_match('/^https?:\/\//i', $category->image) && Storage::disk('public')->exists($category->image)) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Xóa danh mục thành công!'
        ], 200);
    }
}