<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Năm học, học kỳ, đợt quyết toán. Thay cho bảng `choice` của hệ thống cũ:
 * không cần ai thêm dòng mỗi năm, danh sách tự sinh theo ngày hiện tại.
 *
 *  - Năm học lưu dạng "2025-2026"; năm đầu là 2025.
 *  - NHHK (mã học kỳ của API) = năm đầu + số học kỳ: 20252 = Học kỳ 2 năm học 2025-2026.
 *  - Đợt quyết toán học phí của năm học Y-(Y+1):
 *      Đợt 1: 01/12/Y   – 31/03/(Y+1)
 *      Đợt 2: 01/04/(Y+1) – 31/07/(Y+1)
 *      Đợt 3: 01/08/(Y+1) – 30/11/(Y+1)
 */
class KyHoc
{
    public const NAM_BAT_DAU = 2015;

    /** "2025-2026" -> 2025 (kiểm tra đúng dạng). */
    public static function namDau(string $namHoc): int
    {
        if (! preg_match('/^(\d{4})-(\d{4})$/', $namHoc, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            throw new InvalidArgumentException("Năm học không hợp lệ: {$namHoc}");
        }

        return (int) $m[1];
    }

    public static function namHoc(int $namDau): string
    {
        return $namDau.'-'.($namDau + 1);
    }

    /** "2025-2026" -> "2526" (dùng trong số phiếu). */
    public static function namHocNgan(string $namHoc): string
    {
        $dau = self::namDau($namHoc);

        return substr((string) $dau, 2).substr((string) ($dau + 1), 2);
    }

    /**
     * Danh sách năm học, mới nhất trước.
     *
     * @return list<string>
     */
    public static function danhSachNamHoc(?CarbonImmutable $homNay = null): array
    {
        $homNay ??= CarbonImmutable::now();
        $ds = [];
        for ($nam = $homNay->year; $nam >= self::NAM_BAT_DAU; $nam--) {
            $ds[] = self::namHoc($nam);
        }

        return $ds;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [từ ngày, đến ngày] */
    public static function khoangNgayDot(string $namHoc, int $dot): array
    {
        $y = self::namDau($namHoc);

        return match ($dot) {
            1 => [CarbonImmutable::create($y, 12, 1), CarbonImmutable::create($y + 1, 3, 31)],
            2 => [CarbonImmutable::create($y + 1, 4, 1), CarbonImmutable::create($y + 1, 7, 31)],
            3 => [CarbonImmutable::create($y + 1, 8, 1), CarbonImmutable::create($y + 1, 11, 30)],
            default => throw new InvalidArgumentException("Đợt không hợp lệ: {$dot}"),
        };
    }

    public static function nhanDot(string $namHoc, int $dot): string
    {
        [$tu, $den] = self::khoangNgayDot($namHoc, $dot);

        return "Đợt {$dot} ({$tu->format('d/m/Y')} – {$den->format('d/m/Y')})";
    }

    /** Đợt chứa ngày đã cho. @return array{0: string, 1: int} [năm học, đợt] */
    public static function dotChuaNgay(?CarbonImmutable $ngay = null): array
    {
        $ngay ??= CarbonImmutable::now();
        $thang = $ngay->month;

        if ($thang === 12) {
            return [self::namHoc($ngay->year), 1];
        }

        $namHoc = self::namHoc($ngay->year - 1);

        return match (true) {
            $thang <= 3 => [$namHoc, 1],
            $thang <= 7 => [$namHoc, 2],
            default => [$namHoc, 3],
        };
    }

    public static function nhhk(string $namHoc, int $hocKy): string
    {
        if ($hocKy < 1 || $hocKy > 3) {
            throw new InvalidArgumentException("Học kỳ không hợp lệ: {$hocKy}");
        }

        return self::namDau($namHoc).$hocKy;
    }

    /** @return array{0: string, 1: int} [năm học, học kỳ] */
    public static function tachNhhk(string $nhhk): array
    {
        if (! preg_match('/^(\d{4})([123])$/', $nhhk, $m)) {
            throw new InvalidArgumentException("Mã học kỳ không hợp lệ: {$nhhk}");
        }

        return [self::namHoc((int) $m[1]), (int) $m[2]];
    }

    /** 20252 -> "Học kỳ 2 năm học 2025-2026" */
    public static function nhanNhhk(string $nhhk): string
    {
        [$namHoc, $hk] = self::tachNhhk($nhhk);

        return "Học kỳ {$hk} năm học {$namHoc}";
    }

    /** Học kỳ đang diễn ra (ước lượng): tháng 9–12 HK1, 1–4 HK2, 5–8 HK3. */
    public static function nhhkHienTai(?CarbonImmutable $ngay = null): string
    {
        $ngay ??= CarbonImmutable::now();
        $thang = $ngay->month;

        return match (true) {
            $thang >= 9 => $ngay->year.'1',
            $thang <= 4 => ($ngay->year - 1).'2',
            default => ($ngay->year - 1).'3',
        };
    }

    /**
     * Danh sách học kỳ để chọn, mới nhất trước.
     *
     * @return array<string, string> nhhk => nhãn
     */
    public static function danhSachHocKy(?CarbonImmutable $homNay = null): array
    {
        $ds = [];
        foreach (self::danhSachNamHoc($homNay) as $namHoc) {
            for ($hk = 3; $hk >= 1; $hk--) {
                $ds[self::nhhk($namHoc, $hk)] = "HK{$hk} {$namHoc}";
            }
        }

        $hienTai = self::nhhkHienTai($homNay);

        return array_filter($ds, fn ($nhan, $ma) => $ma <= $hienTai, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Chia khoảng ngày thành từng tháng (để gọi API từng phần).
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public static function chiaThang(CarbonImmutable $tu, CarbonImmutable $den): array
    {
        if ($den->lt($tu)) {
            throw new InvalidArgumentException('Đến ngày phải sau từ ngày.');
        }

        $ds = [];
        $dau = $tu->startOfDay();
        while ($dau->lte($den)) {
            $cuoi = $dau->endOfMonth()->startOfDay();
            if ($cuoi->gt($den)) {
                $cuoi = $den->startOfDay();
            }
            $ds[] = [$dau, $cuoi];
            $dau = $cuoi->addDay();
        }

        return $ds;
    }
}
