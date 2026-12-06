<?php

namespace App\Services\TuyenSinh;

use App\Enums\LoaiNguoiNhan;
use App\Models\ThanhToanTuyenSinh;
use App\Support\DinhDang;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Xuất bộ bảng thanh toán ra file Excel: mỗi bảng một sheet, bố cục giống bản PDF / mẫu giấy,
 * kèm sheet danh sách sinh viên.
 *
 * Số liệu ghi dạng GIÁ TRỊ (không phải công thức) vì đây là bản chứng từ đã chốt từ hệ thống.
 * CCCD, MST, số tài khoản ghi dạng chữ (text) để không mất số 0 ở đầu.
 */
class XuatExcelThanhToan
{
    private const FONT = 'Times New Roman';

    private ThanhToanTuyenSinh $tt;

    private array $kq;

    /** Ghi file .xlsx vào $duongDan. */
    public function ghi(ThanhToanTuyenSinh $tt, string $duongDan): void
    {
        $tt->loadMissing(['sinhVien', 'nguoiNhan']);
        $this->tt = $tt;
        $this->kq = $tt->ketQuaTinhToan();

        $book = new Spreadsheet;
        $book->getDefaultStyle()->getFont()->setName(self::FONT)->setSize(12);
        $book->getProperties()->setCreator('He thong theo doi hoc phi')->setTitle('Bang thanh toan phi dich vu tuyen sinh');

        $this->bang1($book->getActiveSheet());
        $this->bang2($book->createSheet());
        if ($tt->co_bang_bo_sung) {
            $this->bang3($book->createSheet());
        }
        $this->danhSachSinhVien($book->createSheet());

        $book->setActiveSheetIndex(0);
        (new Xlsx($book))->save($duongDan);
        $book->disconnectWorksheets();
    }

    // ------------------------------------------------------------------ Bảng 1

    private function bang1(Worksheet $ws): void
    {
        $ws->setTitle('Bang 1 - Tong hop');
        $b1 = $this->kq['bang1'];
        $tt = $this->tt;
        $soCot = 13;
        $this->doRongCot($ws, [5, 26, 15, 16, 20, 11, 15, 8, 14, 18, 15, 22, 18]);

        $r = $this->phanDau($ws, $soCot, false);

        $r = $this->tieuDeCot($ws, $r, [
            'TT', 'Đơn vị', 'MST', 'Nội dung công việc', 'Khóa tuyển sinh', 'Tổng số SV đã tuyển',
            'Tổng học phí học kỳ đầu tiên', 'Tỷ lệ', 'Mức chi cho đơn vị',
            'Mức chi cho nhân sự phụ trách tuyển sinh ('.DinhDang::tien($b1['dinh_muc_nhan_su']).'/SV)',
            'Mức chi còn lại cho đơn vị', 'Ngân hàng', 'Số tài khoản',
        ]);

        $this->dongDuLieu($ws, $r, [
            1, $tt->ten_dvlk, ['chu', $tt->mst], $tt->noi_dung_cong_viec, $tt->khoa_tuyen_sinh,
            $b1['so_sinh_vien'], ['tien', $b1['tong_hoc_phi']], ['ty_le', $b1['ty_le_don_vi']],
            ['tien', $b1['muc_chi_don_vi']], ['tien', $b1['muc_chi_nhan_su']], ['tien', $b1['muc_chi_con_lai']],
            $tt->ngan_hang, ['chu', $tt->so_tai_khoan],
        ], [1 => 'center', 3 => 'center', 6 => 'center', 8 => 'center', 13 => 'center']);
        $r++;

        $this->dongTong($ws, $r, 'TỔNG CỘNG:', 8, [
            9 => $b1['muc_chi_don_vi'], 10 => $b1['muc_chi_nhan_su'], 11 => $b1['muc_chi_con_lai'],
        ], $soCot);
        $r++;

        $r = $this->dongBangChu($ws, $r, 'Tổng số tiền viết bằng chữ: ', $b1['bang_chu'], $soCot);
        $this->phanKy($ws, $r + 1, $soCot);
        $this->caiDatIn($ws, $soCot);
    }

    // ------------------------------------------------------------------ Bảng 2

