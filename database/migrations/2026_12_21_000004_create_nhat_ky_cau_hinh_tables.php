<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhat_ky_dang_nhap', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('thanh_cong');
            $table->string('ip', 45)->nullable();
            $table->string('trinh_duyet')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Mỗi lần gọi API từ trang "Kiểm tra API" (có dữ liệu SV nên phải ghi lại).
        Schema::create('nhat_ky_api', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('api', 80);
            $table->json('tham_so')->nullable();
            $table->boolean('thanh_cong');
            $table->unsignedInteger('thoi_gian_ms')->nullable();
            $table->unsignedInteger('so_dong')->nullable();
            $table->text('loi')->nullable();
            $table->string('nguon', 20)->default('kiem_tra');      // kiem_tra | he_thong
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Đổi vai trò, đơn vị, quyền, khóa/mở tài khoản.
        Schema::create('lich_su_nguoi_dung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('hanh_dong', 40);
            $table->json('du_lieu')->nullable();
            $table->foreignId('nguoi_thuc_hien_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // Cấu hình chung dạng tên – giá trị (người ký, email…).
        Schema::create('cau_hinh', function (Blueprint $table) {
            $table->string('ten', 60)->primary();
            $table->text('gia_tri')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cau_hinh');
        Schema::dropIfExists('lich_su_nguoi_dung');
        Schema::dropIfExists('nhat_ky_api');
        Schema::dropIfExists('nhat_ky_dang_nhap');
    }
};
