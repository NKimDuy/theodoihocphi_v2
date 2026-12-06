<?php

namespace Tests\Unit;

use App\Services\TuyenSinh\DocFileDanhSach;
use PHPUnit\Framework\TestCase;

/** Đọc file Excel dữ liệu thử (19 SV, trích từ PDF danh sách của Trung tâm GDTX Bà Rịa - Vũng Tàu). */
class DocFileDanhSachTest extends TestCase
{
    public function test_doc_file_du_lieu_thu(): void
    {
        $kq = DocFileDanhSach::kiemTra(DocFileDanhSach::tuFileExcel(__DIR__.'/../Fixtures/DS_SV_tuyen_sinh_du_lieu_thu.xlsx'));

        $this->assertSame([], $kq['loi']);
        $this->assertCount(19, $kq['sinh_vien']);
        $this->assertSame(118020000, $kq['tong_hoc_phi']);
        $this->assertSame('81251013TPE1', $kq['sinh_vien'][0]['mssv']);
        $this->assertSame('4/2025', $kq['sinh_vien'][8]['khoa_hoc']);
        $this->assertSame('Tháng 07/2025 đến tháng 04/2026', $kq['thoi_gian_trong_file']);
    }

    public function test_file_mau_trong_bao_chua_co_sinh_vien(): void
    {
        $kq = DocFileDanhSach::kiemTra(DocFileDanhSach::tuFileExcel(__DIR__.'/../../storage/app/private/mau/Mau_DS_SV_tuyen_sinh.xlsx'));

        $this->assertSame('File chưa có sinh viên nào.', $kq['loi'][0]['noi_dung']);
        $this->assertNull($kq['don_vi_trong_file']);
        $this->assertNull($kq['thoi_gian_trong_file']);
    }
}
