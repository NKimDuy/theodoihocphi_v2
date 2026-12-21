<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phiếu quyết toán (học phí và thi; cả phiếu bổ sung). Gộp accounting + elo_accounting.
        Schema::create('quyet_toan', function (Blueprint $table) {
            $table->id();
            $table->string('so_phieu', 50)->unique();
            $table->string('loai', 10);                            // hoc_phi | thi
            $table->foreignId('phieu_goc_id')->nullable()->constrained('quyet_toan')->restrictOnDelete();
            $table->foreignId('don_vi_id')->constrained('don_vi')->restrictOnDelete();
            $table->string('ten_don_vi');                          // tên lúc lập phiếu
            $table->string('he', 5);                               // TX | VL | TT
            $table->string('nam_hoc', 9)->nullable();
            $table->unsignedTinyInteger('dot')->nullable();
            $table->date('tu_ngay')->nullable();
            $table->date('den_ngay')->nullable();
            $table->string('nhhk', 5)->nullable();
            $table->unsignedBigInteger('tong_tien_sv')->default(0);
            $table->unsignedBigInteger('tien_quyet_toan')->default(0);
            $table->bigInteger('tien_bo_sung')->default(0);
            $table->string('trang_thai', 20)->index();
            $table->text('ghi_chu')->nullable();
            $table->json('nguoi_ky')->nullable();                  // chép từ cấu hình khi Hoàn tất
            $table->foreignId('nguoi_tao_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('gui_luc')->nullable();
            $table->timestamp('dvlk_xac_nhan_luc')->nullable();
            $table->timestamp('hoan_tat_luc')->nullable();
            $table->date('ngay_chi')->nullable();
            $table->timestamps();
            $table->index(['don_vi_id', 'loai']);
        });

        // Bảng tổng in trên phiếu: học phí mỗi lớp một dòng, thi mỗi môn một dòng.
        Schema::create('quyet_toan_tong_hop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quyet_toan_id')->constrained('quyet_toan')->cascadeOnDelete();
            $table->string('ma_lop', 20)->nullable();
            $table->string('ten_lop')->nullable();
            $table->string('ma_mh', 20)->nullable();
            $table->string('ten_mh')->nullable();
            $table->unsignedInteger('so_sv')->default(0);
            $table->unsignedBigInteger('tong_tien');
            $table->unsignedInteger('ty_le');
            $table->unsignedBigInteger('tien_chi');
            $table->unique(['quyet_toan_id', 'ma_lop']);
            $table->unique(['quyet_toan_id', 'ma_mh']);
        });

        // Mỗi môn của mỗi hóa đơn một dòng. Gộp student_accounting + elo_student_accounting. Nơi chống trùng.
        Schema::create('quyet_toan_chi_tiet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quyet_toan_id')->constrained('quyet_toan')->cascadeOnDelete();
            $table->string('loai', 10);
            $table->string('id_invoice', 30);
            $table->string('id_pthu', 30)->nullable()->index();
            $table->string('so_invoice', 20)->nullable();
            $table->string('so_ctu', 30)->nullable();
            $table->string('is_huy_invoice', 10)->nullable();
            $table->string('nhhk', 5)->nullable();
            $table->dateTime('ngay_dong')->nullable();
            $table->string('ghi_chu_phieu_thu')->nullable();
            $table->string('ma_sv', 20)->index();
            $table->string('ho_lot', 100)->nullable();
            $table->string('ten', 50)->nullable();
            $table->string('ma_lop_sv', 20)->nullable();
            $table->string('ten_lop_sv')->nullable();
            $table->string('ma_mh', 20);
            $table->string('ten_mh')->nullable();
            $table->decimal('so_tin_chi', 4, 1)->nullable();
            $table->string('nhom_to', 20);
            $table->string('loai_dk', 20)->nullable();
            $table->string('ma_lop', 20)->nullable()->index();
            $table->string('nhom_thi', 30)->nullable();
            $table->string('to_thi', 30)->nullable();
            $table->string('ma_dp_thi', 10)->nullable();
            $table->unsignedBigInteger('phai_thu');
            $table->unique(['loai', 'id_invoice', 'ma_mh', 'nhom_to'], 'qtct_chong_trung');
        });

        // Dòng API trả về nhưng không tính. Không có UNIQUE nên không khóa dòng nào.
        Schema::create('quyet_toan_bi_loai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quyet_toan_id')->constrained('quyet_toan')->cascadeOnDelete();
            $table->string('ly_do', 30);
            $table->string('chi_tiet_ly_do')->nullable();
            $table->string('id_invoice', 30)->nullable();
            $table->string('id_pthu', 30)->nullable();
            $table->string('so_ctu', 30)->nullable();
            $table->string('ma_sv', 20)->nullable();
            $table->string('ho_ten', 150)->nullable();
            $table->string('ma_mh', 20)->nullable();
            $table->string('ten_mh')->nullable();
            $table->string('nhom_to', 20)->nullable();
            $table->string('ma_lop', 20)->nullable();
            $table->string('ma_dp_thi', 10)->nullable();
            $table->dateTime('ngay_dong')->nullable();
            $table->unsignedBigInteger('phai_thu')->default(0);
        });

        // Khoản chi thêm trên phiếu đã Hoàn tất. Lưu là khóa; chỉ admin sửa/xóa (xóa mềm).
        Schema::create('quyet_toan_chi_bo_sung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quyet_toan_id')->constrained('quyet_toan')->cascadeOnDelete();
            $table->string('kieu', 10)->default('tien');
            $table->bigInteger('so_tien');
            $table->text('ly_do');
            $table->foreignId('nguoi_tao_id')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        // Nhật ký của phiếu. Chỉ thêm, không sửa, không xóa.
        Schema::create('quyet_toan_lich_su', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quyet_toan_id')->constrained('quyet_toan')->cascadeOnDelete();
            $table->string('hanh_dong', 30);
            $table->string('tu_trang_thai', 20)->nullable();
            $table->string('den_trang_thai', 20)->nullable();
            $table->text('ly_do')->nullable();
            $table->json('du_lieu')->nullable();
            $table->foreignId('nguoi_thuc_hien_id')->constrained('users')->restrictOnDelete();
            $table->string('vai_tro', 20);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quyet_toan_lich_su');
        Schema::dropIfExists('quyet_toan_chi_bo_sung');
        Schema::dropIfExists('quyet_toan_bi_loai');
        Schema::dropIfExists('quyet_toan_chi_tiet');
        Schema::dropIfExists('quyet_toan_tong_hop');
        Schema::dropIfExists('quyet_toan');
    }
};
