<?php

namespace App\Services\TuyenSinh;

use App\Support\DinhDang;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Đọc và kiểm tra file Excel "Danh sách sinh viên tuyển sinh" theo đúng file mẫu.
 *
 * Gồm 2 bước tách riêng:
 *  1. tuFileExcel(): dùng PhpSpreadsheet đọc sheet đầu tiên thành mảng [số dòng Excel => [10 ô]].
 *  2. kiemTra():     kiểm tra mảng đó (không cần PhpSpreadsheet, nên kiểm thử được dễ dàng).
 *
 * Bố cục file mẫu (xem storage/app/mau/Mau_DS_SV_tuyen_sinh.xlsx):
 *  - Phía trên: quốc hiệu, tiêu đề, "ĐƠN VỊ TUYỂN SINH: ...", "Thời gian tuyển sinh: ...".
 *  - Một dòng tiêu đề cột: STT | Họ và tên đệm | Tên | Kết quả | Khóa học | Ngành học | MSSV |
 *    Học kỳ đầu tiên | Học phí học kỳ đầu tiên | Tình trạng.
 *  - Các dòng sinh viên, kết thúc bằng dòng "TỔNG CỘNG:".
 * Hệ thống tìm dòng tiêu đề theo nội dung (không cố định số dòng) để người dùng có chèn thêm
 * dòng phía trên cũng không bị lỗi.
 */
class DocFileDanhSach
{
    /** Số dòng sinh viên tối đa trong một file, tránh file quá lớn làm treo hệ thống. */
    public const SO_DONG_TOI_DA = 3000;

    /** Tên cột chuẩn (đã chuẩn hóa chữ thường). Cột 10 chấp nhận cả cách viết "Trình trạng" của bản gốc. */
    private const TIEU_DE_COT = [
        0 => ['stt'],
        1 => ['họ và tên đệm'],
        2 => ['tên'],
        3 => ['kết quả'],
        4 => ['khóa học', 'khoá học'],
        5 => ['ngành học'],
        6 => ['mssv'],
        7 => ['học kỳ đầu tiên', 'học kì đầu tiên'],
        8 => ['học phí học kỳ đầu tiên', 'học phí học kì đầu tiên'],
        9 => ['tình trạng', 'trình trạng'],
    ];

    private const TEN_COT = [
        1 => 'Họ và tên đệm', 2 => 'Tên', 3 => 'Kết quả', 4 => 'Khóa học', 5 => 'Ngành học',
        6 => 'MSSV', 7 => 'Học kỳ đầu tiên', 8 => 'Học phí học kỳ đầu tiên', 9 => 'Tình trạng',
    ];

    /**
     * Đọc file Excel thành mảng dòng.
     *
     * @return array<int, list<mixed>> [số dòng Excel (bắt đầu từ 1) => giá trị 10 cột A..J]
     *
     * @throws InvalidArgumentException khi không mở được file.
     */
    public static function tuFileExcel(string $duongDan): array
    {
        try {
            $reader = IOFactory::createReaderForFile($duongDan);
            $reader->setReadDataOnly(false); // cần định dạng ô để nhận biết ô ngày tháng
            $sheet = $reader->load($duongDan)->getSheet(0);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Không đọc được file Excel. Vui lòng dùng đúng file mẫu (.xlsx). Chi tiết: '.$e->getMessage());
        }

        $dongCuoi = min($sheet->getHighestDataRow(), self::SO_DONG_TOI_DA + 50);
        $mang = [];

        for ($r = 1; $r <= $dongCuoi; $r++) {
            $dong = [];
            foreach (range('A', 'J') as $cot) {
                $dong[] = self::giaTriO($sheet->getCell($cot.$r), $cot);
            }
            $mang[$r] = $dong;
        }

        return $mang;
    }

    /** Lấy giá trị hiển thị phù hợp của một ô. */
    private static function giaTriO(Cell $o, string $cot): mixed
    {
        try {
            $giaTri = $o->getCalculatedValue();
        } catch (Throwable) {
            $giaTri = $o->getOldCalculatedValue();
        }

        // Excel hay tự đổi "4/2025" thành ngày 01/04/2025. Cột Khóa học (E) trả lại dạng "4/2025".
        if (is_numeric($giaTri) && $cot === 'E' && ExcelDate::isDateTime($o)) {
            return ExcelDate::excelToDateTimeObject((float) $giaTri)->format('n/Y');
        }

        return $giaTri;
    }

