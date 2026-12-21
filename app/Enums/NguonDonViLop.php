<?php

namespace App\Enums;

/** don_vi_lop.nguon: lớp vào danh sách của đơn vị bằng cách nào. Ghi một lần, không đổi. */
enum NguonDonViLop: string
{
    case DuLieuCu = 'du_lieu_cu';
    case AdminThem = 'admin_them';
    case SaoChep = 'sao_chep';
    case YeuCau = 'yeu_cau';

    public function nhan(): string
    {
        return match ($this) {
            self::DuLieuCu => 'Dữ liệu cũ',
            self::AdminThem => 'Admin thêm',
            self::SaoChep => 'Sao chép',
            self::YeuCau => 'Theo yêu cầu',
        };
    }
}
