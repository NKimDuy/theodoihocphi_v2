<?php

namespace App\Services\OuApi;

use Carbon\CarbonImmutable;

/**
 * Dữ liệu GIẢ LẬP cho 11 API (bật bằng OU_API_GIA_LAP=true). Không có dữ liệu sinh viên thật:
 * họ tên, MSSV, số tiền đều được sinh ngẫu nhiên nhưng CỐ ĐỊNH (cùng hạt giống nên lần nào chạy cũng ra giống nhau).
 *
 * Hình dạng dữ liệu trả về theo đúng các mẫu API thật đã xem (hptheodpdaterangev1, hptheodpdaterangenhomthi, dslopdp, hdmdp).
 * Với các API chưa xem mẫu (basicinfo, dssv_mh_nh, gettkb, hoadonhp) thì theo các trường mà code hệ thống cũ đang đọc.
 *
 * Tình huống có sẵn để thử:
 *  - Lớp tổ chức môn khác lớp SV (TE524411 cho SV lớp TE124411).
 *  - Lớp chưa có trong danh sách (TE624411), lớp 0% (TE123812).
 *  - Phiếu thu có số chứng từ bắt đầu bằng TX.
 *  - Lớp NX… do TS quyết toán (đã sao chép), NXD ngừng quyết toán.
 *  - Thi tại TN, có môn thi tại đơn vị khác (TH).
 */
class GiaLapOuApi
{
    private const HO = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý'];

    private const LOT = ['Thị', 'Văn', 'Minh', 'Thị Thu', 'Hoàng', 'Ngọc', 'Thanh', 'Đức', 'Thị Kim', 'Quốc', 'Thị Mỹ', 'Hữu'];

    private const TEN = ['An', 'Bình', 'Châu', 'Dung', 'Giang', 'Hà', 'Hải', 'Hạnh', 'Hiền', 'Hoa', 'Hùng', 'Huyền', 'Khang', 'Lan', 'Linh', 'Long', 'Mai', 'Nam', 'Ngân', 'Nhi', 'Phúc', 'Quân', 'Tâm', 'Thảo', 'Trang', 'Tú', 'Uyên', 'Vy', 'Yến'];

    /** Đơn vị API biết. */
    private const DON_VI = [
        'TE' => 'Trường Cao Đẳng Buôn Ma Thuột',
        'TS' => 'Trung tâm GDNN-GDTX Hóc Môn - Phân hiệu Xuân Thới Sơn',
        'B2' => 'Trường Cao đẳng Bách Nghệ Thành phố Hồ Chí Minh-Cơ sở 2',
        'NX' => 'Trung Tâm Giáo Dục Thường Xuyên Thanh Niên Xung Phong',
        'NXD' => 'Trung Tâm Giáo Dục Thường Xuyên Thanh Niên Xung Phong - cơ sở Hóc Môn',
        'NXV' => 'Trung Tâm Giáo Dục Thường Xuyên Thanh Niên Xung Phong - cơ sở quận 5 - TPHCM',
        'TN' => 'Trung tâm GDNN- GDTX Khu vực Tân Ninh',
        'TH' => 'Trường Cao Đẳng Bình Thuận',
        'VT' => 'Trung tâm GDNN-GDTX Bà Rịa - Vũng Tàu',
        'VU' => 'Trung tâm GDNN-GDTX Bà Rịa - Vũng Tàu - Phân hiệu Vũng Tàu',
        'IT' => 'Trường Cao đẳng Công nghệ thông tin TP Hồ Chí Minh',
    ];

