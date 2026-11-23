<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Xử lý request đi qua middleware phân quyền role.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Danh sách vai trò được phép truy cập (VD: 'admin', 'employee')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Kiểm tra người dùng đã đăng nhập chưa
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // 2. Lấy role của tài khoản hiện tại
        $userRole = auth()->user()->role;

        // 3. So khớp role với danh sách role được phép
        if (!in_array($userRole, $roles, true)) {
            // Đã đăng nhập nhưng không đủ quyền -> Chặn lại với mã lỗi HTTP 403 Forbidden
            abort(403, 'Bạn không có quyền truy cập trang này (Chỉ dành cho: ' . implode(', ', $roles) . ').');
        }

        return $next($request);
    }
}
