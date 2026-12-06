<?php

namespace App\Enums;

/**
 * Trạng thái của một bộ bảng thanh toán tiền tuyển sinh.
 *
 *   Nhập thông tin ban đầu  ->  Hoàn tất và gửi  ->  Đã hoàn thành thanh toán
 *
 * Quy tắc đã thống nhất:
 *  - Nhập thông tin ban đầu: sửa mọi thứ, nhập lại danh sách SV, tạo/xóa bảng bổ sung, xóa cả bộ.
 *  - Hoàn tất và gửi: vẫn sửa được nội dung các bảng (phải luôn đầy đủ thông tin),
 *    KHÔNG nhập lại danh sách SV, KHÔNG tạo/xóa bảng bổ sung, KHÔNG xóa.
 *  - Đã hoàn thành thanh toán: khóa toàn bộ, chỉ xem và xuất file.
 */
enum TrangThaiThanhToan: string
{
    case NhapThongTin = 'nhap_thong_tin';
    case HoanTatGui = 'hoan_tat_gui';
    case DaThanhToan = 'da_thanh_toan';

    public function nhan(): string
    {
        return match ($this) {
            self::NhapThongTin => 'Nhập thông tin ban đầu',
            self::HoanTatGui => 'Hoàn tất và gửi',
            self::DaThanhToan => 'Đã hoàn thành thanh toán',
        };
    }

    /** Lớp CSS nhãn màu của Bootstrap 3 / AdminLTE. */
    public function mauNhan(): string
    {
        return match ($this) {
            self::NhapThongTin => 'label-warning',
            self::HoanTatGui => 'label-primary',
            self::DaThanhToan => 'label-success',
        };
    }

    public function choPhepSua(): bool
    {
        return $this !== self::DaThanhToan;
    }

    public function choPhepNhapLaiDanhSach(): bool
    {
        return $this === self::NhapThongTin;
    }

    public function choPhepTaoXoaBangBoSung(): bool
    {
        return $this === self::NhapThongTin;
    }

    public function choPhepXoa(): bool
    {
        return $this === self::NhapThongTin;
    }

    /** Khi ở trạng thái này, mỗi lần lưu đều phải đủ thông tin (không được lưu dở dang). */
    public function batBuocDayDu(): bool
    {
        return $this === self::HoanTatGui;
    }
}
