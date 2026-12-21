<?php

namespace Database\Factories;

use App\Enums\VaiTro;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Tạo người dùng giả cho bài kiểm tra.
 * Mặc định là kế toán Trường (nội bộ), vì phần lớn chức năng chỉ dành cho nội bộ.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'ho_ten' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'vai_tro' => VaiTro::KeToan,
            'hoat_dong' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /** Người dùng là admin. */
    public function admin(): static
    {
        return $this->state(fn () => ['vai_tro' => VaiTro::Admin]);
    }
}
