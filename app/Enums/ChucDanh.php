<?php

namespace App\Enums;

/** Chức danh của tài khoản ĐVLK (để trống với kế toán, admin). Dùng để chọn người nhận email. */
enum ChucDanh: string
{
    case LanhDao = 'lanh_dao';
    case KeToan = 'ke_toan';
    case QuanLyDaoTao = 'quan_ly_dao_tao';

    public function nhan(): string
    {
        return match ($this) {
            self::LanhDao => 'Lãnh đạo tại ĐVLK',
            self::KeToan => 'Kế toán tại ĐVLK',
            self::QuanLyDaoTao => 'Quản lý đào tạo ĐVLK',
        };
    }

    /** Người nhận email khi kế toán gửi phiếu (giống sentMailPQT.php cũ). */
    public function nhanEmailPhieu(): bool
    {
        return $this === self::LanhDao || $this === self::KeToan;
    }
}
