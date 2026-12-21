<?php

namespace App\Enums;

enum LoaiYeuCau: string
{
    case SuaTyLeLop = 'sua_ty_le_lop';
    case SuaTyLeThi = 'sua_ty_le_thi';
    case ThemLop = 'them_lop';

    public function nhan(): string
    {
        return match ($this) {
            self::SuaTyLeLop => 'Sửa % học phí của lớp',
            self::SuaTyLeThi => 'Sửa % thi của đơn vị',
            self::ThemLop => 'Thêm lớp vào đơn vị',
        };
    }
}
