<?php

namespace App\Enums;

/** lich_su_ty_le.nguon */
enum NguonTyLe: string
{
    case YeuCau = 'yeu_cau';
    case AdminTuSua = 'admin_tu_sua';
    case SaoChep = 'sao_chep';
    case DuLieuCu = 'du_lieu_cu';

    public function nhan(): string
    {
        return match ($this) {
            self::YeuCau => 'Theo yêu cầu',
            self::AdminTuSua => 'Admin tự sửa',
            self::SaoChep => 'Sao chép',
            self::DuLieuCu => 'Dữ liệu cũ',
        };
    }
}