    /**
     * Lớp: mã => [tên, niên khóa, hệ, ngành, mã ĐP API báo, đơn vị gọi API học phí ra lớp này, số SV].
     */
    private const LOP = [
        'TE124411' => ['ĐTTX-QTKD-VB1-K 2024-TRUNG CẤP TÂY NGUYÊN', '2024-2028', 'TX', 'Quản trị kinh doanh', 'TE', 'TE', 14],
        'TE524411' => ['ĐTTX-QTKD-LỚP TỔ CHỨC MÔN-K2024', '2024-2028', 'TX', 'Quản trị kinh doanh', 'TE', 'TE', 0],
        'TE123341' => ['ĐTTX-LUẬT-VB1-K 2024-TRUNG CẤP TÂY NGUYÊN', '2024-2027', 'TX', 'Luật', 'TE', 'TE', 12],
        'TE223343' => ['ĐTTX-LUẬT-VB2-K2/ 2024-TRUNG CẤP TÂY NGUYÊN', '2024-2026', 'TX', 'Luật', 'TE', 'TE', 9],
        'TE123812' => ['ĐTTX-KẾ TOÁN-VB1-K 2024-TRUNG CẤP TÂY NGUYÊN', '2024-2028', 'TX', 'Kế toán', 'TE', 'TE', 8],
        'TE523812' => ['ĐTTX-KẾ TOÁN-LỚP TỔ CHỨC MÔN-K2024', '2024-2028', 'TX', 'Kế toán', 'TE', 'TE', 0],
        'TE624411' => ['ĐTTX-QTKD-VB1-K 2025-CAO ĐẲNG BUÔN MA THUỘT', '2025-2029', 'TX', 'Quản trị kinh doanh', 'TE', 'TE', 6],
        'TE721411' => ['VLVH-QTKD-K 2024-CAO ĐẲNG BUÔN MA THUỘT', '2024-2028', 'VL', 'Quản trị kinh doanh', 'TE', 'TE', 7],
        'NX123342' => ['ĐTTX-LUẬT VB1 - K 2024 - NHỊ XUÂN/TNXP', '2023-2027', 'TX', 'Luật', 'B2', 'TS', 10],
        'NX223342' => ['ĐTTX-LUẬT VB2 - K 2024 - NHỊ XUÂN/TNXP', '2024-2026', 'TX', 'Luật', 'NXD', 'TS', 8],
        'NX221702' => ['ĐTTX-NGÔN NGỮ ANH-VB2-K 2022- NHỊ XUÂN', '2022-2025', 'TX', 'Ngôn ngữ Anh', 'NXV', 'TS', 5],
        'VT123341' => ['ĐTTX-LUẬT-VB1-K 2024-BÀ RỊA VŨNG TÀU', '2024-2027', 'TX', 'Luật', 'VT', 'VU', 9],
        'IT125411' => ['ĐTTX-QTKD-VB1-K 2025-CĐ CÔNG NGHỆ THÔNG TIN', '2025-2029', 'TX', 'Quản trị kinh doanh', 'IT', 'IT', 6],
        'TPE1248122' => ['ĐTTX-KẾ TOÁN-TT-TP.HCM-K1/2025', '2025-2029', 'TT', 'Kế toán', 'TP', 'TP', 10],
        'TPE1224131' => ['TPHCM - Khóa 2/2023 - QTKD Trực tuyến', '2023-2027', 'TT', 'Quản trị kinh doanh', 'TP', 'TP', 8],
    ];

    /** Môn theo ngành: mã => [tên, tín chỉ]. */
    private const MON = [
        'Quản trị kinh doanh' => ['BADM1305' => ['Hành vi tổ chức', 3], 'BADM2381' => ['Quản trị xuất nhập khẩu', 3], 'BADM2601' => ['Thực tập 1', 3], 'BADM4899' => ['Thực tập 2 - QTKD', 4]],
        'Luật' => ['BADM2308' => ['Quản trị nhân lực', 3], 'GLAW4899' => ['Thực tập tốt nghiệp - Luật', 4], 'BLAW1336' => ['Kỹ năng soạn thảo hợp đồng', 3], 'GLAW3205' => ['Pháp luật thanh tra và khiếu nại tố cáo', 2]],
        'Kế toán' => ['ACCO4899' => ['Thực tập tốt nghiệp', 4], 'ACCO2311' => ['Kế toán thuế 1', 3], 'FINA3319' => ['Tài chính doanh nghiệp 1', 3]],
        'Ngôn ngữ Anh' => ['ENGL2201' => ['Ngữ pháp nâng cao', 3], 'ENGL3301' => ['Biên dịch 1', 3]],
    ];

    /** Môn của lớp này học ở nhóm của lớp tổ chức môn khác: lớp SV => lớp tổ chức. */
    private const LOP_TO_CHUC = ['TE124411' => 'TE524411', 'TE123812' => 'TE523812'];

