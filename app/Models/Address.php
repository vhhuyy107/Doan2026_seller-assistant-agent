<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    /**
     * Các trường được phép gán hàng loạt (không bao gồm user_id để chống giả mạo).
     */
    protected $fillable = [
        'recipient_name',
        'phone',
        'address',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * Địa chỉ thuộc về một người dùng.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
