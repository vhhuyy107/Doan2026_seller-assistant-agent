<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Specification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpecificationController extends Controller
{
    /**
     * Hiển thị form thêm thông số kỹ thuật cho sản phẩm.
     */
    public function create(Product $product)
    {
        return view('specifications.create', compact('product'));
    }

    /**
     * Lưu thông số kỹ thuật mới của sản phẩm.
     */
    public function store(Request $request, Product $product)
    {
        $this->normalizeInput($request);

        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('specifications', 'key')->where(
                    fn ($query) => $query->where('product_id', $product->id)
                ),
            ],
            'value' => ['required', 'string', 'max:255'],
        ], $this->validationMessages());

        try {
            $product->specifications()->create([
                'key' => $validated['key'],
                'value' => $validated['value'],
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()
                ->withInput()
                ->withErrors(['key' => 'Tên thông số này đã tồn tại trong sản phẩm.']);
        }

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Thêm thông số kỹ thuật "' . $validated['key'] . '" thành công!');
    }

    /**
     * Hiển thị form chỉnh sửa thông số kỹ thuật.
     */
    public function edit(Product $product, Specification $specification)
    {
        $this->ensureBelongsToProduct($product, $specification);

        return view('specifications.edit', compact('product', 'specification'));
    }

    /**
     * Cập nhật thông số kỹ thuật của sản phẩm.
     */
    public function update(Request $request, Product $product, Specification $specification)
    {
        $this->ensureBelongsToProduct($product, $specification);
        $this->normalizeInput($request);

        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('specifications', 'key')
                    ->where(fn ($query) => $query->where('product_id', $product->id))
                    ->ignore($specification->id),
            ],
            'value' => ['required', 'string', 'max:255'],
        ], $this->validationMessages());

        try {
            $specification->update([
                'key' => $validated['key'],
                'value' => $validated['value'],
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()
                ->withInput()
                ->withErrors(['key' => 'Tên thông số này đã tồn tại trong sản phẩm.']);
        }

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Cập nhật thông số kỹ thuật "' . $specification->key . '" thành công!');
    }

    /**
     * Xóa thông số kỹ thuật khỏi sản phẩm.
     */
    public function destroy(Product $product, Specification $specification)
    {
        $this->ensureBelongsToProduct($product, $specification);

        $key = $specification->key;
        $specification->delete();

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Đã xóa thông số kỹ thuật "' . $key . '".');
    }

    // ─────────────────────────────────────────────
    // HELPERS PRIVATE
    // ─────────────────────────────────────────────

    /**
     * Đảm bảo thông số thuộc đúng sản phẩm trên URL, nếu không trả HTTP 404.
     */
    private function ensureBelongsToProduct(Product $product, Specification $specification): void
    {
        if ((int) $specification->product_id !== (int) $product->id) {
            abort(404);
        }
    }

    /**
     * Chỉ chuẩn hóa khoảng trắng đầu/cuối nếu dữ liệu là chuỗi (tránh lỗi array).
     */
    private function normalizeInput(Request $request): void
    {
        $key = $request->input('key');
        $value = $request->input('value');

        $request->merge([
            'key' => is_string($key) ? trim($key) : $key,
            'value' => is_string($value) ? trim($value) : $value,
        ]);
    }

    /**
     * Thông báo validation tiếng Việt.
     */
    private function validationMessages(): array
    {
        return [
            'key.required' => 'Tên thông số không được để trống.',
            'key.string' => 'Tên thông số phải là chuỗi ký tự hợp lệ.',
            'key.max' => 'Tên thông số tối đa 255 ký tự.',
            'key.unique' => 'Tên thông số này đã tồn tại trong sản phẩm.',
            'value.required' => 'Giá trị thông số không được để trống.',
            'value.string' => 'Giá trị thông số phải là chuỗi ký tự hợp lệ.',
            'value.max' => 'Giá trị thông số tối đa 255 ký tự.',
        ];
    }
}