    /** Học kỳ có dữ liệu: nhhk => [ngày bắt đầu thu, ngày kết thúc thu]. */
    private const HOC_KY = [
        '20251' => ['2025-09-05', '2025-12-28'],
        '20252' => ['2026-01-05', '2026-04-28'],
        '20253' => ['2026-05-04', '2026-08-30'],
        '20261' => ['2026-09-07', '2026-12-18'],
    ];

    private const GIA_TIN_CHI = 420000;

    private ?array $duLieu = null;

    /** Trả về phần "data" của API, đã lọc theo tham số như API thật. */
    public function tra(string $duongDan, array $thamSo): array
    {
        $d = $this->duLieu();

        return match ($duongDan) {
            'hdmdp' => $this->hdmdp($thamSo),
            'dslopdp' => $this->dslopdp($thamSo),
            'qltv/hptheodpdaterangev1' => $this->hocPhiTheoNgay($thamSo),
            'qltv/hptheodp' => $this->hocPhiTheoHocKy($thamSo),
            'qltv/hptheodpdaterangenhomthi' => $this->hocPhiThi($thamSo),
            'tkblopdp' => $this->tkb($thamSo),
            'com/getdssvhkbylop' => $this->svTheoLop($thamSo),
            'dkmh/dssv_mh_nh' => $this->svTheoNhom($thamSo),
            'student/basicinfo' => $this->thongTinSv($thamSo),
            'student/gettkb' => $this->monSv($thamSo),
            'student/hoadonhp' => $this->hoaDonSv($thamSo),
            default => throw new OuApiException("Giả lập chưa hỗ trợ API {$duongDan}."),
        };
    }

    // ------------------------------------------------------------ Sinh dữ liệu (một lần, cố định)

