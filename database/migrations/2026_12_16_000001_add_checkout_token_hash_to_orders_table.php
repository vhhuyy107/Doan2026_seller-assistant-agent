<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung cột checkout_token_hash vào bảng orders để chống đặt hàng trùng ở tầng database.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('checkout_token_hash', 64)
                ->nullable()
                ->unique()
                ->after('order_code');
        });
    }

    /**
     * Xóa ràng buộc duy nhất và cột checkout_token_hash khi rollback.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_token_hash']);
            $table->dropColumn('checkout_token_hash');
        });
    }
};
