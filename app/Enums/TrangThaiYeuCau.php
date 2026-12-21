<?php

namespace App\Enums;

enum TrangThaiYeuCau: string
{
    case ChoXuLy = 'cho_xu_ly';
    case DaDuyet = 'da_duyet';
    case TuChoi = 'tu_choi';

    public function nhan(): string
    {
        return match ($this) {
            self::ChoXuLy => 'Chờ xử lý',
            self::DaDuyet => 'Đã duyệt',
            self::TuChoi => 'Từ chối',
        };
    }

    public function mau(): string
    {
        return match ($this) {
            self::ChoXuLy => 'warning',
            self::DaDuyet => 'success',
            self::TuChoi => 'danger',
        };
    }
}
