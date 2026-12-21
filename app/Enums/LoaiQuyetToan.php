<?php

namespace App\Enums;

enum LoaiQuyetToan: string
{
    case HocPhi = 'hoc_phi';
    case Thi = 'thi';

    public function nhan(): string
    {
        return match ($this) {
            self::HocPhi => 'Quyết toán học phí',
            self::Thi => 'Quyết toán thi',
        };
    }

    public function tienTo(): string
    {
        return match ($this) {
            self::HocPhi => 'QTHP',
            self::Thi => 'QTTHI',
        };
    }

    public function duongDan(): string
    {
        return match ($this) {
            self::HocPhi => 'hoc-phi',
            self::Thi => 'thi',
        };
    }

    public static function tuDuongDan(string $duongDan): self
    {
        return match ($duongDan) {
            'hoc-phi' => self::HocPhi,
            'thi' => self::Thi,
        };
    }
}
