<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * DatabaseSeeder là điểm vào duy nhất khi chạy: php artisan db:seed
     * Nó gọi lần lượt các Seeder con theo thứ tự cần thiết.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
