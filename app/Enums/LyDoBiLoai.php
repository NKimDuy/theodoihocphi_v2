<?php

namespace App\Enums;

enum LyDoBiLoai: string
{
    case ChungTuTx = 'chung_tu_tx';
    case LopDonViKhac = 'lop_don_vi_khac';
    case LopChuaCo = 'lop_chua_co';
    case DonViKhac = 'don_vi_khac';
    case DaQuyetToan = 'da_quyet_toan';
    case DaQuyetToanHeThongCu = 'da_quyet_toan_he_thong_cu';
    case KhacHe = 'khac_he';

    public function nhan(): string
    {
        return match ($this) {
            self::ChungTuTx => 'Số chứng từ bắt đầu bằng TX',
            self::LopDonViKhac => 'Lớp thuộc đơn vị khác',
            self::LopChuaCo => 'Lớp chưa có trong danh sách',
            self::DonViKhac => 'Thi tại đơn vị khác',
            self::DaQuyetToan => 'Đã quyết toán ở phiếu khác',
            self::DaQuyetToanHeThongCu => 'Đã quyết toán ở hệ thống cũ',
            self::KhacHe => 'Lớp thuộc hệ khác',
        };
    }

    public function mau(): string
    {
        return match ($this) {
            self::DaQuyetToan, self::DaQuyetToanHeThongCu => 'secondary',
            self::LopChuaCo => 'warning',
            default => 'light',
        };
    }
}
