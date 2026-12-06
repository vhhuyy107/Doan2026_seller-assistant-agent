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
            $user = Auth::user();

            // 3. Từ chối tài khoản đang bị khóa và dọn sạch phiên xác thực
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
                ])->onlyInput('email');
            }

            // 4. Đăng nhập thành công -> Tạo lại ID session để chống tấn công Session Fixation
            $request->session()->regenerate();

            // 5. Tránh chuyển hướng intended vào trang không thuộc quyền của role hiện tại
            $intendedPath = parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH) ?: '';

            if ($user->isCustomer()) {
                if (preg_match('#/(dashboard|categories|products|reviews|pricing-suggestions|admin|staff)(/|$)#', $intendedPath)) {
                    $request->session()->forget('url.intended');
                }

                return redirect()->intended(route('shop.index'));
            }

            if ($user->isEmployee()) {
                if (preg_match('#/(dashboard|categories|pricing-suggestions|admin)(/|$)#', $intendedPath)) {
                    $request->session()->forget('url.intended');
                }

                return redirect()->intended(route('products.index'));
            }

            if ($user->isAdmin()) {
                return redirect()->intended(route('dashboard'));
            }

            // Role không hợp lệ -> đưa về /home để tầng phân quyền từ chối truy cập
            $request->session()->forget('url.intended');

            return redirect()->route('home');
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
