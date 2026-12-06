<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mở rộng bảng users để hỗ trợ vai trò Customer, số điện thoại và trạng thái khóa tài khoản.
     * - Mở rộng ENUM role thêm 'customer' (vẫn giữ default 'employee').
     * - Thêm phone (nullable) và is_active (default true).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'employee', 'customer'])
                ->default('employee')
                ->change();

            $table->string('phone', 20)
                ->nullable()
                ->after('role');

            $table->boolean('is_active')
                ->default(true)
                ->after('phone');
        });
    }

    /**
     * Thu hồi thay đổi của migration này.
     * Không tự động chuyển Customer thành Employee hay xóa tài khoản để tránh mất dữ liệu.
     */
    public function down(): void
    {
        if (DB::table('users')->where('role', 'customer')->exists()) {
            throw new RuntimeException(
                'Không thể rollback vì bảng users đang có tài khoản role customer. Vui lòng xử lý dữ liệu customer trước khi thu hẹp ENUM role.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_active']);
            $table->enum('role', ['admin', 'employee'])
                ->default('employee')
                ->change();
        });
    }
};
