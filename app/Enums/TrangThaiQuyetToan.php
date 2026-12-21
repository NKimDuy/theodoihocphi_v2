<?php

namespace App\Enums;

/**
 * Trạng thái phiếu quyết toán. Giá trị chuỗi là thứ lưu trong cột quyet_toan.trang_thai.
 * Các bước chuyển hợp lệ nằm ở HanhDongQuyetToan::tuTrangThai() / denTrangThai().
 */
enum TrangThaiQuyetToan: string
{
    case Nhap = 'nhap';
    case ChoDvlk = 'cho_dvlk';
    case DvlkDaXacNhan = 'dvlk_da_xac_nhan';
    case HoanTat = 'hoan_tat';

    public function nhan(): string
    {
        return match ($this) {
            self::Nhap => 'Nháp',
            self::ChoDvlk => 'Chờ ĐVLK xác nhận',
            self::DvlkDaXacNhan => 'ĐVLK đã xác nhận',
            self::HoanTat => 'Hoàn tất',
        };
    }

    /** Màu badge Bootstrap. */
    public function mau(): string
    {
        return match ($this) {
            self::Nhap => 'secondary',
            self::ChoDvlk => 'warning',
            self::DvlkDaXacNhan => 'info',
            self::HoanTat => 'success',
        };
    }

    public function bieuTuong(): string
    {
        return match ($this) {
            self::Nhap => 'bi-pencil-square',
            self::ChoDvlk => 'bi-hourglass-split',
            self::DvlkDaXacNhan => 'bi-check2-circle',
            self::HoanTat => 'bi-patch-check-fill',
        };
    }

    /** ĐVLK chỉ thấy phiếu từ khi đã gửi. */
    public function dvlkDuocXem(): bool
    {
        return $this !== self::Nhap;
    }

    /** @return list<self> */
    public static function trangThaiDvlkThay(): array
    {
        return [self::ChoDvlk, self::DvlkDaXacNhan, self::HoanTat];
    }
}
