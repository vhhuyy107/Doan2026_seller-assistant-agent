<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Hiển thị form đăng nhập.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Xử lý xác thực người dùng khi gửi form đăng nhập.
     */
    public function login(Request $request)
    {
        // 1. Validate dữ liệu đầu vào phía server
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        // 2. Thử đăng nhập với Auth::attempt (hỗ trợ tính năng ghi nhớ đăng nhập)
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            // 3. Đăng nhập thành công -> Tạo lại ID session để chống tấn công Session Fixation
            $request->session()->regenerate();

            // Chuyển hướng người dùng tới URL họ định vào trước đó, hoặc mặc định về /home
            return redirect()->intended('/home');
        }

        // 4. Đăng nhập thất bại -> Trả về lỗi và giữ lại giá trị ô email
        return back()->withErrors([
            'email' => 'Email hoặc mật khẩu không chính xác.',
        ])->onlyInput('email');
    }

    /**
     * Xử lý đăng xuất người dùng.
     */
    public function logout(Request $request)
    {
        // 1. Hủy trạng thái đăng nhập trong Auth
        Auth::logout();

        // 2. Hủy session hiện tại
        $request->session()->invalidate();

        // 3. Tạo lại token CSRF mới để bảo mật form
        $request->session()->regenerateToken();

        // Chuyển hướng về trang đăng nhập kèm thông báo
        return redirect('/login')->with('success', 'Bạn đã đăng xuất thành công.');
    }
}
