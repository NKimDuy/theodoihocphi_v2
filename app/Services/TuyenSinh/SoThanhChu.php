<?php

namespace App\Services\TuyenSinh;

use InvalidArgumentException;

/**
 * Đọc số tiền (đồng) thành chữ tiếng Việt theo cách ghi trên chứng từ kế toán.
 *
 * Quy tắc đang áp dụng (đối chiếu với các bảng thanh toán mẫu của TT.ĐTTT):
 *  - Tách số thành từng nhóm 3 chữ số: đơn vị, nghìn, triệu; cứ 3 nhóm lại lặp với "tỷ".
 *  - Nhóm đứng sau một nhóm khác mà có hàng trăm = 0 thì vẫn đọc "không trăm"
 *    (8.001.000 -> "Tám triệu không trăm lẻ một nghìn").
 *  - Hàng chục = 0 mà hàng đơn vị khác 0 thì đọc "lẻ" (904 -> "chín trăm lẻ bốn").
 *  - Hàng chục = 1 đọc "mười"; từ 2 trở lên đọc "... mươi".
 *  - Hàng đơn vị: 1 sau "mươi" đọc "mốt"; 5 sau "mười/mươi" đọc "lăm"; 4 sau "mươi" đọc "tư".
 *  - Nhóm bằng 000 thì bỏ qua (1.000.005.000 -> "Một tỷ không trăm lẻ năm nghìn").
 *  - Viết hoa chữ cái đầu, dùng "nghìn" (không dùng "ngàn").
 */
class SoThanhChu
{
    /** Hậu tố thống nhất cho các bảng thanh toán (đã chốt: ghi "đồng chẵn"). */
    public const HAU_TO_DONG_CHAN = ' đồng chẵn./.';

    private const CHU_SO = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];

    /** Tên của nhóm 3 chữ số theo vị trí trong một "khối tỷ": đơn vị, nghìn, triệu. */
    private const TEN_NHOM = ['', 'nghìn', 'triệu'];

    /**
     * Trả về chuỗi số tiền bằng chữ, ví dụ 17904000 -> "Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./."
     */
    public static function tienDongChan(int $soTien): string
    {
        return self::doc($soTien).self::HAU_TO_DONG_CHAN;
    }

    /**
     * Đọc một số nguyên không âm thành chữ (không kèm đơn vị tiền), viết hoa chữ cái đầu.
     */
    public static function doc(int $so): string
    {
        if ($so < 0) {
            throw new InvalidArgumentException('Không đọc số âm thành chữ: '.$so);
        }

        if ($so === 0) {
            return 'Không';
        }

        // Tách thành các nhóm 3 chữ số, nhóm thấp nhất đứng đầu mảng.
        $nhom = [];
        while ($so > 0) {
            $nhom[] = $so % 1000;
            $so = intdiv($so, 1000);
        }

        $cacPhan = [];
        $soNhom = count($nhom);

        for ($i = $soNhom - 1; $i >= 0; $i--) {
            $giaTri = $nhom[$i];
            $laNhomDauTien = ($i === $soNhom - 1);

            // Nhóm 000: không đọc, nhưng nếu là nhóm "tỷ" (i = 3, 6, ...) thì vẫn phải
            // giữ chữ "tỷ" khi các nhóm cao hơn có giá trị (vd 1.000.000.000.000 = "một nghìn tỷ").
            if ($giaTri === 0) {
                if ($i > 0 && $i % 3 === 0 && self::coGiaTriPhiaTren($nhom, $i)) {
                    $cacPhan[] = self::tenTy($i);
                }

                continue;
            }

            $cacPhan[] = self::docBaChuSo($giaTri, ! $laNhomDauTien);

            $tenNhom = self::TEN_NHOM[$i % 3];
            if ($tenNhom !== '') {
                $cacPhan[] = $tenNhom;
            }
            if ($i > 0 && $i % 3 === 0) {
                $cacPhan[] = self::tenTy($i);
            }
        }

        // Ghép các phần lại, bỏ khoảng trắng thừa, viết hoa chữ cái đầu tiên.
        $chuoi = trim(preg_replace('/\s+/u', ' ', implode(' ', $cacPhan)));

        return mb_strtoupper(mb_substr($chuoi, 0, 1)).mb_substr($chuoi, 1);
    }

    /**
     * Đọc một nhóm 3 chữ số (1..999).
     *
     * @param  bool  $docDayDu  true khi nhóm đứng sau một nhóm khác: khi đó hàng trăm = 0 vẫn đọc "không trăm".
     */
    private static function docBaChuSo(int $so, bool $docDayDu): string
    {
        $tram = intdiv($so, 100);
        $chuc = intdiv($so % 100, 10);
        $donVi = $so % 10;

        $phan = [];

        if ($tram > 0 || $docDayDu) {
            $phan[] = self::CHU_SO[$tram].' trăm';
        }

        if ($chuc === 0) {
            if ($donVi > 0 && ($tram > 0 || $docDayDu)) {
                $phan[] = 'lẻ';
            }
        } elseif ($chuc === 1) {
            $phan[] = 'mười';
        } else {
            $phan[] = self::CHU_SO[$chuc].' mươi';
        }

        if ($donVi > 0) {
            $phan[] = match (true) {
                $donVi === 1 && $chuc >= 2 => 'mốt',
                $donVi === 5 && $chuc >= 1 => 'lăm',
                $donVi === 4 && $chuc >= 2 => 'tư',
                default => self::CHU_SO[$donVi],
            };
        }

        return implode(' ', $phan);
    }

    /** "tỷ" cho nhóm thứ 3, "tỷ tỷ" cho nhóm thứ 6... (thực tế số tiền không tới mức này). */
    private static function tenTy(int $viTriNhom): string
    {
        return implode(' ', array_fill(0, intdiv($viTriNhom, 3), 'tỷ'));
    }

    /** Kiểm tra có nhóm nào cao hơn vị trí $i mang giá trị khác 0 hay không. */
    private static function coGiaTriPhiaTren(array $nhom, int $i): bool
    {
        for ($j = $i + 1; $j < count($nhom); $j++) {
            if ($nhom[$j] !== 0) {
                return true;
            }
        }

        return false;
    }
}