    private function bang2(Worksheet $ws): void
    {
        $ws->setTitle('Bang 2 - Chi tiet');
        $b2 = $this->kq['bang2'];
        $tt = $this->tt;
        $soCot = 11;
        $this->doRongCot($ws, [5, 24, 16, 16, 20, 20, 16, 11, 15, 22, 20]);

        $r = $this->phanDau($ws, $soCot, true);

        // ----- Phần I
        $this->oGop($ws, $r, 1, $r, $soCot, 'I. Mức chi phí quản lý', true, 'left');
        $this->khung($ws, $r, 1, $r, $soCot);
        $r++;
        $r = $this->tieuDeCot($ws, $r, ['TT', 'Họ và tên', 'CCCD', 'MST', 'Chức vụ', 'Khóa tuyển sinh',
            'Tổng học phí học kỳ đầu tiên', 'Tỷ lệ', 'Mức chi cho nhân sự', 'Ngân hàng', 'Số tài khoản']);

        $quanLy = $tt->dongTheoLoai(LoaiNguoiNhan::QuanLy);
        $batDau = $r;
        foreach ($quanLy as $i => $d) {
            $this->dongDuLieu($ws, $r, [
                $i + 1, $d->ho_ten, ['chu', $d->cccd], ['chu', $d->mst], $d->chuc_vu, null, null, null,
                ['tien', $d->so_tien], $d->ngan_hang, ['chu', $d->so_tai_khoan],
            ], [1 => 'center', 3 => 'center', 4 => 'center', 11 => 'center']);
            $r++;
        }
        if ($quanLy->isNotEmpty()) {
            // Gộp ô Khóa tuyển sinh / Tổng học phí / Tỷ lệ cho tất cả các dòng như bản mẫu
            $this->oGop($ws, $batDau, 6, $r - 1, 6, (string) $tt->khoa_tuyen_sinh);
            $this->oGop($ws, $batDau, 7, $r - 1, 7, null);
            $this->ghiO($ws, $batDau, 7, ['tien', $this->kq['bang1']['tong_hoc_phi']]);
            $this->oGop($ws, $batDau, 8, $r - 1, 8, null);
            $this->ghiO($ws, $batDau, 8, ['ty_le', $b2['ty_le_quan_ly']]);
            foreach ([6, 7, 8] as $c) {
                $ws->getStyle($this->o($batDau, $c))->getAlignment()
                    ->setHorizontal($c === 7 ? 'right' : 'center')->setVertical('center')->setWrapText(true);
            }
        }
        $this->dongTong($ws, $r, 'TỔNG (I):', 8, [9 => $b2['tong_quan_ly']], $soCot);
        $r++;

        // ----- Phần II (chỉ in khi có người phụ trách tư vấn)
        $tuVan = $tt->dongTheoLoai(LoaiNguoiNhan::TuVan);
        if ($tuVan->isNotEmpty()) {
            $this->oGop($ws, $r, 1, $r, $soCot, 'II. Mức chi phụ trách tư vấn tuyển sinh', true, 'left');
            $this->khung($ws, $r, 1, $r, $soCot);
            $r++;
            $r = $this->tieuDeCot($ws, $r, ['TT', 'Họ và tên', 'CCCD', 'MST', 'Chức vụ', 'Khóa tuyển sinh',
                'Định mức/SV', 'Số lượng SV', 'Thành tiền', 'Ngân hàng', 'Số tài khoản']);
            $batDau = $r;
            foreach ($tuVan as $i => $d) {
                $this->dongDuLieu($ws, $r, [
                    $i + 1, $d->ho_ten, ['chu', $d->cccd], ['chu', $d->mst], $d->chuc_vu, null,
                    ['tien', $d->dinh_muc], $d->so_luong_sv, ['tien', $b2['tu_van'][$i]['thanh_tien']],
                    $d->ngan_hang, ['chu', $d->so_tai_khoan],
                ], [1 => 'center', 3 => 'center', 4 => 'center', 8 => 'center', 11 => 'center']);
                $r++;
            }
            $this->oGop($ws, $batDau, 6, $r - 1, 6, (string) $tt->khoa_tuyen_sinh);
            $ws->getStyle($this->o($batDau, 6))->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);

            $this->dongTong($ws, $r, 'TỔNG (II):', 8, [9 => $b2['tong_tu_van']], $soCot);
            $r++;
            $this->dongTong($ws, $r, 'TỔNG CỘNG (I + II):', 8, [9 => $b2['tong_cong']], $soCot);
        } else {
            $this->dongTong($ws, $r, 'TỔNG CỘNG:', 8, [9 => $b2['tong_cong']], $soCot);
        }
        $r++;

