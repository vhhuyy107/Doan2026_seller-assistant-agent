<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Tạo 2 tài khoản demo: Admin và Employee.
     *
     * Dùng updateOrCreate() để:
     *   - Nếu email chưa tồn tại → tạo mới.
     *   - Nếu email đã tồn tại   → cập nhật thông tin (không tạo bản ghi trùng).
     * Vì vậy chạy Seeder nhiều lần cũng không bị lỗi duplicate.
     *
     * Về password: Hash::make() chuyển chuỗi plaintext thành chuỗi bcrypt.
     * VD: 'Demo@1234' → '$2y$12$...' (không thể đọc ngược lại).
     * Database chỉ lưu chuỗi đã hash, không bao giờ lưu mật khẩu gốc.
     *
     * Lưu ý: User Model có cast 'password' => 'hashed', nhưng Hash::make()
     * được gọi trực tiếp ở đây để code rõ ràng và tường minh hơn.
     * Để tránh double-hash, password được truyền qua Hash::make() thay vì
     * để cast tự xử lý.
     */
    public function run(): void
    {
        // Tài khoản Admin
        User::updateOrCreate(
            // Điều kiện tìm kiếm: tìm theo email
            ['email' => 'admin@example.com'],
            // Dữ liệu tạo mới hoặc cập nhật nếu tìm thấy
            [
                'name'     => 'Admin',
                'password' => Hash::make('Demo@1234'),
                'role'     => 'admin',
            ]
        );

        // Tài khoản Employee
        User::updateOrCreate(
            ['email' => 'employee@example.com'],
            [
                'name'     => 'Employee',
                'password' => Hash::make('Demo@1234'),
                'role'     => 'employee',
            ]
        );
    }
}
