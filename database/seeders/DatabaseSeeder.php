<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Tạo tài khoản dùng cho buổi demo.
     * Email / tên / mật khẩu lấy từ .env (DEMO_EMAIL, DEMO_NAME, DEMO_PASSWORD).
     * Nếu không khai báo DEMO_PASSWORD, hệ thống tự sinh mật khẩu ngẫu nhiên và in ra màn hình.
     */
    public function run(): void
    {
        $email = env('DEMO_EMAIL', 'admin@example.com');
        $matKhau = env('DEMO_PASSWORD') ?: Str::password(12, symbols: false);

        User::updateOrCreate(
            ['email' => $email],
            ['name' => env('DEMO_NAME', 'Người lập bảng (demo)'), 'password' => $matKhau],
        );

        $this->command?->info("Tài khoản demo: {$email} / mật khẩu: {$matKhau}");
    }
}
