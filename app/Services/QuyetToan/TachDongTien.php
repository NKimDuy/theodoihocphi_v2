<?php

namespace App\Services\QuyetToan;

use App\Enums\LoaiQuyetToan;
use Carbon\CarbonImmutable;

/**
 * Tách dữ liệu API (mỗi hóa đơn có danh sách môn DSMH) thành từng DÒNG: một môn của một hóa đơn.
 * Mỗi dòng có đủ các cột của bảng quyet_toan_chi_tiet.
 */
class TachDongTien
{
    /**
     * @param  array<string, array>  $hoaDon  dữ liệu API, khóa dạng "hd-<IDInvoice>"
     * @return list<array<string, mixed>>
     */
    public static function tach(array $hoaDon, LoaiQuyetToan $loai): array
    {
        $dong = [];
        foreach ($hoaDon as $hd) {
            if (! is_array($hd) || empty($hd['IDInvoice']) || ! is_array($hd['DSMH'] ?? null)) {
                continue;
            }
            $phieuThu = is_array($hd['TTPThu'] ?? null) ? $hd['TTPThu'] : [];
            $ngayDong = ! empty($phieuThu['NgayTChi']) ? CarbonImmutable::parse(substr($phieuThu['NgayTChi'], 0, 19)) : null;

            foreach ($hd['DSMH'] as $m) {
                if (! is_array($m) || empty($m['MaMH'])) {
                    continue;
                }
                $dong[] = [
                    'loai' => $loai->value,
                    'id_invoice' => (string) $hd['IDInvoice'],
                    'id_pthu' => isset($hd['IDPThu']) ? (string) $hd['IDPThu'] : null,
                    'so_invoice' => self::chuoi($hd['SoInvoice'] ?? null),
                    'so_ctu' => self::chuoi($phieuThu['SoCTu'] ?? null),
                    'is_huy_invoice' => isset($hd['IsHuyInvoice']) ? (string) $hd['IsHuyInvoice'] : null,
                    'nhhk' => isset($hd['NHHK']) ? (string) $hd['NHHK'] : null,
                    'ngay_dong' => $ngayDong?->format('Y-m-d H:i:s'),
                    'ghi_chu_phieu_thu' => self::chuoi($phieuThu['GHICHUPT'] ?? null),
                    'ma_sv' => self::chuoi($hd['MaSV'] ?? null),
                    'ho_lot' => self::chuoi($hd['HoLotSV'] ?? null),
                    'ten' => self::chuoi($hd['TenSV'] ?? null),
                    'ma_lop_sv' => self::chuoi($m['MaLopSV'] ?? $hd['MaLop'] ?? null),
                    'ten_lop_sv' => self::chuoi($hd['TenLop'] ?? null),
                    'ma_mh' => self::chuoi($m['MaMH']),
                    'ten_mh' => self::chuoi($m['TenMH'] ?? null),
                    'so_tin_chi' => isset($m['SoTinChi']) ? (float) $m['SoTinChi'] : null,
                    'nhom_to' => self::chuoi($m['NhomTo'] ?? null),
                    'loai_dk' => self::chuoi($m['LoaiDK'] ?? null) ?: null,
                    'ma_lop' => $loai === LoaiQuyetToan::HocPhi ? self::chuoi($m['MaLop'] ?? null) : null,
                    'nhom_thi' => self::chuoi($m['NhomThi'] ?? null) ?: null,
                    'to_thi' => self::chuoi($m['ToThi'] ?? null) ?: null,
                    'ma_dp_thi' => $loai === LoaiQuyetToan::Thi ? self::chuoi($m['MaDP'] ?? null) : null,
                    'phai_thu' => (int) round((float) ($m['PhaiThuMH'] ?? 0)),
                ];
            }
        }

        return $dong;
    }

    /** Khóa chống trùng của một dòng (giống UNIQUE của bảng chi tiết). */
    public static function khoa(array $dong): string
    {
        return $dong['loai'].'|'.$dong['id_invoice'].'|'.$dong['ma_mh'].'|'.$dong['nhom_to'];
    }

    private static function chuoi(mixed $v): string
    {
        return trim((string) $v);
    }
}
