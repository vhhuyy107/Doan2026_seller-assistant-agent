<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Tạo tài khoản Customer demo phục vụ kiểm thử trong môi trường phát triển.
     * Không ghi đè mật khẩu nếu tài khoản đã tồn tại, và dừng nếu email đã thuộc vai trò khác.
     */
    public function run(): void
    {
        $email = 'customer@example.com';

        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if (!$existingUser->isCustomer()) {
                $this->command?->warn(
                    "Email {$email} đã tồn tại với vai trò '{$existingUser->role}'. Dừng tạo tài khoản Customer demo."
                );

                return;
            }

            $this->command?->info("Tài khoản Customer demo ({$email}) đã tồn tại, giữ nguyên dữ liệu.");

            return;
        }

        $customer = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Customer Demo',
                'password' => Hash::make('Demo@1234'),
                'role' => 'customer',
            ]
        );

        // Gán is_active tường minh vì cột này không nằm trong $fillable để bảo vệ trước form công khai
        $customer->is_active = true;
        $customer->save();

        $this->command?->info("Đã tạo tài khoản Customer demo: {$email}");
    }
}
