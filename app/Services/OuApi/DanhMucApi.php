<?php

namespace App\Services\OuApi;

/**
 * Danh sách 11 API hệ thống dùng: tên hàm trong OuApiClient, đường dẫn, các tham số.
 * Trang "Kiểm tra API" của backend dựng form từ đây.
 */
class DanhMucApi
{
    /** @return array<string, array{ham: string, duong_dan: string, mo_ta: string, tham_so: array<string, array{nhan: string, bat_buoc: bool, mac_dinh?: string}>}> */
    public static function tatCa(): array
    {
        return [
            'hdmdp' => [
                'ham' => 'danhSachDonViLienKet', 'duong_dan' => 'hdmdp', 'mo_ta' => 'Danh sách đơn vị liên kết',
                'tham_so' => [],
            ],
            'dslopdp' => [
                'ham' => 'danhSachLop', 'duong_dan' => 'dslopdp', 'mo_ta' => 'Danh sách lớp',
                'tham_so' => ['maDp' => ['nhan' => 'Mã ĐP', 'bat_buoc' => false], 'maLop' => ['nhan' => 'Mã lớp', 'bat_buoc' => false]],
            ],
            'hptheodpdaterangev1' => [
                'ham' => 'hocPhiDongTheoKhoangNgay', 'duong_dan' => 'qltv/hptheodpdaterangev1', 'mo_ta' => 'Học phí đã đóng theo khoảng ngày (quyết toán học phí)',
                'tham_so' => [
                    'maDp' => ['nhan' => 'Mã ĐP', 'bat_buoc' => true],
                    'tuNgay' => ['nhan' => 'Từ ngày (dd/mm/yyyy)', 'bat_buoc' => true],
                    'denNgay' => ['nhan' => 'Đến ngày (dd/mm/yyyy)', 'bat_buoc' => true],
                    'maDvpc' => ['nhan' => 'Mã DVPC', 'bat_buoc' => false, 'mac_dinh' => 'TX'],
                ],
            ],
            'hptheodpdaterangenhomthi' => [
                'ham' => 'hocPhiToThiTheoHocKy', 'duong_dan' => 'qltv/hptheodpdaterangenhomthi', 'mo_ta' => 'Học phí tổ thi theo học kỳ (quyết toán thi)',
                'tham_so' => [
                    'nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true],
                    'maDp' => ['nhan' => 'Mã ĐP nơi thi', 'bat_buoc' => true],
                    'maDvpc' => ['nhan' => 'Mã DVPC', 'bat_buoc' => false, 'mac_dinh' => 'TT'],
                ],
            ],
            'hptheodp' => [
                'ham' => 'hocPhiTheoDonVi', 'duong_dan' => 'qltv/hptheodp', 'mo_ta' => 'Hóa đơn học phí của đơn vị theo học kỳ (tra cứu, doanh thu)',
                'tham_so' => ['nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true], 'maDp' => ['nhan' => 'Mã ĐP', 'bat_buoc' => true]],
            ],
            'tkblopdp' => [
                'ham' => 'thoiKhoaBieuDonVi', 'duong_dan' => 'tkblopdp', 'mo_ta' => 'Thời khóa biểu (môn, nhóm) tại đơn vị',
                'tham_so' => ['nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true], 'maDp' => ['nhan' => 'Mã ĐP', 'bat_buoc' => true]],
            ],
            'getdssvhkbylop' => [
                'ham' => 'danhSachSvTheoLopHk', 'duong_dan' => 'com/getdssvhkbylop', 'mo_ta' => 'Sinh viên của lớp trong học kỳ',
                'tham_so' => [
                    'nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true],
                    'maLop' => ['nhan' => 'Mã lớp', 'bat_buoc' => true],
                    'type' => ['nhan' => 'type (để trống, hoặc kqdkmh)', 'bat_buoc' => false],
                ],
            ],
            'dssv_mh_nh' => [
                'ham' => 'danhSachSvNhomLop', 'duong_dan' => 'dkmh/dssv_mh_nh', 'mo_ta' => 'Sinh viên đăng ký một nhóm môn',
                'tham_so' => [
                    'nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true],
                    'maMh' => ['nhan' => 'Mã môn', 'bat_buoc' => true],
                    'maNh' => ['nhan' => 'Mã nhóm', 'bat_buoc' => true],
                ],
            ],
            'basicinfo' => [
                'ham' => 'thongTinSinhVien', 'duong_dan' => 'student/basicinfo', 'mo_ta' => 'Thông tin cơ bản của sinh viên',
                'tham_so' => ['mssv' => ['nhan' => 'MSSV', 'bat_buoc' => true]],
            ],
            'gettkb' => [
                'ham' => 'monHocSvDangKy', 'duong_dan' => 'student/gettkb', 'mo_ta' => 'Môn sinh viên đăng ký trong học kỳ',
                'tham_so' => ['mssv' => ['nhan' => 'MSSV', 'bat_buoc' => true], 'nhhk' => ['nhan' => 'NHHK', 'bat_buoc' => true]],
            ],
            'hoadonhp' => [
                'ham' => 'hoaDonHocPhiSv', 'duong_dan' => 'student/hoadonhp', 'mo_ta' => 'Hóa đơn học phí của sinh viên',
                'tham_so' => ['mssv' => ['nhan' => 'MSSV', 'bat_buoc' => true], 'nhhk' => ['nhan' => 'NHHK (trống = mọi học kỳ)', 'bat_buoc' => false]],
            ],
        ];
    }
}
