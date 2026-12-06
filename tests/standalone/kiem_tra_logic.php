<?php

/**
 * Kiểm tra nhanh phần logic tính tiền, đọc số thành chữ và kiểm tra file import
 * MÀ KHÔNG CẦN cài Composer/Laravel. Chạy:  php tests/standalone/kiem_tra_logic.php
 *
 * Bộ kiểm thử đầy đủ (PHPUnit) nằm ở tests/Unit và tests/Feature, chạy bằng: php artisan test
 */

$goc = dirname(__DIR__, 2);
require $goc.'/app/Support/DinhDang.php';
require $goc.'/app/Services/TuyenSinh/SoThanhChu.php';
require $goc.'/app/Services/TuyenSinh/TinhToanThanhToan.php';
require $goc.'/app/Services/TuyenSinh/DocFileDanhSach.php';

use App\Services\TuyenSinh\DocFileDanhSach;
use App\Services\TuyenSinh\SoThanhChu;
use App\Services\TuyenSinh\TinhToanThanhToan;
use App\Support\DinhDang;

$dat = 0;
$truot = 0;

function kiemTra(string $ten, mixed $thucTe, mixed $mongDoi): void
{
    global $dat, $truot;
    if ($thucTe === $mongDoi) {
        $dat++;

        return;
    }
    $truot++;
    echo "TRƯỢT: $ten\n   mong đợi: ".var_export($mongDoi, true)."\n   thực tế:  ".var_export($thucTe, true)."\n";
}

// ---------------------------------------------------------------------------
// 1. Đọc số thành chữ — đối chiếu các dòng chữ in trên chứng từ mẫu
// ---------------------------------------------------------------------------
$bangSo = [
    17904000 => 'Mười bảy triệu chín trăm lẻ bốn nghìn',          // bảng 1 mẫu
    8001000 => 'Tám triệu không trăm lẻ một nghìn',               // bảng 2 mẫu
    1800000 => 'Một triệu tám trăm nghìn',                        // bảng 3 mẫu
    118020000 => 'Một trăm mười tám triệu không trăm hai mươi nghìn', // danh sách SV mẫu
    0 => 'Không',
    5 => 'Năm',
    10 => 'Mười',
    11 => 'Mười một',
    15 => 'Mười lăm',
    21 => 'Hai mươi mốt',
    24 => 'Hai mươi tư',
    25 => 'Hai mươi lăm',
    105 => 'Một trăm lẻ năm',
    1005 => 'Một nghìn không trăm lẻ năm',
    1010 => 'Một nghìn không trăm mười',
    1000000 => 'Một triệu',
    1000000000 => 'Một tỷ',
    1000005000 => 'Một tỷ không trăm lẻ năm nghìn',
    2500000000 => 'Hai tỷ năm trăm triệu',
    1000000000000 => 'Một nghìn tỷ',
    23604000 => 'Hai mươi ba triệu sáu trăm lẻ bốn nghìn',
    5901000 => 'Năm triệu chín trăm lẻ một nghìn',
    300000 => 'Ba trăm nghìn',
    114 => 'Một trăm mười bốn',
    1104 => 'Một nghìn một trăm lẻ bốn',
];
foreach ($bangSo as $so => $chu) {
    kiemTra("Đọc số $so", SoThanhChu::doc($so), $chu);
}
kiemTra('Hậu tố đồng chẵn', SoThanhChu::tienDongChan(17904000), 'Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./.');

