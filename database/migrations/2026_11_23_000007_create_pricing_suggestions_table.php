<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng pricing_suggestions – lịch sử gợi ý giá bán của AI.
     *
     * FK product_id: CASCADE – xóa product thì xóa gợi ý theo.
     * FK user_id:    SET NULL – xóa user thì user_id thành NULL,
     *                           bản ghi gợi ý vẫn được giữ lại.
     */
    public function up(): void
    {
        Schema::create('pricing_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();            // CASCADE
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();              // SET NULL
            $table->decimal('suggested_price', 15, 2); // Giá AI đề xuất
            $table->text('promotion')->nullable();      // Nội dung khuyến mãi
            $table->text('reason')->nullable();         // Lý do AI đưa ra
            $table->boolean('is_applied')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_suggestions');
    }
};
