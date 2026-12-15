<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Danh sách sản phẩm.
     */
    public function index()
    {
        $products = Product::with('category')->latest()->get();

        return view('products.index', compact('products'));
    }

    /**
     * Form thêm sản phẩm mới.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    /**
     * Lưu sản phẩm mới vào database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'category_id'    => ['required', 'integer', 'exists:categories,id'],
            'price'          => ['required', 'numeric', 'min:0'],
            'cost_price'     => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status'         => ['required', Rule::in(['active', 'inactive'])],
        ], $this->validationMessages());

        // Slug tự động, duy nhất
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);

        // Upload ảnh nếu có
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        } else {
            $validated['image'] = null;
        }

        Product::create($validated);

        return redirect()
            ->route('products.index')
            ->with('success', 'Thêm sản phẩm "' . $validated['name'] . '" thành công!');
    }

    /**
     * Trang chi tiết sản phẩm.
     */
    public function show(Product $product)
    {
        $product->load([
            'category',
            'specifications' => fn ($query) => $query->orderBy('id'),
        ]);

        return view('products.show', compact('product'));
    }

    /**
     * Form chỉnh sửa sản phẩm.
     */
    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Cập nhật thông tin sản phẩm.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'category_id'    => ['required', 'integer', 'exists:categories,id'],
            'price'          => ['required', 'numeric', 'min:0'],
            'cost_price'     => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status'         => ['required', Rule::in(['active', 'inactive'])],
        ], $this->validationMessages());

        // Cập nhật slug chỉ khi tên thay đổi
        if ($validated['name'] !== $product->name) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name'], $product->id);
        }

        $oldImage = $product->image;
        $hasNewImage = false;

        // Xử lý ảnh
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
            $hasNewImage = true;
        } else {
            // Không chọn ảnh mới -> giữ nguyên ảnh cũ, không ghi đè null
            unset($validated['image']);
        }

        $product->update($validated);

        // Chỉ xóa ảnh cũ sau khi cập nhật database thành công
        if ($hasNewImage && $oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Cập nhật sản phẩm "' . $product->name . '" thành công!');
    }

    /**
     * Xóa sản phẩm.
     * Không cho phép xóa cứng nếu sản phẩm đã xuất hiện trong order_items để bảo toàn lịch sử đơn hàng.
     * Các bảng con (specifications, reviews, description_histories, pricing_suggestions)
     * đã khai báo CASCADE trong migration → tự xóa theo khi sản phẩm chưa có đơn hàng.
     */
    public function destroy(Product $product)
    {
        $name  = $product->name;
        $image = $product->image;

        if ($product->orderItems()->exists()) {
            return redirect()
                ->route('products.index')
                ->with('error', 'Không thể xóa sản phẩm "' . $name . '" vì đã có lịch sử đơn hàng. Vui lòng chuyển trạng thái sản phẩm sang Ngừng kinh doanh (inactive) thay vì xóa.');
        }

        try {
            $product->delete();
        } catch (QueryException $e) {
            // Lớp bảo vệ cuối cùng từ khóa ngoại RESTRICT nếu có giao dịch phát sinh đồng thời
            return redirect()
                ->route('products.index')
                ->with('error', 'Không thể xóa sản phẩm "' . $name . '" vì đang liên kết với dữ liệu đơn hàng. Vui lòng chuyển trạng thái sản phẩm sang Ngừng kinh doanh (inactive) thay vì xóa.');
        }

        // Chỉ xóa file ảnh sau khi xóa DB thành công
        if ($image && Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Đã xóa sản phẩm "' . $name . '".');
    }

    // ─────────────────────────────────────────────
    // HELPERS PRIVATE
    // ─────────────────────────────────────────────

    /**
     * Tạo slug duy nhất từ tên sản phẩm.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base    = Str::slug($name);
        $slug    = $base;
        $counter = 1;

        while (
            Product::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Thông báo lỗi validation tiếng Việt.
     */
    private function validationMessages(): array
    {
        return [
            'name.required'        => 'Tên sản phẩm không được để trống.',
            'name.max'             => 'Tên sản phẩm tối đa 255 ký tự.',
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'category_id.exists'   => 'Danh mục không hợp lệ.',
            'price.required'       => 'Giá bán không được để trống.',
            'price.numeric'        => 'Giá bán phải là số.',
            'price.min'            => 'Giá bán không được âm.',
            'cost_price.numeric'      => 'Giá vốn phải là số.',
            'cost_price.min'          => 'Giá vốn không được âm.',
            'stock_quantity.required' => 'Số lượng tồn kho không được để trống.',
            'stock_quantity.integer'  => 'Số lượng tồn kho phải là số nguyên.',
            'stock_quantity.min'      => 'Số lượng tồn kho không được âm.',
            'stock_quantity.max'      => 'Số lượng tồn kho không được vượt quá 2.147.483.647.',
            'image.image'          => 'File tải lên phải là hình ảnh.',
            'image.mimes'          => 'Ảnh chỉ chấp nhận định dạng: JPG, JPEG, PNG, WEBP.',
            'image.max'            => 'Dung lượng ảnh tối đa 2MB.',
            'status.required'      => 'Vui lòng chọn trạng thái.',
            'status.in'            => 'Trạng thái không hợp lệ.',
        ];
    }
}