        $r = $this->dongBangChu($ws, $r, 'Tổng số tiền viết bằng chữ: ', $b2['bang_chu'], $soCot);
        $this->phanKy($ws, $r + 1, $soCot);
        $this->caiDatIn($ws, $soCot);
    }

    // ------------------------------------------------------------------ Bảng 3

    private function bang3(Worksheet $ws): void
    {
        $ws->setTitle('Bang 3 - Bo sung');
        $b3 = $this->kq['bang3'];
        $tt = $this->tt;
        $soCot = 13;
        $this->doRongCot($ws, [5, 24, 16, 16, 20, 18, 12, 10, 14, 12, 14, 20, 18]);

        $r = $this->phanDau($ws, $soCot, true);
        $r = $this->tieuDeCot($ws, $r, ['TT', 'Họ và tên', 'CCCD', 'MST', 'Nội dung công việc', 'Khóa tuyển sinh',
            'Định mức/SV', 'Số lượng SV', 'Thành tiền', 'Thuế TNCN', 'Thực nhận', 'Ngân hàng', 'Số tài khoản']);

        $boSung = $tt->dongTheoLoai(LoaiNguoiNhan::BoSung);
        $batDau = $r;
        foreach ($boSung as $i => $d) {
            $tinh = $b3['bo_sung'][$i];
            $this->dongDuLieu($ws, $r, [
                $i + 1, $d->ho_ten, ['chu', $d->cccd], ['chu', $d->mst], $d->noi_dung_cong_viec, null,
                ['tien', $d->dinh_muc], $d->so_luong_sv, ['tien', $tinh['thanh_tien']], ['tien', $tinh['thue_tncn']],
                ['tien', $tinh['thuc_nhan']], $d->ngan_hang, ['chu', $d->so_tai_khoan],
            ], [1 => 'center', 3 => 'center', 4 => 'center', 8 => 'center', 13 => 'center']);
            $r++;
        }
        if ($boSung->isNotEmpty()) {
            $this->oGop($ws, $batDau, 6, $r - 1, 6, (string) $tt->khoa_tuyen_sinh);
            $ws->getStyle($this->o($batDau, 6))->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        }

        $this->dongTong($ws, $r, 'TỔNG CỘNG:', 8, [
            9 => $b3['tong_thanh_tien'], 10 => $b3['tong_thue_tncn'], 11 => $b3['tong_thuc_nhan'],
        ], $soCot);
        $r++;

        $r = $this->dongBangChu($ws, $r, 'Tổng số tiền thực nhận viết bằng chữ: ', $b3['bang_chu'], $soCot);
        $this->phanKy($ws, $r + 1, $soCot);
        $this->caiDatIn($ws, $soCot);
    }

    // ------------------------------------------------------------------ Danh sách sinh viên

    private function danhSachSinhVien(Worksheet $ws): void
    {
        $ws->setTitle('Danh sach SV');
        $this->doRongCot($ws, [6, 22, 10, 15, 20, 24, 17, 22, 16, 12]);
        $soCot = 10;
        $this->oGop($ws, 1, 1, 1, $soCot, 'DANH SÁCH SINH VIÊN CHƯƠNG TRÌNH CỬ NHÂN VÀ KỸ SƯ TRỰC TUYẾN', true);
        $this->oGop($ws, 2, 1, 2, $soCot, 'ĐƠN VỊ TUYỂN SINH: '.mb_strtoupper($this->tt->ten_dvlk), true);
        $this->oGop($ws, 3, 1, 3, $soCot, 'Nguồn: file "'.$this->tt->ten_file_import.'" (đã import vào hệ thống)', false);
        $ws->getStyle('A3')->getFont()->setItalic(true);

        $r = $this->tieuDeCot($ws, 5, ['STT', 'Họ và tên đệm', 'Tên', 'Kết quả', 'Khóa học', 'Ngành học', 'MSSV',
            'Học kỳ đầu tiên', 'Học phí học kỳ đầu tiên', 'Tình trạng']);
        foreach ($this->tt->sinhVien as $sv) {
            $this->dongDuLieu($ws, $r, [
                $sv->stt, $sv->ho_dem, $sv->ten, $sv->ket_qua, ['chu', $sv->khoa_hoc], $sv->nganh_hoc,
                ['chu', $sv->mssv], $sv->hoc_ky_dau_tien, ['tien', $sv->hoc_phi], $sv->tinh_trang,
            ], [1 => 'center', 5 => 'center']);
            $r++;
        }
        $this->dongTong($ws, $r, 'TỔNG CỘNG:', 8, [9 => $this->tt->tong_hoc_phi], $soCot);
        $r++;
        $this->dongBangChu($ws, $r, 'Tổng cộng bằng chữ: ', SoThanhChu::tienDongChan($this->tt->tong_hoc_phi), $soCot);
        $this->caiDatIn($ws, $soCot, 5);
    }

    // ------------------------------------------------------------------ Các phần dùng chung

    /** Quốc hiệu + tiêu đề. Trả về số dòng kế tiếp để vẽ bảng. */
    private function phanDau(Worksheet $ws, int $soCot, bool $coDonViTuyenSinh): int
    {
        $giua = intdiv($soCot, 2);
        $this->oGop($ws, 1, 1, 1, $giua - 1, 'TRƯỜNG ĐẠI HỌC MỞ TP.HỒ CHÍ MINH', false);
        $this->oGop($ws, 2, 1, 2, $giua - 1, 'TRUNG TÂM ĐÀO TẠO TRỰC TUYẾN', true);
        $this->oGop($ws, 1, $giua + 1, 1, $soCot, 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM', true);
        $this->oGop($ws, 2, $giua + 1, 2, $soCot, 'Độc lập - Tự do - Hạnh phúc', true);
        $ws->getStyle($this->o(2, $giua + 1))->getFont()->setUnderline(true);

        $dongTieuDe = ['BẢNG THANH TOÁN PHÍ DỊCH VỤ', 'Tuyển sinh Chương trình đào tạo Cử nhân/Kỹ sư trực tuyến'];
        if ($coDonViTuyenSinh) {
            $dongTieuDe[] = 'Đơn vị tuyển sinh: '.$this->tt->ten_dvlk;
        }
        $dongTieuDe[] = $this->tt->tieuDeThoiGian();
        if ($hd = $this->tt->tieuDeHopDong()) {
            $dongTieuDe[] = $hd;
        }

        $r = 4;
        foreach ($dongTieuDe as $chu) {
            $this->oGop($ws, $r, 1, $r, $soCot, $chu, true);
            $r++;
        }

        return $r + 1; // chừa 1 dòng trống trước bảng
    }

    /** Khối ngày tháng + 4 chức danh ký + họ tên. */
    private function phanKy(Worksheet $ws, int $r, int $soCot): void
    {
        $tt = $this->tt;
        $this->oGop($ws, $r, 1, $r, $soCot, 'Nguồn kinh phí: '.$tt->nguon_kinh_phi, false, 'left');
        $r += 2;

        // Chia chiều ngang thành 4 khối gần bằng nhau
        $khoi = [];
        $batDau = 1;
        for ($i = 0; $i < 4; $i++) {
            $rong = intdiv($soCot, 4) + ($i < $soCot % 4 ? 1 : 0);
            $khoi[] = [$batDau, $batDau + $rong - 1];
            $batDau += $rong;
        }

        $this->oGop($ws, $r, $khoi[2][0], $r, $soCot, DinhDang::dongNgayThang($tt->ngay_lap), false);
        $ws->getStyle($this->o($r, $khoi[2][0]))->getFont()->setItalic(true);
        $r++;

        $chucDanh = ['Ban Giám Hiệu', 'Phụ trách kế toán', 'Lãnh đạo đơn vị', 'Người lập bảng'];
        $hoTen = [$tt->ky_ban_giam_hieu, $tt->ky_phu_trach_ke_toan, $tt->ky_lanh_dao_don_vi, $tt->ky_nguoi_lap_bang];
        foreach ($khoi as $i => [$c1, $c2]) {
            $this->oGop($ws, $r, $c1, $r, $c2, $chucDanh[$i], true);
            $this->oGop($ws, $r + 5, $c1, $r + 5, $c2, (string) $hoTen[$i], true);
        }
    }

    private function tieuDeCot(Worksheet $ws, int $r, array $ten): int
    {
        foreach ($ten as $i => $t) {
            $ws->setCellValue($this->o($r, $i + 1), $t);
        }
        $vung = $this->o($r, 1).':'.$this->o($r, count($ten));
        $ws->getStyle($vung)->getFont()->setBold(true);
        $ws->getStyle($vung)->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        $this->khung($ws, $r, 1, $r, count($ten));
        $ws->getRowDimension($r)->setRowHeight(48);

        return $r + 1;
    }

    /**
     * Ghi một dòng dữ liệu. Phần tử dạng ['tien', số] / ['ty_le', phần vạn] / ['chu', chuỗi] được định dạng riêng.
     *
     * @param  array<int,string>  $canh  [số thứ tự cột (từ 1) => 'center'|'right'|'left']
     */
    private function dongDuLieu(Worksheet $ws, int $r, array $giaTri, array $canh = []): void
    {
        foreach ($giaTri as $i => $v) {
            $cot = $i + 1;
            $this->ghiO($ws, $r, $cot, $v);
            $kieu = is_array($v) ? $v[0] : null;
            $huong = $canh[$cot] ?? ($kieu === 'tien' ? 'right' : 'left');
            $ws->getStyle($this->o($r, $cot))->getAlignment()
                ->setHorizontal($huong)->setVertical('center')->setWrapText(true)
                ->setIndent($huong === 'center' ? 0 : 1); // chừa lề để số không dính sát cạnh ô
        }
        $this->khung($ws, $r, 1, $r, count($giaTri));
    }

    private function ghiO(Worksheet $ws, int $r, int $c, mixed $v): void
    {
        $o = $this->o($r, $c);
        if (! is_array($v)) {
            if ($v !== null && $v !== '') {
                $ws->setCellValue($o, $v);
            }

            return;
        }

        [$kieu, $giaTri] = $v;
        if ($giaTri === null || $giaTri === '') {
            return;
        }

        switch ($kieu) {
            case 'tien':
                $ws->setCellValue($o, (int) $giaTri);
                $ws->getStyle($o)->getNumberFormat()->setFormatCode('#,##0');
                break;
            case 'ty_le':
                $ws->setCellValue($o, $giaTri / 10000);
                $ws->getStyle($o)->getNumberFormat()->setFormatCode($giaTri % 100 === 0 ? '0%' : '0.0#%');
                break;
            default: // 'chu'
                $ws->setCellValueExplicit($o, (string) $giaTri, DataType::TYPE_STRING);
        }
    }

    /** Dòng tổng: gộp từ cột 1 đến $gopDen để ghi nhãn, các cột còn lại ghi số. */
    private function dongTong(Worksheet $ws, int $r, string $nhan, int $gopDen, array $giaTri, int $soCot): void
    {
        $this->oGop($ws, $r, 1, $r, $gopDen, $nhan, true);
        foreach ($giaTri as $c => $v) {
            $this->ghiO($ws, $r, $c, ['tien', $v]);
            $ws->getStyle($this->o($r, $c))->getFont()->setBold(true);
            $ws->getStyle($this->o($r, $c))->getAlignment()->setHorizontal('right')->setVertical('center');
        }
        $this->khung($ws, $r, 1, $r, $soCot);
        $ws->getRowDimension($r)->setRowHeight(22);
    }

    private function dongBangChu(Worksheet $ws, int $r, string $nhan, ?string $chu, int $soCot): int
    {
        $this->oGop($ws, $r, 1, $r, $soCot, $nhan.($chu ?? ''), false, 'left');
        $ws->getStyle($this->o($r, 1))->getFont()->setItalic(true);
        $this->khung($ws, $r, 1, $r, $soCot);
        $ws->getRowDimension($r)->setRowHeight(22);

        return $r + 1;
    }

    private function oGop(Worksheet $ws, int $r1, int $c1, int $r2, int $c2, ?string $giaTri, bool $dam = false, string $canh = 'center'): void
    {
        if ($r1 !== $r2 || $c1 !== $c2) {
            $ws->mergeCells($this->o($r1, $c1).':'.$this->o($r2, $c2));
        }
        if ($giaTri !== null) {
            $ws->setCellValue($this->o($r1, $c1), $giaTri);
        }
        $style = $ws->getStyle($this->o($r1, $c1));
        $style->getFont()->setBold($dam);
        $style->getAlignment()->setHorizontal($canh)->setVertical('center')->setWrapText(true);
    }

    private function khung(Worksheet $ws, int $r1, int $c1, int $r2, int $c2): void
    {
        $ws->getStyle($this->o($r1, $c1).':'.$this->o($r2, $c2))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function doRongCot(Worksheet $ws, array $rong): void
    {
        foreach ($rong as $i => $w) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($w);
        }
    }

    private function caiDatIn(Worksheet $ws, int $soCot, ?int $dongLapLai = null): void
    {
        $ws->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $ws->getPageMargins()->setLeft(0.4)->setRight(0.4)->setTop(0.5)->setBottom(0.5);
        if ($dongLapLai) {
            $ws->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($dongLapLai, $dongLapLai);
        }
        $ws->getSheetView()->setZoomScale(90);
    }

    private function o(int $dong, int $cot): string
    {
        return Coordinate::stringFromColumnIndex($cot).$dong;
    }
}
