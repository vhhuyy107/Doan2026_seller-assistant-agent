<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng description_histories – lịch sử mô tả AI sinh ra.
     *
     * FK product_id: CASCADE – xóa product thì xóa lịch sử theo.
     * FK user_id:    SET NULL – xóa user thì cột user_id thành NULL,
     *                           bản ghi lịch sử vẫn được giữ lại.
     */
    public function up(): void
    {
        Schema::create('description_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();            // CASCADE
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();              // SET NULL
            $table->text('content');             // Nội dung mô tả AI sinh ra
            $table->string('tone', 100)->nullable();            // VD: chuyên nghiệp
            $table->string('target_audience', 100)->nullable(); // VD: sinh viên
            $table->boolean('is_applied')->default(false);      // Đã áp dụng chưa
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('description_histories');
    }
};
