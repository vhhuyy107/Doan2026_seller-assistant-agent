<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng reviews – đánh giá sản phẩm.
     * rating từ 1-5 được validate ở tầng Laravel (không validate ở DB).
     * analyzed_at: thời điểm AI phân tích sentiment.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();            // CASCADE
            $table->string('reviewer_name');
            $table->tinyInteger('rating')->unsigned(); // 1-5, validate ở Laravel
            $table->text('content');
            $table->enum('status', ['pending', 'approved', 'rejected'])
                  ->default('pending');
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])
                  ->nullable();                  // AI phân loại
            $table->text('ai_reply')->nullable();      // AI soạn phản hồi
            $table->enum('reply_status', ['draft', 'confirmed'])
                  ->nullable();                  // Trạng thái phản hồi
            $table->timestamp('analyzed_at')->nullable(); // Thời điểm AI phân tích
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
