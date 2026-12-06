<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một sinh viên trong danh sách tuyển sinh đã import. */
class SinhVienTuyenSinh extends Model
{
    protected $table = 'tuyen_sinh_sinh_vien';

    protected $fillable = [
        'thanh_toan_id', 'stt', 'ho_dem', 'ten', 'ket_qua', 'khoa_hoc', 'nganh_hoc', 'mssv',
        'hoc_ky_dau_tien', 'hoc_phi', 'tinh_trang',
    ];

    protected function casts(): array
    {
        return ['stt' => 'integer', 'hoc_phi' => 'integer'];
    }

    public function thanhToan(): BelongsTo
    {
        return $this->belongsTo(ThanhToanTuyenSinh::class, 'thanh_toan_id');
    }
}