    /**
     * Kiểm tra mảng dòng đọc từ file.
     *
     * @param  array<int, list<mixed>>  $dong
     * @return array{
     *     sinh_vien: list<array{dong:int, stt:int, ho_dem:string, ten:string, ket_qua:string, khoa_hoc:string,
     *                           nganh_hoc:string, mssv:string, hoc_ky_dau_tien:string, hoc_phi:int, tinh_trang:string}>,
     *     loi: list<array{dong:?int, noi_dung:string}>,
     *     canh_bao: list<string>,
     *     don_vi_trong_file: ?string,
     *     thoi_gian_trong_file: ?string,
     *     tong_hoc_phi: int
     * }
     */
    public static function kiemTra(array $dong): array
    {
        $kq = [
            'sinh_vien' => [],
            'loi' => [],
            'canh_bao' => [],
            'don_vi_trong_file' => null,
            'thoi_gian_trong_file' => null,
            'tong_hoc_phi' => 0,
        ];

        // 1. Tìm dòng tiêu đề cột.
        $dongTieuDe = null;
        foreach ($dong as $so => $o) {
            // Dòng tiêu đề: ô A là "STT" và ít nhất 6/10 cột trùng tên chuẩn
            // (để vẫn nhận ra dòng tiêu đề khi người dùng lỡ sửa tên 1-2 cột, rồi báo lỗi đúng cột đó).
            if (self::chuanHoa($o[0] ?? null) === 'stt' && self::soCotDungTen($o) >= 6) {
                $dongTieuDe = $so;
                break;
            }

            // Đọc thông tin phía trên bảng (nếu người dùng đã điền thay cho dấu chấm).
            $chu = self::chuoi($o[0] ?? null);
            if (preg_match('/^ĐƠN VỊ TUYỂN SINH\s*:\s*(.+)$/iu', $chu, $m) && self::coNoiDung($m[1])) {
                $kq['don_vi_trong_file'] = trim($m[1]);
            }
            if (preg_match('/^Thời gian tuyển sinh\s*:\s*(.+)$/iu', $chu, $m) && self::coNoiDung($m[1])) {
                $kq['thoi_gian_trong_file'] = trim($m[1]);
            }
        }

        if ($dongTieuDe === null) {
            $kq['loi'][] = ['dong' => null, 'noi_dung' => 'Không tìm thấy dòng tiêu đề cột (STT ... MSSV ...). Vui lòng dùng đúng file mẫu tải từ hệ thống.'];

            return $kq;
        }

        foreach (self::TIEU_DE_COT as $i => $tenHopLe) {
            $thucTe = self::chuanHoa($dong[$dongTieuDe][$i] ?? null);
            if (! in_array($thucTe, $tenHopLe, true)) {
                $kq['loi'][] = [
                    'dong' => $dongTieuDe,
                    'noi_dung' => sprintf('Cột %s phải là "%s" nhưng file ghi "%s". Không thêm, xóa hay đổi thứ tự cột của file mẫu.',
                        chr(65 + $i), $i === 0 ? 'STT' : self::TEN_COT[$i], self::chuoi($dong[$dongTieuDe][$i] ?? '')),
                ];
            }
        }
        if ($kq['loi'] !== []) {
            return $kq;
        }

        // 2. Đọc từng dòng sinh viên cho đến dòng "TỔNG CỘNG".
        $mssvDaGap = [];   // mssv => số dòng gặp lần đầu
        $tongTrongFile = null;
        $gapDongTong = false;
        $stt = 0;

        foreach ($dong as $so => $o) {
            if ($so <= $dongTieuDe) {
                continue;
            }

            if (self::laDongTongCong($o)) {
                $gapDongTong = true;
                $tongTrongFile = is_numeric($o[8] ?? null) ? (int) round((float) $o[8]) : null;
                break;
            }

            // Bỏ qua dòng trống (cột STT có công thức nên chỉ xét từ cột B đến J).
            $conLai = array_slice($o, 1, 9);
            if (array_filter($conLai, fn ($v) => self::chuoi($v) !== '') === []) {
                continue;
            }

            if (count($kq['sinh_vien']) >= self::SO_DONG_TOI_DA) {
                $kq['loi'][] = ['dong' => $so, 'noi_dung' => 'File có quá '.self::SO_DONG_TOI_DA.' sinh viên, vui lòng tách thành nhiều đợt.'];
                break;
            }

            $sv = [
                'dong' => $so,
                'ho_dem' => self::chuoi($o[1] ?? null),
                'ten' => self::chuoi($o[2] ?? null),
                'ket_qua' => self::chuoi($o[3] ?? null),
                'khoa_hoc' => self::chuoi($o[4] ?? null),
                'nganh_hoc' => self::chuoi($o[5] ?? null),
                'mssv' => mb_strtoupper(preg_replace('/\s+/u', '', self::chuoi($o[6] ?? null))),
                'hoc_ky_dau_tien' => self::chuoi($o[7] ?? null),
                'tinh_trang' => self::chuoi($o[9] ?? null),
            ];

            $loiDong = [];

            // Thiếu dữ liệu
            $thieu = [];
            foreach (['ho_dem' => 1, 'ten' => 2, 'ket_qua' => 3, 'khoa_hoc' => 4, 'nganh_hoc' => 5,
                'mssv' => 6, 'hoc_ky_dau_tien' => 7, 'tinh_trang' => 9] as $khoa => $cot) {
                if ($sv[$khoa] === '') {
                    $thieu[] = self::TEN_COT[$cot];
                }
            }
            if (self::chuoi($o[8] ?? null) === '') {
                $thieu[] = self::TEN_COT[8];
            }
            if ($thieu !== []) {
                $loiDong[] = 'Thiếu dữ liệu: '.implode(', ', $thieu).'.';
            }

            // Học phí phải là số nguyên dương
            $hocPhi = null;
            if (self::chuoi($o[8] ?? null) !== '') {
                try {
                    $hocPhi = DinhDang::docTien(is_string($o[8]) ? $o[8] : (is_int($o[8]) ? $o[8] : (float) $o[8]));
                    if ($hocPhi === 0) {
                        $loiDong[] = 'Học phí học kỳ đầu tiên phải lớn hơn 0.';
                    }
                } catch (InvalidArgumentException) {
                    $loiDong[] = 'Học phí học kỳ đầu tiên "'.self::chuoi($o[8]).'" không phải là số tiền hợp lệ (chỉ nhập số nguyên, ví dụ 6600000).';
                }
            }

            // MSSV: chỉ gồm chữ và số, không trùng trong file
            if ($sv['mssv'] !== '') {
                if (! preg_match('/^[A-Z0-9]+$/', $sv['mssv'])) {
                    $loiDong[] = 'MSSV "'.$sv['mssv'].'" chỉ được gồm chữ cái không dấu và chữ số.';
                } elseif (isset($mssvDaGap[$sv['mssv']])) {
                    $loiDong[] = 'MSSV '.$sv['mssv'].' bị trùng với dòng '.$mssvDaGap[$sv['mssv']].'.';
                } else {
                    $mssvDaGap[$sv['mssv']] = $so;
                }
            }

            // Kết quả / tình trạng: danh sách thanh toán chỉ gồm SV đã nhập học và đã đóng học phí
            if ($sv['ket_qua'] !== '' && self::chuanHoa($sv['ket_qua']) !== 'đã nhập học') {
                $loiDong[] = 'Kết quả là "'.$sv['ket_qua'].'"; chỉ sinh viên "Đã nhập học" mới được đưa vào danh sách thanh toán.';
            }
            if ($sv['tinh_trang'] !== '' && self::chuanHoa($sv['tinh_trang']) !== 'đã đóng') {
                $loiDong[] = 'Tình trạng là "'.$sv['tinh_trang'].'"; chỉ sinh viên "Đã đóng" học phí mới được thanh toán.';
            }

            foreach ($loiDong as $noiDung) {
                $kq['loi'][] = ['dong' => $so, 'noi_dung' => $noiDung];
            }

            if ($loiDong === []) {
                $sv['stt'] = ++$stt;
                $sv['hoc_phi'] = $hocPhi;
                $sv['ket_qua'] = 'Đã nhập học';
                $sv['tinh_trang'] = 'Đã đóng';
                $kq['sinh_vien'][] = $sv;
                $kq['tong_hoc_phi'] += $hocPhi;
            }
        }

        if (! $gapDongTong) {
            $kq['canh_bao'][] = 'Không thấy dòng "TỔNG CỘNG" trong file; hệ thống đã đọc đến dòng cuối cùng có dữ liệu.';
        }

        if ($kq['sinh_vien'] === [] && $kq['loi'] === []) {
            $kq['loi'][] = ['dong' => null, 'noi_dung' => 'File chưa có sinh viên nào.'];
        }

        if ($kq['loi'] === [] && $tongTrongFile !== null && $tongTrongFile !== $kq['tong_hoc_phi']) {
            $kq['canh_bao'][] = sprintf(
                'Dòng TỔNG CỘNG trong file ghi %s, nhưng cộng từng sinh viên được %s. Hệ thống dùng số cộng từng sinh viên.',
                DinhDang::tien($tongTrongFile), DinhDang::tien($kq['tong_hoc_phi'])
            );
        }

        return $kq;
    }

