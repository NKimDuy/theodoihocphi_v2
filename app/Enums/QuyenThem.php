<?php

namespace App\Enums;

/** Quyền cấp riêng cho từng người (ngoài vai trò). Admin luôn có mọi quyền. */
enum QuyenThem: string
{
    case XemDoanhThu = 'xem_doanh_thu';
    case XemThongKe = 'xem_thong_ke';

    public function nhan(): string
    {
        return match ($this) {
            self::XemDoanhThu => 'Xem doanh thu (tab tiền ở trang tra cứu)',
            self::XemThongKe => 'Xem thống kê quyết toán',
        };
    }
}
