<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAddressController extends Controller
{
    /**
     * Hiển thị sổ địa chỉ giao hàng của khách hàng đang đăng nhập.
     */
    public function index(Request $request): View
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('account.addresses.index', compact('addresses'));
    }

    /**
     * Thêm địa chỉ giao hàng mới cho khách hàng đang đăng nhập.
     * Địa chỉ đầu tiên tự động là mặc định.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $wantsDefault = $this->parseDefaultFlag($request->input('is_default'));

        DB::transaction(function () use ($request, $validated, $wantsDefault): void {
            // Khóa bản ghi user để tránh xung đột khi cập nhật cờ địa chỉ mặc định đồng thời
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasAnyAddress = $user->addresses()->exists();
            $isDefault = !$hasAnyAddress || $wantsDefault;

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'is_default' => $isDefault,
            ]);
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Thêm địa chỉ giao hàng thành công.');
    }

    /**
     * Hiển thị form chỉnh sửa địa chỉ thuộc chính khách hàng đang đăng nhập.
     * Trả HTTP 404 nếu địa chỉ không tồn tại hoặc thuộc khách hàng khác.
     */
    public function edit(Request $request, string $address): View
    {
        $editingAddress = $request->user()
            ->addresses()
            ->whereKey($address)
            ->firstOrFail();

        return view('account.addresses.edit', [
            'address' => $editingAddress,
        ]);
    }

    /**
     * Cập nhật địa chỉ giao hàng thuộc chính khách hàng đang đăng nhập.
     */
    public function update(Request $request, string $address): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $wantsDefault = $this->parseDefaultFlag($request->input('is_default'));

        DB::transaction(function () use ($request, $address, $validated, $wantsDefault): void {
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $target = $user->addresses()
                ->whereKey($address)
                ->firstOrFail();

            if ($wantsDefault) {
                $user->addresses()
                    ->where('id', '!=', $target->id)
                    ->update(['is_default' => false]);
                $target->is_default = true;
            }

            $target->recipient_name = $validated['recipient_name'];
            $target->phone = $validated['phone'];
            $target->address = $validated['address'];
            $target->save();
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Cập nhật địa chỉ giao hàng thành công.');
    }

    /**
     * Đặt một địa chỉ thuộc khách hàng đang đăng nhập làm địa chỉ mặc định.
     */
    public function setDefault(Request $request, string $address): RedirectResponse
    {
        DB::transaction(function () use ($request, $address): void {
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $target = $user->addresses()
                ->whereKey($address)
                ->firstOrFail();

            $user->addresses()->update(['is_default' => false]);
            $target->is_default = true;
            $target->save();
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Đã cập nhật địa chỉ giao hàng mặc định.');
    }

    /**
     * Xóa địa chỉ giao hàng thuộc khách hàng đang đăng nhập.
     * Nếu xóa địa chỉ mặc định, tự động chọn địa chỉ còn lại có ID nhỏ nhất làm mặc định.
     */
    public function destroy(Request $request, string $address): RedirectResponse
    {
        DB::transaction(function () use ($request, $address): void {
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $target = $user->addresses()
                ->whereKey($address)
                ->firstOrFail();

            $wasDefault = (bool) $target->is_default;
            $target->delete();

            if ($wasDefault) {
                $nextDefault = $user->addresses()
                    ->orderBy('id', 'asc')
                    ->first();

                if ($nextDefault !== null) {
                    $nextDefault->is_default = true;
                    $nextDefault->save();
                }
            }
        });

        return redirect()
            ->route('account.addresses.index')
            ->with('success', 'Xóa địa chỉ giao hàng thành công.');
    }

    /**
     * Chuẩn hóa an toàn (chống array) và validate dữ liệu địa chỉ.
     */
    private function validateAddress(Request $request): array
    {
        $recipientName = $request->input('recipient_name');
        $phone = $request->input('phone');
        $addressText = $request->input('address');

        $request->merge([
            'recipient_name' => is_string($recipientName) ? preg_replace('/\s+/', ' ', trim($recipientName)) : $recipientName,
            'phone' => is_string($phone) ? preg_replace('/\s+/', '', trim($phone)) : $phone,
            'address' => is_string($addressText) ? preg_replace('/\s+/', ' ', trim($addressText)) : $addressText,
        ]);

        return $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^0[0-9]{9}$/'],
            'address' => ['required', 'string', 'max:500'],
        ], [
            'recipient_name.required' => 'Vui lòng nhập tên người nhận.',
            'recipient_name.string' => 'Tên người nhận phải là chuỗi ký tự hợp lệ.',
            'recipient_name.max' => 'Tên người nhận không được vượt quá 255 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.string' => 'Số điện thoại phải là chuỗi ký tự hợp lệ.',
            'phone.regex' => 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0.',
            'address.required' => 'Vui lòng nhập địa chỉ đầy đủ.',
            'address.string' => 'Địa chỉ phải là chuỗi ký tự hợp lệ.',
            'address.max' => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);
    }

    /**
     * Kiểm tra cờ is_default an toàn kể cả khi client gửi mảng.
     */
    private function parseDefaultFlag(mixed $raw): bool
    {
        return is_scalar($raw) && in_array((string) $raw, ['1', 'true', 'on'], true);
    }
}
