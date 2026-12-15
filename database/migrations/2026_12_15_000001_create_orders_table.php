<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng orders lưu trữ đơn hàng và thông tin snapshot người nhận tại thời điểm đặt.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('order_code', 50)->unique();
            $table->string('recipient_name', 255);
            $table->string('recipient_phone', 20);
            $table->string('shipping_address', 500);
            $table->decimal('subtotal', 15, 2);
            $table->decimal('shipping_fee', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->string('payment_method', 20)->default('cod');
            $table->enum('payment_status', ['unpaid', 'paid', 'partially_refunded', 'refunded'])
                ->default('unpaid');
            $table->enum('status', ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])
                ->default('pending');
            $table->text('note')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Xóa bảng orders khi rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