    private function duLieu(): array
    {
        if ($this->duLieu !== null) {
            return $this->duLieu;
        }

        mt_srand(20261221);
        $sinhVien = [];
        $hoaDon = [];
        $soHd = 0;

        foreach (self::LOP as $maLop => [$tenLop, , $he, $nganh, , $maDpApi, $soSv]) {
            for ($i = 1; $i <= $soSv; $i++) {
                $mssv = sprintf('%02d%d%02d%03d%s%d', mt_rand(34, 81), 2, (int) substr($maLop, -2), $i, preg_replace('/\d.*/', '', $maLop), 1);
                $sinhVien[$mssv] = [
                    'MaSV' => $mssv,
                    'HoLotSV' => self::HO[mt_rand(0, count(self::HO) - 1)].' '.self::LOT[mt_rand(0, count(self::LOT) - 1)],
                    'TenSV' => self::TEN[mt_rand(0, count(self::TEN) - 1)],
                    'NgaySinhC' => sprintf('%02d/%02d/%d', mt_rand(1, 28), mt_rand(1, 12), mt_rand(1985, 2004)),
                    'PHAI' => mt_rand(0, 1) ? 'Nữ' : 'Nam',
                    'MaLop' => $maLop,
                    'TenLop' => $tenLop,
                    '_madp' => $maDpApi,
                    '_nganh' => $nganh,
                    '_he' => $he,
                ];
            }
        }

        foreach ($sinhVien as $mssv => $sv) {
            foreach (self::HOC_KY as $nhhk => [$batDau, $ketThuc]) {
                $nhhk = (string) $nhhk;
                if (mt_rand(1, 10) <= 2) {
                    continue; // SV không học kỳ này
                }
                $soHd++;
                $mon = self::MON[$sv['_nganh']];
                $chon = array_slice(array_keys($mon), 0, mt_rand(1, count($mon)));
                $dsmh = [];
                foreach ($chon as $k => $maMh) {
                    [$tenMh, $tc] = $mon[$maMh];
                    $lopToChuc = (isset(self::LOP_TO_CHUC[$sv['MaLop']]) && $k !== count($chon) - 1)
                        ? self::LOP_TO_CHUC[$sv['MaLop']] : $sv['MaLop'];
                    $nhom = preg_replace('/\d.*/', '', $lopToChuc).(100 + (int) substr($lopToChuc, 3, 2) % 50 + $k);
                    $dong = [
                        'MaMH' => $maMh, 'NhomTo' => $nhom, 'TenMH' => $tenMh, 'SoTinChi' => number_format($tc, 1, '.', ''),
                        'PhaiThuMH' => number_format($tc * self::GIA_TIN_CHI, 1, '.', ''),
                    ];
                    if ($sv['_he'] === 'TT') {
                        $noiThi = ($soHd % 3 === 0 && $k === count($chon) - 1 && count($chon) > 1) ? 'TH' : 'TN';
                        $dong += ['LoaiDK' => '', 'NhomThi' => $nhom.'_'.$noiThi, 'MaDP' => $noiThi, 'ToThi' => '001-'.$noiThi];
                    } else {
                        $dong += ['MaLop' => $lopToChuc, 'MaLopSV' => $sv['MaLop']];
                    }
                    $dsmh[] = $dong;
                }

                $daDong = mt_rand(1, 10) <= 8;
                $ngay = CarbonImmutable::parse($batDau)->addDays(mt_rand(0, CarbonImmutable::parse($batDau)->diffInDays(CarbonImmutable::parse($ketThuc))))
                    ->setTime(mt_rand(7, 20), mt_rand(0, 59), mt_rand(0, 59));
                $idInvoice = '-'.(7000000000000000000 + $soHd * 7919);
                [$namHoc, $hk] = [substr($nhhk, 0, 4).'-'.((int) substr($nhhk, 0, 4) + 1), substr($nhhk, 4)];

                $hoaDon['hd-'.$idInvoice] = [
                    'MaSV' => $mssv, 'HoLotSV' => $sv['HoLotSV'], 'TenSV' => $sv['TenSV'],
                    'MaLop' => $sv['MaLop'], 'TenLop' => $sv['TenLop'],
                    'IDInvoice' => $idInvoice,
                    'IDPThu' => $daDong ? '-'.(6100000000000 + $soHd * 37) : null,
                    'TTPThu' => $daDong ? [
                        'NgayTChi' => $ngay->format('Y-m-d H:i:s').'.'.sprintf('%03d', mt_rand(0, 999)),
                        'SoCTu' => ($soHd % 23 === 0 ? 'TX-' : 'S-').(1780000000 + $soHd * 13),
                        'QUYENSO' => null, 'TienTamUngHP' => null,
                        'GHICHUPT' => "Thu học phí HK {$hk} ({$namHoc})",
                    ] : null,
                    'SoInvoice' => sprintf('%08d', 790000 + $soHd),
                    'IsHuyInvoice' => $soHd % 31 === 0 ? '0' : null,
                    'NHHK' => $nhhk,
                    'DSMH' => $dsmh,
                    '_madp' => $sv['_madp'],
                    '_he' => $sv['_he'],
                ];
            }
        }

        return $this->duLieu = ['sv' => $sinhVien, 'hd' => $hoaDon];
    }

    // ------------------------------------------------------------ Từng API

    private function hdmdp(array $t): array
    {
        $ds = [];
        foreach (self::DON_VI as $ma => $ten) {
            if (! empty($t['madp']) && $t['madp'] !== $ma) {
                continue;
            }
            $ds[] = ['MaDP' => $ma, 'TenDP' => $ten];
        }

        return $ds;
    }

    private function dslopdp(array $t): array
    {
        $ds = [];
        foreach (self::LOP as $ma => [$ten, $nienKhoa, $he, $nganh, $maDp]) {
            if ((! empty($t['madp']) && $t['madp'] !== $maDp) || (! empty($t['malop']) && $t['malop'] !== $ma)) {
                continue;
            }
            $ds[] = [
                'MaLop' => $ma, 'TenLop' => $ten, 'NienKhoa' => $nienKhoa, 'MaHe' => $he,
                'TenHe' => $he === 'VL' ? 'Vừa làm vừa học' : ($he === 'TT' ? 'Đào tạo từ xa trực tuyến' : 'Đào tạo từ xa truyền thống'),
                'TenNganh' => $nganh, 'MaDP' => $maDp, 'TenDP' => self::DON_VI[$maDp] ?? '',
            ];
        }

        return $ds;
    }

