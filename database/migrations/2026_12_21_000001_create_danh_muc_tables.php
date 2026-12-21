<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Địa phương / ĐVLK. Đồng bộ từ API hdmdp; giữ luôn % thi và thông tin chi tiền của đơn vị.
        Schema::create('don_vi', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 10)->unique();
            $table->string('ten');
            $table->string('nguon', 20)->default('api');          // api | admin_them
            $table->boolean('con_quyet_toan')->default(true);      // không = không tạo được phiếu mới
            $table->unsignedInteger('ty_le_thi')->nullable();      // phần vạn; trống coi như 0%
            $table->string('so_hop_dong_thi', 100)->nullable();
            $table->string('nam_hop_dong_thi', 10)->nullable();
            $table->string('ma_so_thue', 20)->nullable();
            $table->string('ngan_hang')->nullable();
            $table->string('so_tai_khoan', 30)->nullable();
            $table->string('chu_tai_khoan')->nullable();
            $table->timestamp('dong_bo_luc')->nullable();
            $table->timestamps();
        });

        // Thông tin lớp như API trả về (dslopdp). Không có %, không sửa tay.
        Schema::create('lop', function (Blueprint $table) {
            $table->id();
            $table->string('ma_lop', 20)->unique();
            $table->string('ten_lop')->nullable();
            $table->string('nien_khoa', 50)->nullable();
            $table->string('ten_nganh')->nullable();
            $table->string('ma_he', 5)->nullable()->index();       // TX | VL
            $table->string('ten_he', 100)->nullable();
            $table->string('ma_dp', 10)->nullable()->index();      // đơn vị API báo, chỉ để tham khảo
            $table->string('nguon', 20)->default('api');          // api | du_lieu_cu
            $table->timestamp('dong_bo_luc')->nullable();
            $table->timestamps();
        });

        // Danh sách lớp của từng đơn vị, kèm % học phí. Thay link_unit_accounting. Chỉ do người quyết định.
        Schema::create('don_vi_lop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('don_vi')->restrictOnDelete();
            $table->string('ma_lop', 20);
            $table->foreign('ma_lop')->references('ma_lop')->on('lop')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('ty_le')->default(0);
            $table->string('so_hop_dong', 100)->nullable();
            $table->string('nam_hop_dong', 10)->nullable();
            $table->string('nguon', 20);                           // du_lieu_cu | admin_them | sao_chep | yeu_cau
            $table->foreignId('sao_chep_tu_don_vi_id')->nullable()->constrained('don_vi')->nullOnDelete();
            $table->timestamps();
            $table->unique(['don_vi_id', 'ma_lop']);
            $table->index('ma_lop');
        });

        // ĐVLK được xem đơn vị nào (kế toán, admin xem tất cả nên không cần dòng). Thay user_link_unit.
        Schema::create('user_don_vi', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('don_vi_id')->constrained('don_vi')->cascadeOnDelete();
            $table->primary(['user_id', 'don_vi_id']);
        });

        // Quyền cấp riêng từng người (xem doanh thu, xem thống kê).
        Schema::create('user_quyen_them', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('quyen', 40);
            $table->primary(['user_id', 'quyen']);
        });

        // Danh bạ người nhận tiền (không nhất thiết có tài khoản), dùng cho quyết toán tuyển sinh.
        Schema::create('nguoi_nhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('don_vi')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ho_ten');
            $table->string('cccd', 12)->nullable();
            $table->string('ma_so_thue', 20)->nullable();
            $table->string('chuc_vu')->nullable();
            $table->string('ngan_hang')->nullable();
            $table->string('so_tai_khoan', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nguoi_nhan');
        Schema::dropIfExists('user_quyen_them');
        Schema::dropIfExists('user_don_vi');
        Schema::dropIfExists('don_vi_lop');
        Schema::dropIfExists('lop');
        Schema::dropIfExists('don_vi');
    }
};
