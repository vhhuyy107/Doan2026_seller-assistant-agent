<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    /**
     * Hiển thị trang thông tin cá nhân của khách hàng đang đăng nhập.
     */
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Cập nhật họ tên và số điện thoại cho khách hàng đang đăng nhập.
     * Không cho phép thay đổi email, role, is_active hoặc password.
     */
    public function update(Request $request): RedirectResponse
    {
        // Chỉ chuẩn hóa khi dữ liệu thực sự là chuỗi (tránh lỗi Array to string conversion)
        $name = $request->input('name');
        $phone = $request->input('phone');

        $request->merge([
            'name' => is_string($name) ? preg_replace('/\s+/', ' ', trim($name)) : $name,
            'phone' => is_string($phone) ? preg_replace('/\s+/', '', trim($phone)) : $phone,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^0[0-9]{9}$/'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.string' => 'Họ và tên phải là chuỗi ký tự hợp lệ.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.string' => 'Số điện thoại phải là chuỗi ký tự hợp lệ.',
            'phone.regex' => 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0.',
        ]);

        // Gán tường minh đúng 2 trường được phép cập nhật
        $user = $request->user();
        $user->name = $validated['name'];
        $user->phone = $validated['phone'];
        $user->save();

        return redirect()
            ->route('account.profile.edit')
            ->with('success', 'Cập nhật thông tin cá nhân thành công.');
    }
}