    /** Chỉ hóa đơn ĐÃ ĐÓNG, lọc theo ngày đóng (lấy trọn ngày cuối). */
    private function hocPhiTheoNgay(array $t): array
    {
        $tu = CarbonImmutable::createFromFormat('d/m/Y', $t['fromdate'])->startOfDay();
        $den = CarbonImmutable::createFromFormat('d/m/Y', $t['todate'])->endOfDay();

        return $this->locHoaDon(function ($hd) use ($t, $tu, $den) {
            if ($hd['IDPThu'] === null || $hd['_madp'] !== ($t['madp'] ?? '') || $hd['_he'] === 'TT') {
                return false;
            }
            $ngay = CarbonImmutable::parse(substr($hd['TTPThu']['NgayTChi'], 0, 19));

            return $ngay->betweenIncluded($tu, $den);
        });
    }

    /** Cả hóa đơn chưa đóng. */
    private function hocPhiTheoHocKy(array $t): array
    {
        return $this->locHoaDon(fn ($hd) => $hd['NHHK'] === ($t['nhhk'] ?? '') && $hd['_madp'] === ($t['madp'] ?? '') && $hd['_he'] !== 'TT');
    }

    /** Thi: hóa đơn đã đóng của SV trực tuyến có môn thi tại đơn vị madp. */
    private function hocPhiThi(array $t): array
    {
        return $this->locHoaDon(function ($hd) use ($t) {
            if ($hd['_he'] !== 'TT' || $hd['IDPThu'] === null || $hd['NHHK'] !== ($t['nhhk'] ?? '')) {
                return false;
            }
            foreach ($hd['DSMH'] as $m) {
                if (($m['MaDP'] ?? '') === ($t['madp'] ?? '')) {
                    return true;
                }
            }

            return false;
        });
    }

    private function tkb(array $t): array
    {
        $nhom = [];
        foreach ($this->hocPhiTheoHocKy($t) as $hd) {
            foreach ($hd['DSMH'] as $m) {
                $khoa = $m['MaMH'].'|'.$m['NhomTo'];
                if (isset($nhom[$khoa])) {
                    $nhom[$khoa]['SiSoTKB']++;

                    continue;
                }
                [$bd] = self::HOC_KY[$t['nhhk']] ?? ['2026-01-01'];
                $batDau = CarbonImmutable::parse($bd)->addDays(crc32($khoa) % 20);
                $nhom[$khoa] = [
                    'MaMH' => $m['MaMH'], 'TenMH' => $m['TenMH'], 'NhomTo' => $m['NhomTo'],
                    'MaLop' => $m['MaLop'] ?? $hd['MaLop'], 'TenLop' => $hd['TenLop'],
                    'TENDNTGHOC' => ['Thứ 7 (tiết 1-5)', 'Chủ nhật (tiết 1-5)', 'Chủ nhật (tiết 6-10)'][crc32($khoa) % 3],
                    'TUNGAYTKB' => $batDau->format('d/m/Y'), 'DENNGAYTKB' => $batDau->addWeeks(8)->format('d/m/Y'),
                    'NGAYTHI' => crc32($khoa) % 4 === 0 ? null : $batDau->addWeeks(10)->format('Y-m-d').' 00:00:00.000',
                    'TIETBD' => crc32($khoa) % 4 === 0 ? null : (string) (1 + crc32($khoa) % 2 * 5),
                    'SiSoTKB' => 1,
                ];
            }
        }

        return array_values($nhom);
    }

    private function svTheoLop(array $t): array
    {
        $daDangKy = [];
        foreach ($this->duLieu()['hd'] as $hd) {
            if ($hd['NHHK'] === ($t['nhhk'] ?? '')) {
                $daDangKy[$hd['MaSV']] = true;
            }
        }

        $ds = [];
        foreach ($this->duLieu()['sv'] as $sv) {
            if ($sv['MaLop'] !== ($t['malop'] ?? '')) {
                continue;
            }
            if (($t['type'] ?? '') === 'kqdkmh' && ! isset($daDangKy[$sv['MaSV']])) {
                continue;
            }
            $ds[] = $this->boTruongAn($sv);
        }

        return $ds;
    }

