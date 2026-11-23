<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng specifications – thông số kỹ thuật của sản phẩm.
     * FK product_id dùng CASCADE: xóa product thì xóa specs theo.
     * Unique composite (product_id, key): không cho trùng tên thông số
     * trên cùng một sản phẩm. VD: không thể có 2 dòng "RAM" cho product #1.
     */
    public function up(): void
    {
        Schema::create('specifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();            // CASCADE
            $table->string('key');               // VD: RAM, CPU, Màn hình
            $table->string('value');             // VD: 8GB, Intel i7, 6.1 inch
            $table->timestamps();

            // Unique composite: mỗi product chỉ có 1 dòng cho mỗi key
            $table->unique(['product_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specifications');
    }
};
