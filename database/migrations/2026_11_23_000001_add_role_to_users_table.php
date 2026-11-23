<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Thêm cột role vào bảng users đã có sẵn.
     * Dùng Schema::table (không phải Schema::create) vì bảng đã tồn tại.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'employee'])
                  ->default('employee')
                  ->after('password');
        });
    }

    /**
     * Khi rollback: xóa cột role khỏi bảng users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
