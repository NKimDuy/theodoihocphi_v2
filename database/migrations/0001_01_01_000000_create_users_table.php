<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tài khoản người dùng. Thay bảng `user` cũ (khóa chính là email, 2 cột mật khẩu hash_hmac).
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('ho_ten');
            $table->string('dien_thoai', 20)->nullable();
            $table->string('password')->nullable();
            // Mã mật khẩu của hệ thống cũ (hash_hmac sha256, khóa = email). Lần đăng nhập đầu khớp thì đổi sang bcrypt rồi xóa.
            $table->string('mat_khau_cu', 128)->nullable();
            $table->string('mat_khau_cu_2', 128)->nullable();
            $table->string('vai_tro', 20)->index();
            $table->string('chuc_danh', 30)->nullable();
            $table->boolean('hoat_dong')->default(true);
            $table->timestamp('dang_nhap_luc')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