    private static function soCotDungTen(array $o): int
    {
        $dem = 0;
        foreach (self::TIEU_DE_COT as $i => $tenHopLe) {
            if (in_array(self::chuanHoa($o[$i] ?? null), $tenHopLe, true)) {
                $dem++;
            }
        }

        return $dem;
    }

    private static function laDongTongCong(array $o): bool
    {
        foreach (array_slice($o, 0, 8) as $v) {
            if (str_starts_with(self::chuanHoa($v), 'tổng cộng')) {
                return true;
            }
        }

        return false;
    }

    /** Chuyển giá trị ô thành chuỗi đã bỏ khoảng trắng thừa. */
    private static function chuoi(mixed $v): string
    {
        if ($v === null || is_bool($v)) {
            return '';
        }
        if (is_float($v) && floor($v) === $v) {
            $v = (string) (int) $v;
        }

        return trim(preg_replace('/\s+/u', ' ', (string) $v));
    }

    /** Chuỗi chữ thường để so sánh tiêu đề cột, dạng Unicode NFC. */
    private static function chuanHoa(mixed $v): string
    {
        $s = self::chuoi($v);
        if (class_exists(\Normalizer::class)) {
            $s = \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
        }

        return mb_strtolower($s);
    }

    /** Phần sau dấu ":" có nội dung thật (không chỉ là dấu chấm chừa trống của file mẫu). */
    private static function coNoiDung(string $s): bool
    {
        return trim(str_replace(['.', '…', '/'], '', $s)) !== '' && ! preg_match('/^Tháng\s*\.+/u', trim($s));
    }
}
