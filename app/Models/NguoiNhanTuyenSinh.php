<?php

namespace App\Models;

use App\Enums\LoaiNguoiNhan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một dòng người nhận tiền ở bảng 2 (phần I / phần II) hoặc bảng 3. */
class NguoiNhanTuyenSinh extends Model
{
    protected $table = 'tuyen_sinh_nguoi_nhan';

    protected $fillable = [
        'thanh_toan_id', 'loai', 'thu_tu', 'ho_ten', 'cccd', 'mst', 'chuc_vu', 'noi_dung_cong_viec',
        'so_tien', 'dinh_muc', 'so_luong_sv', 'thue_tncn', 'ngan_hang', 'so_tai_khoan',
    ];

    protected function casts(): array
    {
        return [
            'loai' => LoaiNguoiNhan::class,
            'thu_tu' => 'integer',
            'so_tien' => 'integer',
            'dinh_muc' => 'integer',
            'so_luong_sv' => 'integer',
            'thue_tncn' => 'integer',
        ];
    }

    public function thanhToan(): BelongsTo
    {
        return $this->belongsTo(ThanhToanTuyenSinh::class, 'thanh_toan_id');
    }
}