// ---------------------------------------------------------------------------
// 2. Định dạng
// ---------------------------------------------------------------------------
kiemTra('Tiền', DinhDang::tien(23604000), '23.604.000');
kiemTra('Tỷ lệ 20%', DinhDang::tyLe(2000), '20%');
kiemTra('Tỷ lệ 2,5%', DinhDang::tyLe(250), '2,5%');
kiemTra('Tỷ lệ 10%', DinhDang::tyLe(1000), '10%');
kiemTra('Đọc tỷ lệ "20"', DinhDang::docTyLe('20'), 2000);
kiemTra('Đọc tỷ lệ "5%"', DinhDang::docTyLe('5%'), 500);
kiemTra('Đọc tỷ lệ "2,5"', DinhDang::docTyLe('2,5'), 250);
kiemTra('Đọc tỷ lệ "12.34"', DinhDang::docTyLe('12.34'), 1234);
kiemTra('Đọc tiền "6.600.000"', DinhDang::docTien('6.600.000'), 6600000);
kiemTra('Đọc tiền "6,600,000"', DinhDang::docTien('6,600,000'), 6600000);
kiemTra('Đọc tiền 6600000.0', DinhDang::docTien(6600000.0), 6600000);
foreach (['6.60.000', 'abc', '-5', '6600000.5', '101'] as $sai) {
    $nem = false;
    try {
        $sai === '101' ? DinhDang::docTyLe($sai) : DinhDang::docTien($sai);
    } catch (InvalidArgumentException) {
        $nem = true;
    }
    kiemTra("Từ chối giá trị sai \"$sai\"", $nem, true);
}
kiemTra('Ngày NĐ30 (07/09)', DinhDang::dongNgayThang(new DateTime('2026-09-07')), 'Thành phố Hồ Chí Minh, ngày 07 tháng 9 năm 2026');
kiemTra('Ngày NĐ30 (10/06)', DinhDang::dongNgayThang(new DateTime('2026-06-10')), 'Thành phố Hồ Chí Minh, ngày 10 tháng 6 năm 2026');
kiemTra('Ngày NĐ30 (05/02)', DinhDang::dongNgayThang(new DateTime('2026-02-05')), 'Thành phố Hồ Chí Minh, ngày 05 tháng 02 năm 2026');
kiemTra('Ngày NĐ30 (15/12)', DinhDang::dongNgayThang(new DateTime('2026-12-15')), 'Thành phố Hồ Chí Minh, ngày 15 tháng 12 năm 2026');

// ---------------------------------------------------------------------------
// 3. Tính tiền với đúng số liệu của 3 bảng mẫu (Trung tâm GDTX tỉnh Bà Rịa - Vũng Tàu)
// ---------------------------------------------------------------------------
$kq = TinhToanThanhToan::tinh([
    'tong_hoc_phi' => 118020000,
    'so_sinh_vien' => 19,
    'ty_le_don_vi' => 2000,
    'dinh_muc_nhan_su' => 300000,
    'ty_le_quan_ly' => 500,
    'quan_ly' => [['so_tien' => 1800000], ['so_tien' => 1800000], ['so_tien' => 1701000], ['so_tien' => 600000]],
    'tu_van' => [['dinh_muc' => 300000, 'so_luong_sv' => 1], ['dinh_muc' => 300000, 'so_luong_sv' => 6]],
    'bo_sung' => [['dinh_muc' => 300000, 'so_luong_sv' => 6, 'thue_tncn' => 0]],
]);
kiemTra('B1 mức chi đơn vị', $kq['bang1']['muc_chi_don_vi'], 23604000);
kiemTra('B1 mức chi nhân sự', $kq['bang1']['muc_chi_nhan_su'], 5700000);
kiemTra('B1 còn lại', $kq['bang1']['muc_chi_con_lai'], 17904000);
kiemTra('B1 bằng chữ', $kq['bang1']['bang_chu'], 'Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./.');
kiemTra('B2 tổng (I)', $kq['bang2']['tong_quan_ly'], 5901000);
kiemTra('B2 chưa phân bổ', $kq['bang2']['chua_phan_bo_quan_ly'], 0);
kiemTra('B2 thành tiền dòng 1', $kq['bang2']['tu_van'][0]['thanh_tien'], 300000);
kiemTra('B2 thành tiền dòng 2', $kq['bang2']['tu_van'][1]['thanh_tien'], 1800000);
kiemTra('B2 tổng (II)', $kq['bang2']['tong_tu_van'], 2100000);
kiemTra('B2 tổng cộng', $kq['bang2']['tong_cong'], 8001000);
kiemTra('B2 bằng chữ', $kq['bang2']['bang_chu'], 'Tám triệu không trăm lẻ một nghìn đồng chẵn./.');
kiemTra('B3 thành tiền', $kq['bang3']['tong_thanh_tien'], 1800000);
kiemTra('B3 thực nhận', $kq['bang3']['tong_thuc_nhan'], 1800000);
kiemTra('B3 bằng chữ', $kq['bang3']['bang_chu'], 'Một triệu tám trăm nghìn đồng chẵn./.');
kiemTra('Không có cảnh báo', $kq['canh_bao'], []);

// Làm tròn: 1.234.567 × 2,5% = 30.864,175 -> 30.864 ; 1.000.010 × 5% = 50.000,5 -> 50.001
kiemTra('Làm tròn xuống', TinhToanThanhToan::nhanTyLe(1234567, 250), 30864);
kiemTra('Làm tròn lên từ 0,5', TinhToanThanhToan::nhanTyLe(1000010, 500), 50001);

