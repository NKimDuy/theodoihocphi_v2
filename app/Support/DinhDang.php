<?php

namespace App\Support;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Các hàm định dạng dùng chung cho giao diện, PDF và Excel.
 *
 * Tỷ lệ phần trăm được lưu và tính toán ở dạng SỐ NGUYÊN "phần vạn" (basis point):
 * 20%  -> 2000, 5% -> 500, 2,5% -> 250. Làm vậy để không dùng số thực (float) khi tính tiền,
 * tránh sai số kiểu 0.1 + 0.2 = 0.30000000000000004.
 */
class DinhDang
{
    /** 23604000 -> "23.604.000" (dấu chấm phân cách hàng nghìn theo cách viết của Việt Nam). */
    public static function tien(?int $soTien): string
    {
        if ($soTien === null) {
            return '';
        }

        return number_format($soTien, 0, ',', '.');
    }

    /** 2000 -> "20%", 250 -> "2,5%", 1234 -> "12,34%". */
    /** 1700 → "17%"; $coDau = false → "17" (để điền sẵn vào ô nhập). */
    public static function tyLe(?int $phanVan, bool $coDau = true): string
    {
        if ($phanVan === null) {
            return '';
        }

        $chuoi = number_format($phanVan / 100, 2, ',', '');
        $chuoi = rtrim(rtrim($chuoi, '0'), ',');

        return $coDau ? $chuoi.'%' : $chuoi;
    }

    /**
     * Chuyển chuỗi người dùng nhập ("20", "20%", "2,5", "2.5") thành số phần vạn (2000, 250).
     * Chỉ chấp nhận tối đa 2 chữ số thập phân và giá trị trong khoảng 0..100%.
     */
    /** Như docTyLe nhưng nhập sai thì trả null (để báo lỗi ở ô nhập thay vì văng lỗi). */
    public static function thuDocTyLe(string|int|float|null $giaTri): ?int
    {
        try {
            return self::docTyLe($giaTri);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public static function docTyLe(string|int|float|null $giaTri): ?int
    {
        if ($giaTri === null) {
            return null;
        }

        $chuoi = trim(str_replace(['%', ' '], '', (string) $giaTri));
        if ($chuoi === '') {
            return null;
        }

        $chuoi = str_replace(',', '.', $chuoi);
        if (! preg_match('/^(\d{1,3})(?:\.(\d{1,2}))?$/', $chuoi, $m)) {
            throw new InvalidArgumentException('Tỷ lệ không hợp lệ: '.$giaTri);
        }

        $phanNguyen = (int) $m[1];
        $phanLe = isset($m[2]) ? (int) str_pad($m[2], 2, '0') : 0;
        $phanVan = $phanNguyen * 100 + $phanLe;

        if ($phanVan > 10000) {
            throw new InvalidArgumentException('Tỷ lệ không được lớn hơn 100%: '.$giaTri);
        }

        return $phanVan;
    }

    /**
     * Chuyển số tiền người dùng nhập ("6.600.000", "6,600,000", "6600000", 6600000) thành số nguyên.
     * Trả về null nếu ô để trống; ném lỗi nếu không phải số nguyên không âm.
     */
    public static function docTien(string|int|float|null $giaTri): ?int
    {
        if ($giaTri === null) {
            return null;
        }

        if (is_int($giaTri)) {
            if ($giaTri < 0) {
                throw new InvalidArgumentException('Số tiền không được âm.');
            }

            return $giaTri;
        }

        if (is_float($giaTri)) {
            if ($giaTri < 0 || floor($giaTri) !== $giaTri) {
                throw new InvalidArgumentException('Số tiền phải là số nguyên không âm.');
            }

            return (int) $giaTri;
        }

        $chuoi = trim($giaTri);
        if ($chuoi === '') {
            return null;
        }

        // Chỉ có chữ số: 6600000
        if (preg_match('/^\d+$/', $chuoi)) {
            return (int) $chuoi;
        }

        // Có phân cách hàng nghìn bằng dấu chấm hoặc dấu phẩy, đúng từng nhóm 3 chữ số: 6.600.000 / 6,600,000
        if (preg_match('/^\d{1,3}([.,])\d{3}(\1\d{3})*$/', $chuoi)) {
            return (int) preg_replace('/[.,]/', '', $chuoi);
        }

        throw new InvalidArgumentException('Số tiền không hợp lệ: '.$giaTri);
    }

    /**
     * Dòng ngày tháng cuối bảng: "Thành phố Hồ Chí Minh, ngày 07 tháng 9 năm 2026".
     *
     * Theo Nghị định 30/2020/NĐ-CP về công tác văn thư: ngày nhỏ hơn 10 và tháng 1, 2
     * phải ghi thêm số 0 ở trước (ngày 07, tháng 01, tháng 02; nhưng tháng 9 ghi "9").
     */
    public static function dongNgayThang(DateTimeInterface $ngay, string $diaDanh = 'Thành phố Hồ Chí Minh'): string
    {
        $soNgay = (int) $ngay->format('j');
        $soThang = (int) $ngay->format('n');

        $ngayChu = $soNgay < 10 ? '0'.$soNgay : (string) $soNgay;
        $thangChu = $soThang <= 2 ? '0'.$soThang : (string) $soThang;

        return sprintf('%s, ngày %s tháng %s năm %s', $diaDanh, $ngayChu, $thangChu, $ngay->format('Y'));
    }

    /** Ngày dạng dd/mm/yyyy, dùng cho dòng "Căn cứ Hợp đồng số ... ngày 29/12/2023". */
    public static function ngay(?DateTimeInterface $ngay): string
    {
        return $ngay ? $ngay->format('d/m/Y') : '';
    }
}
