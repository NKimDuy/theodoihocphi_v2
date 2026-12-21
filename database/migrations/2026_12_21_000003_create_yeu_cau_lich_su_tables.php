<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kế toán đề nghị sửa % / thêm lớp; admin duyệt hoặc từ chối.
        Schema::create('yeu_cau_danh_muc', function (Blueprint $table) {
            $table->id();
            $table->string('loai', 20);
            $table->foreignId('don_vi_id')->constrained('don_vi')->cascadeOnDelete();
            $table->string('ma_lop', 20)->nullable();
            $table->unsignedInteger('ty_le_hien_tai')->nullable();
            $table->unsignedInteger('ty_le_de_nghi');
            $table->text('ly_do');
            $table->foreignId('quyet_toan_id')->nullable()->constrained('quyet_toan')->nullOnDelete();
            $table->foreignId('nguoi_gui_id')->constrained('users')->restrictOnDelete();
            $table->string('trang_thai', 20)->default('cho_xu_ly')->index();
            $table->foreignId('nguoi_xu_ly_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('xu_ly_luc')->nullable();
            $table->text('ghi_chu_xu_ly')->nullable();
            $table->timestamps();
        });

        // Mọi lần % thay đổi (học phí theo lớp, thi theo đơn vị).
        Schema::create('lich_su_ty_le', function (Blueprint $table) {
            $table->id();
            $table->string('loai', 10);                            // lop | thi
            $table->foreignId('don_vi_id')->constrained('don_vi')->cascadeOnDelete();
            $table->string('ma_lop', 20)->nullable();
            $table->unsignedInteger('ty_le_cu')->nullable();
            $table->unsignedInteger('ty_le_moi');
            $table->string('nguon', 20);
            $table->foreignId('yeu_cau_id')->nullable()->constrained('yeu_cau_danh_muc')->nullOnDelete();
            $table->text('ly_do')->nullable();
            $table->foreignId('nguoi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['don_vi_id', 'ma_lop']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_ty_le');
        Schema::dropIfExists('yeu_cau_danh_muc');
    }
};
