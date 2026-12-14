<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng addresses lưu sổ địa chỉ giao hàng của khách hàng.
     * Không tạo unique constraint trên (user_id, is_default) vì một khách hàng
     * có thể có nhiều địa chỉ không mặc định (is_default = false).
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('recipient_name', 255);
            $table->string('phone', 20);
            $table->string('address', 500);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Xóa bảng addresses khi rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
