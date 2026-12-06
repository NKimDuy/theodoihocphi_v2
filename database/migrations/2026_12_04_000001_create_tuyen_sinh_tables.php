<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Các bảng của chức năng "Quyết toán tiền tuyển sinh cho đơn vị liên kết".
 *
 *  tuyen_sinh_thanh_toan  : 1 dòng = 1 bộ bảng thanh toán (bảng 1, 2, 3) của MỘT đơn vị liên kết.
 *  tuyen_sinh_sinh_vien   : danh sách sinh viên import từ file Excel của bộ bảng đó.
 *  tuyen_sinh_nguoi_nhan  : các dòng người nhận tiền ở bảng 2 (phần I, phần II) và bảng 3.
 *  tuyen_sinh_nhat_ky     : nhật ký thao tác (tạo, lưu, đổi trạng thái...).
 *
 * Quy ước: tiền lưu kiểu số nguyên (đồng); tỷ lệ lưu số nguyên "phần vạn" (20% = 2000).
 * Các giá trị TÍNH ĐƯỢC (mức chi cho đơn vị, tổng (I)...) không lưu mà tính lại mỗi lần
 * bằng App\Services\TuyenSinh\TinhToanThanhToan, để không bao giờ lệch với dữ liệu gốc.
 * Riêng tổng số SV và tổng học phí được lưu thêm để hiển thị nhanh ở danh sách.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuyen_sinh_thanh_toan', function (Blueprint $table) {
            $table->id();

            // Đơn vị liên kết: mã lấy từ API, tên lưu lại tại thời điểm lập (cho phép sửa cách viết khi in)
            $table->string('ma_dvlk', 20)->index();
            $table->string('ten_dvlk');

            // Thông tin chung in trên đầu các bảng
            $table->string('thoi_gian_tuyen_sinh')->nullable();   // "Tháng 07/2025 đến tháng 04/2026"
            $table->string('khoa_tuyen_sinh')->nullable();        // "Đợt 1 NH 2025-2026, 04/2025, 01/2026"
            $table->string('so_hop_dong', 100)->nullable();       // "596/HĐ-ĐHM"
            $table->date('ngay_hop_dong')->nullable();            // 2023-12-29
            $table->string('noi_dung_cong_viec')->default('Phí tuyển sinh');
            $table->string('nguon_kinh_phi')->default('Kinh phí trường');

            // Bảng 1 - phần nhập tay
            $table->string('mst', 20)->nullable();
            $table->unsignedInteger('ty_le_don_vi')->nullable();          // phần vạn: 20% = 2000
            $table->unsignedInteger('dinh_muc_nhan_su')->default(300000); // đồng / sinh viên
            $table->string('ngan_hang')->nullable();
            $table->string('so_tai_khoan', 30)->nullable();

            // Bảng 2 - tỷ lệ chi phí quản lý (phần vạn: 5% = 500)
            $table->unsignedInteger('ty_le_quan_ly')->nullable();

            // Bảng 3 có được tạo hay không
            $table->boolean('co_bang_bo_sung')->default(false);

            // Số liệu tổng hợp từ danh sách sinh viên (cập nhật mỗi lần import)
            $table->unsignedInteger('tong_so_sinh_vien')->default(0);
            $table->unsignedBigInteger('tong_hoc_phi')->default(0);
            $table->string('ten_file_import')->nullable();

            // Người ký (chức danh cố định, chỉ nhập họ tên) và ngày lập
            $table->string('ky_ban_giam_hieu', 100)->nullable();
            $table->string('ky_phu_trach_ke_toan', 100)->nullable();
            $table->string('ky_lanh_dao_don_vi', 100)->nullable();
            $table->string('ky_nguoi_lap_bang', 100)->nullable();
            $table->date('ngay_lap');

            // Trạng thái
            $table->string('trang_thai', 30)->default('nhap_thong_tin')->index();
            $table->timestamp('hoan_tat_luc')->nullable();
            $table->timestamp('thanh_toan_luc')->nullable();

            $table->foreignId('nguoi_tao_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tuyen_sinh_sinh_vien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thanh_toan_id')->constrained('tuyen_sinh_thanh_toan')->cascadeOnDelete();
            $table->unsignedInteger('stt');
            $table->string('ho_dem', 100);
            $table->string('ten', 50);
            $table->string('ket_qua', 50);
            $table->string('khoa_hoc', 100);
            $table->string('nganh_hoc', 150);
            // UNIQUE trên toàn bảng: một sinh viên chỉ được thanh toán tiền tuyển sinh MỘT lần.
            $table->string('mssv', 20)->unique();
            $table->string('hoc_ky_dau_tien', 50);
            $table->unsignedBigInteger('hoc_phi');
            $table->string('tinh_trang', 30);
            $table->timestamps();
        });

        Schema::create('tuyen_sinh_nguoi_nhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thanh_toan_id')->constrained('tuyen_sinh_thanh_toan')->cascadeOnDelete();
            $table->string('loai', 20);                      // quan_ly | tu_van | bo_sung
            $table->unsignedInteger('thu_tu');
            $table->string('ho_ten', 100);
            $table->string('cccd', 12)->nullable();
            $table->string('mst', 20)->nullable();
            $table->string('chuc_vu')->nullable();           // bảng 2
            $table->string('noi_dung_cong_viec')->nullable(); // bảng 3
            $table->unsignedBigInteger('so_tien')->nullable();      // bảng 2 phần I: nhập tay
            $table->unsignedInteger('dinh_muc')->nullable();        // phần II, bảng 3
            $table->unsignedInteger('so_luong_sv')->nullable();     // phần II, bảng 3
            $table->unsignedBigInteger('thue_tncn')->nullable();    // bảng 3: nhập tay
            $table->string('ngan_hang')->nullable();
            $table->string('so_tai_khoan', 30)->nullable();
            $table->timestamps();

            $table->index(['thanh_toan_id', 'loai', 'thu_tu']);
        });

        Schema::create('tuyen_sinh_nhat_ky', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thanh_toan_id')->constrained('tuyen_sinh_thanh_toan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('hanh_dong', 50);
            $table->text('ghi_chu')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuyen_sinh_nhat_ky');
        Schema::dropIfExists('tuyen_sinh_nguoi_nhan');
        Schema::dropIfExists('tuyen_sinh_sinh_vien');
        Schema::dropIfExists('tuyen_sinh_thanh_toan');
    }
};
