<?php

namespace App\Enums;

/** Vai trò của tài khoản. Vai trò quyết định gần như mọi quyền; luật nằm trong app/Policies và app/Support/Quyen. */
enum VaiTro: string
{
    case Admin = 'admin';
    case KeToan = 'ke_toan';
    case Dvlk = 'dvlk';

    public function nhan(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị',
            self::KeToan => 'Kế toán trường',
            self::Dvlk => 'Đơn vị liên kết',
        };
    }

    /** Kế toán và admin xem được dữ liệu của mọi đơn vị. */
    public function xemTatCaDonVi(): bool
    {
        return $this !== self::Dvlk;
    }
}
