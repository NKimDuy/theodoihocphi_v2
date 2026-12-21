<?php

namespace App\Enums;

/** Hệ đào tạo, theo mã API. TX, VL dùng cho quyết toán học phí; TT cho quyết toán thi. */
enum He: string
{
    case TuXa = 'TX';
    case VuaLamVuaHoc = 'VL';
    case TrucTuyen = 'TT';

    public function nhan(): string
    {
        return match ($this) {
            self::TuXa => 'Đào tạo từ xa',
            self::VuaLamVuaHoc => 'Vừa làm vừa học',
            self::TrucTuyen => 'Đào tạo trực tuyến',
        };
    }

    /** Dòng "HÌNH THỨC ..." trên mẫu PDF cũ. */
    public function nhanHinhThuc(): string
    {
        return match ($this) {
            self::TuXa => 'Đào tạo từ xa (truyền thống)',
            self::VuaLamVuaHoc => 'Vừa làm vừa học',
            self::TrucTuyen => 'Đào tạo từ xa (trực tuyến)',
        };
    }

    /** @return list<self> */
    public static function heHocPhi(): array
    {
        return [self::TuXa, self::VuaLamVuaHoc];
    }

    /** Đổi giá trị cột tier cũ ('tx', 'TX', 'vl', 'tt', '') sang enum; trống trả về null. */
    public static function tuGiaTriCu(?string $giaTri): ?self
    {
        $giaTri = strtoupper(trim((string) $giaTri));

        return $giaTri === '' ? null : self::tryFrom($giaTri);
    }
}
