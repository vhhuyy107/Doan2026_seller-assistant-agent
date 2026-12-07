<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    /**
     * Hiển thị form đăng ký tài khoản Customer.
     */
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    /**
     * Kiểm tra dữ liệu và tạo tài khoản Customer mới.
     */
    public function register(Request $request)
    {
        // Chỉ chuẩn hóa khoảng trắng khi dữ liệu thực sự là chuỗi (tránh lỗi Array to string conversion)
        $name = $request->input('name');
        $email = $request->input('email');
        $phone = $request->input('phone');

        $request->merge([
            'name' => is_string($name) ? preg_replace('/\s+/', ' ', trim($name)) : $name,
            'email' => is_string($email) ? strtolower(trim($email)) : $email,
            'phone' => is_string($phone) ? preg_replace('/\s+/', '', trim($phone)) : $phone,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^0[0-9]{9}$/'],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:72',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Mật khẩu không được vượt quá 72 bytes (ký tự có dấu chiếm nhiều byte hơn).');
                    }
                },
                'confirmed',
            ],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.string' => 'Họ và tên phải là chuỗi ký tự hợp lệ.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.string' => 'Địa chỉ email phải là chuỗi ký tự hợp lệ.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Địa chỉ email không được vượt quá 255 ký tự.',
            'email.unique' => 'Địa chỉ email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.string' => 'Số điện thoại phải là chuỗi ký tự hợp lệ.',
            'phone.regex' => 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.string' => 'Mật khẩu phải là chuỗi ký tự hợp lệ.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu không được vượt quá 72 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        // Gán tường minh các thuộc tính đã validate; không lấy role/is_active từ request.
        // User model đã có cast 'password' => 'hashed' nên tự động mã hóa khi lưu.
        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->password = $validated['password'];
        $user->role = 'customer';
        $user->is_active = true;
        $user->save();

        return redirect()
            ->route('login')
            ->with('success', 'Đăng ký tài khoản thành công. Vui lòng đăng nhập.');
    }
}
