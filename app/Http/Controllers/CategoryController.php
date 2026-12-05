<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class CategoryController extends Controller
{
    /**
     * Danh sách tất cả danh mục.
     */
    public function index()
    {
        $categories = Category::latest()->get();

        return view('categories.index', compact('categories'));
    }

    /**
     * Hiển thị form thêm danh mục mới.
     */
    public function create()
    {
        return view('categories.create');
    }

    /**
     * Lưu danh mục mới vào database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'name.max'      => 'Tên danh mục tối đa 255 ký tự.',
            'name.unique'   => 'Tên danh mục này đã tồn tại.',
        ]);

        // Tự động tạo slug từ tên, đảm bảo duy nhất
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);

        Category::create($validated);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Thêm danh mục "' . $validated['name'] . '" thành công!');
    }

    /**
     * Hiển thị form chỉnh sửa danh mục.
     */
    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    /**
     * Cập nhật thông tin danh mục.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'name.max'      => 'Tên danh mục tối đa 255 ký tự.',
            'name.unique'   => 'Tên danh mục này đã tồn tại.',
        ]);

        // Chỉ tạo lại slug khi tên bị thay đổi
        if ($validated['name'] !== $category->name) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name'], $category->id);
        }

        $category->update($validated);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Cập nhật danh mục "' . $category->name . '" thành công!');
    }

    /**
     * Xóa danh mục.
     * Nếu danh mục đang có sản phẩm liên kết (RESTRICT), từ chối và thông báo rõ ràng.
     */
    public function destroy(Category $category)
    {
        $name = $category->name;

        try {
            $category->delete();

            return redirect()
                ->route('categories.index')
                ->with('success', 'Đã xóa danh mục "' . $name . '".');
        } catch (QueryException $e) {
            // Mã lỗi MySQL 1451: Cannot delete or update a parent row (FK RESTRICT)
            return redirect()
                ->route('categories.index')
                ->with('error', 'Không thể xóa danh mục "' . $name . '" vì đang có sản phẩm liên kết. Hãy chuyển hoặc xóa các sản phẩm thuộc danh mục này trước.');
        }
    }

    // ─────────────────────────────────────────────
    // HELPER PRIVATE
    // ─────────────────────────────────────────────

    /**
     * Tạo slug duy nhất từ chuỗi tên.
     * Nếu slug đã tồn tại, tự động thêm hậu tố số: -1, -2, ...
     *
     * @param  string   $name       Tên cần tạo slug
     * @param  int|null $ignoreId   ID của bản ghi hiện tại (khi edit), để tránh xung đột với chính nó
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