    private function svTheoNhom(array $t): array
    {
        $ds = [];
        $sv = $this->duLieu()['sv'];
        foreach ($this->duLieu()['hd'] as $hd) {
            if ($hd['NHHK'] !== ($t['nhhk'] ?? '')) {
                continue;
            }
            foreach ($hd['DSMH'] as $m) {
                if ($m['MaMH'] === ($t['mamh'] ?? '') && $m['NhomTo'] === ($t['manh'] ?? '')) {
                    $ds[$hd['MaSV']] = $this->boTruongAn($sv[$hd['MaSV']]);
                }
            }
        }

        // Một SV đăng ký mà chưa có hóa đơn (để thấy trường hợp "chưa có hóa đơn").
        if ($ds !== []) {
            $mau = reset($ds);
            $ds['dk-them'] = ['MaSV' => substr($mau['MaSV'], 0, -4).'9991', 'HoLotSV' => 'Trương Thị', 'TenSV' => 'Bích', 'NgaySinhC' => '02/02/1999', 'PHAI' => 'Nữ', 'MaLop' => $mau['MaLop'], 'TenLop' => $mau['TenLop']];
        }

        return array_values($ds);
    }

    private function thongTinSv(array $t): array
    {
        $sv = $this->duLieu()['sv'][$t['masv'] ?? ''] ?? null;

        return $sv === null ? [] : [$this->boTruongAn($sv) + ['Email' => strtolower($sv['MaSV']).'@ou.edu.vn', 'TenHe' => $sv['_he'] === 'VL' ? 'Vừa làm vừa học' : 'Đào tạo từ xa']];
    }

    private function monSv(array $t): array
    {
        $sv = $this->duLieu()['sv'][$t['masv'] ?? ''] ?? null;
        $ds = [];
        foreach ($this->duLieu()['hd'] as $hd) {
            if ($hd['MaSV'] === ($t['masv'] ?? '') && $hd['NHHK'] === ($t['nhhk'] ?? '')) {
                foreach ($hd['DSMH'] as $m) {
                    $ds[] = ['MaMH' => $m['MaMH'], 'TenMH' => $m['TenMH'], 'NhomTo' => $m['NhomTo'], 'SoTinChi' => $m['SoTinChi'], 'TenDayDu' => $sv ? $sv['HoLotSV'].' '.$sv['TenSV'] : ''];
                }
            }
        }

        return $ds;
    }

    private function hoaDonSv(array $t): array
    {
        $ds = [];
        foreach ($this->duLieu()['hd'] as $hd) {
            if ($hd['MaSV'] !== ($t['masv'] ?? '') || (! empty($t['nhhk']) && $hd['NHHK'] !== $t['nhhk'])) {
                continue;
            }
            $ds[] = [
                'NHHK' => $hd['NHHK'], 'SoGBHP' => $hd['SoInvoice'],
                'TongTien' => number_format(array_sum(array_map(fn ($m) => (float) $m['PhaiThuMH'], $hd['DSMH'])), 1, '.', ''),
                'IDPThu' => $hd['IDPThu'],
                'TTTChi' => $hd['TTPThu'] ? ['NgayTChi' => $hd['TTPThu']['NgayTChi']] : null,
                'DSMH' => array_map(fn ($m) => ['MaMH' => $m['MaMH'], 'TenMH' => $m['TenMH'], 'MaNH' => $m['NhomTo'], 'PhaiThu' => $m['PhaiThuMH']], $hd['DSMH']),
            ];
        }
        usort($ds, fn ($a, $b) => strcmp($b['NHHK'], $a['NHHK']));

        return $ds;
    }

    // ------------------------------------------------------------ Tiện ích

    private function locHoaDon(callable $dieuKien): array
    {
        $kq = [];
        foreach ($this->duLieu()['hd'] as $khoa => $hd) {
            if ($dieuKien($hd)) {
                $kq[$khoa] = $this->boTruongAn($hd);
            }
        }

        return $kq;
    }

    /** Bỏ các trường nội bộ bắt đầu bằng "_" trước khi trả về. */
    private function boTruongAn(array $dong): array
    {
        return array_filter($dong, fn ($k) => ! str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
    }
}