// Cảnh báo phân bổ lệch
$kq2 = TinhToanThanhToan::tinh([
    'tong_hoc_phi' => 118020000, 'so_sinh_vien' => 19, 'ty_le_don_vi' => 2000, 'dinh_muc_nhan_su' => 300000,
    'ty_le_quan_ly' => 500, 'quan_ly' => [['so_tien' => 5000000]],
]);
kiemTra('Chưa phân bổ = 901.000', $kq2['bang2']['chua_phan_bo_quan_ly'], 901000);
kiemTra('Có 1 cảnh báo', count($kq2['canh_bao']), 1);

// ---------------------------------------------------------------------------
// 4. Kiểm tra file import (dữ liệu thử trích từ PDF danh sách SV Bà Rịa - Vũng Tàu)
// ---------------------------------------------------------------------------
$dong = json_decode(file_get_contents($goc.'/tests/Fixtures/ds_sv_du_lieu_thu.json'), true);
$dong = array_combine(array_map('intval', array_keys($dong)), array_values($dong));
$doc = DocFileDanhSach::kiemTra($dong);
kiemTra('Import: không lỗi', $doc['loi'], []);
kiemTra('Import: 19 SV', count($doc['sinh_vien']), 19);
kiemTra('Import: tổng 118.020.000', $doc['tong_hoc_phi'], 118020000);
kiemTra('Import: SV đầu', [$doc['sinh_vien'][0]['ho_dem'], $doc['sinh_vien'][0]['ten'], $doc['sinh_vien'][0]['mssv']], ['Trần Văn', 'Phú', '81251013TPE1']);
kiemTra('Import: SV cuối', [$doc['sinh_vien'][18]['mssv'], $doc['sinh_vien'][18]['hoc_phi']], ['81252070TPE2', 4950000]);
kiemTra('Import: đơn vị trong file', $doc['don_vi_trong_file'], 'TRUNG TÂM GIÁO DỤC THƯỜNG XUYÊN TỈNH BÀ RỊA - VŨNG TÀU');
kiemTra('Import: thời gian trong file', $doc['thoi_gian_trong_file'], 'Tháng 07/2025 đến tháng 04/2026');
kiemTra('Import: không cảnh báo', $doc['canh_bao'], []);

// Làm hỏng dữ liệu để kiểm tra các lỗi
$hong = $dong;
$hong[10][6] = '81251013TPE1';   // trùng MSSV với dòng 9
$hong[11][8] = '6.6tr';          // học phí sai
$hong[12][1] = '';               // thiếu họ
$hong[13][9] = 'Chưa đóng';      // chưa đóng
$hong[14][8] = '6.600.000';      // dạng chuỗi có dấu chấm -> hợp lệ
$docHong = DocFileDanhSach::kiemTra($hong);
$noiDung = array_map(fn ($l) => $l['dong'].': '.$l['noi_dung'], $docHong['loi']);
kiemTra('Lỗi: 4 dòng lỗi', count($docHong['loi']), 4);
kiemTra('Lỗi trùng MSSV', str_contains($noiDung[0], 'bị trùng với dòng 9'), true);
kiemTra('Lỗi học phí', str_contains($noiDung[1], 'không phải là số tiền hợp lệ'), true);
kiemTra('Lỗi thiếu dữ liệu', str_contains($noiDung[2], 'Thiếu dữ liệu: Họ và tên đệm'), true);
kiemTra('Lỗi chưa đóng', str_contains($noiDung[3], 'Đã đóng'), true);

// Sai tiêu đề cột
$saiCot = $dong;
$saiCot[8][6] = 'Mã SV';
kiemTra('Sai tiêu đề cột', str_contains(DocFileDanhSach::kiemTra($saiCot)['loi'][0]['noi_dung'], 'Cột G phải là "MSSV"'), true);

// File mẫu trống
$mauTrong = $dong;
for ($r = 9; $r <= 27; $r++) {
    $mauTrong[$r] = ['', null, null, null, null, null, null, null, null, null];
}
kiemTra('File trống', DocFileDanhSach::kiemTra($mauTrong)['loi'][0]['noi_dung'], 'File chưa có sinh viên nào.');

// Tổng trong file khác tổng cộng từng dòng -> cảnh báo
$lechTong = $dong;
$lechTong[28][8] = 100000000;
kiemTra('Cảnh báo lệch tổng', count(DocFileDanhSach::kiemTra($lechTong)['canh_bao']), 1);

echo "\nĐạt: $dat | Trượt: $truot\n";
exit($truot === 0 ? 0 : 1);
