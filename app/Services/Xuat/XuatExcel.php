<?php

namespace App\Services\Xuat;

use App\Support\SoThanhChu;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Xuất Excel có tiêu đề, dòng điều kiện, dòng tổng bằng CÔNG THỨC, định dạng tiền, cố định dòng tiêu đề, bộ lọc.
 */
class XuatExcel
{
    private const DINH_DANG_TIEN = '#,##0;-#,##0;0';

    /**
     * @param  list<BangXuat>  $cacBang  mỗi bảng một sheet
     * @param  array{dai_dien?: array{0: string, 1: string}, bang_chu?: int, nguoi_ky?: list<array{chuc_vu: string, ho_ten: string}>, dau_trang?: bool}  $them  áp dụng cho sheet đầu tiên
     */
    public function taiVe(string $tenFile, array $cacBang, array $them = []): StreamedResponse
    {
        $wb = $this->taoSo($cacBang, $them);

        return response()->streamDownload(function () use ($wb) {
            (new Xlsx($wb))->save('php://output');
        }, $tenFile.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Ghi ra file trên máy chủ (dùng cho lệnh artisan, ví dụ báo cáo chuyển dữ liệu). */
    public function luuTep(string $duongDan, array $cacBang, array $them = []): string
    {
        (new Xlsx($this->taoSo($cacBang, $them)))->save($duongDan);

        return $duongDan;
    }

    /** @param  list<BangXuat>  $cacBang */
    private function taoSo(array $cacBang, array $them): Spreadsheet
    {
        $wb = new Spreadsheet();
        $wb->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(12);
        $wb->removeSheetByIndex(0);

        $daDung = [];
        foreach ($cacBang as $i => $bang) {
            $ten = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', '', $bang->tenSheet), 0, 28) ?: 'Sheet';
            $goc = $ten;
            for ($n = 2; in_array(mb_strtolower($ten), $daDung, true); $n++) {
                $ten = $goc.' '.$n; // tên sheet không được trùng
            }
            $daDung[] = mb_strtolower($ten);
            $ws = $wb->createSheet();
            $ws->setTitle($ten);
            $this->veBang($ws, $bang, $i === 0 ? $them : []);
        }
        $wb->setActiveSheetIndex(0);

        return $wb;
    }

    private function veBang(Worksheet $ws, BangXuat $bang, array $them): void
    {
        $khoa = array_keys($bang->cot);
        $soCot = count($khoa) + 1; // + cột STT
        $cuoi = Coordinate::stringFromColumnIndex($soCot);
        $r = 1;

        if (! empty($them['dau_trang'])) {
            $giua = (int) ceil($soCot / 2);
            $ws->setCellValue('A1', 'BỘ GIÁO DỤC VÀ ĐÀO TẠO');
            $ws->setCellValue('A2', 'TRƯỜNG ĐẠI HỌC MỞ TP. HỒ CHÍ MINH');
            $c2 = Coordinate::stringFromColumnIndex($giua + 1);
            $ws->setCellValue($c2.'1', 'CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM');
            $ws->setCellValue($c2.'2', 'Độc lập - Tự do - Hạnh phúc');
            $ws->mergeCells('A1:'.Coordinate::stringFromColumnIndex($giua).'1');
            $ws->mergeCells('A2:'.Coordinate::stringFromColumnIndex($giua).'2');
            $ws->mergeCells($c2.'1:'.$cuoi.'1');
            $ws->mergeCells($c2.'2:'.$cuoi.'2');
            $ws->getStyle('A1:'.$cuoi.'2')->getFont()->setBold(true);
            $ws->getStyle('A1:'.$cuoi.'2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r = 4;
        }

        foreach (explode("\n", $bang->tieuDe) as $dongTieuDe) {
            $ws->setCellValue('A'.$r, $dongTieuDe);
            $ws->mergeCells("A{$r}:{$cuoi}{$r}");
            $ws->getStyle("A{$r}")->getFont()->setBold(true)->setSize(14);
            $ws->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r++;
        }
        foreach ($bang->dieuKien as $dk) {
            $ws->setCellValue('A'.$r, $dk);
            $ws->mergeCells("A{$r}:{$cuoi}{$r}");
            $ws->getStyle("A{$r}")->getFont()->setItalic(true);
            $ws->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r++;
        }
        $r++;

        // Tiêu đề cột
        $dongTieuDeCot = $r;
        $ws->setCellValue('A'.$r, 'STT');
        foreach ($khoa as $j => $k) {
            $ws->setCellValue(Coordinate::stringFromColumnIndex($j + 2).$r, mb_strtoupper($bang->cot[$k]['nhan']));
        }
        $ws->getStyle("A{$r}:{$cuoi}{$r}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8EEF9']],
        ]);
        $r++;

        $dau = $r;
        foreach ($bang->dong as $i => $d) {
            $ws->setCellValue('A'.$r, $i + 1);
            foreach ($khoa as $j => $k) {
                $o = Coordinate::stringFromColumnIndex($j + 2).$r;
                $gt = $d[$k] ?? null;
                $kieu = $bang->cot[$k]['kieu'] ?? 'chu';
                if (in_array($kieu, ['tien', 'so'], true) && $gt !== null && $gt !== '') {
                    $ws->setCellValue($o, (int) $gt);
                } elseif ($kieu === 'ty_le' && $gt !== null) {
                    $ws->setCellValue($o, ((int) $gt) / 10000);
                } else {
                    $ws->setCellValueExplicit($o, (string) $gt, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $r++;
        }
        $cuoiDuLieu = max($dau, $r - 1);

        foreach ($khoa as $j => $k) {
            $chu = Coordinate::stringFromColumnIndex($j + 2);
            $kieu = $bang->cot[$k]['kieu'] ?? 'chu';
            if ($kieu === 'tien') {
                $ws->getStyle("{$chu}{$dau}:{$chu}".($r))->getNumberFormat()->setFormatCode(self::DINH_DANG_TIEN);
            } elseif ($kieu === 'ty_le') {
                $ws->getStyle("{$chu}{$dau}:{$chu}{$r}")->getNumberFormat()->setFormatCode('0.##%');
            }
            $ws->getColumnDimension($chu)->setWidth($bang->cot[$k]['rong'] ?? match ($kieu) { 'tien' => 16, 'ty_le', 'so' => 10, 'ngay' => 13, default => 22 });
        }
        $ws->getColumnDimension('A')->setWidth(6);

        if ($bang->tongCong && $bang->dong !== []) {
            $ws->setCellValue('A'.$r, 'Tổng cộng');
            $ws->mergeCells('A'.$r.':'.Coordinate::stringFromColumnIndex(2).$r);
            foreach ($khoa as $j => $k) {
                if (($bang->cot[$k]['kieu'] ?? '') === 'tien') {
                    $chu = Coordinate::stringFromColumnIndex($j + 2);
                    $ws->setCellValue("{$chu}{$r}", "=SUM({$chu}{$dau}:{$chu}{$cuoiDuLieu})");
                }
            }
            $ws->getStyle("A{$r}:{$cuoi}{$r}")->getFont()->setBold(true);
            $r++;
        }

        $ws->getStyle("A{$dongTieuDeCot}:{$cuoi}".($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->freezePane('A'.($dongTieuDeCot + 1));
        if ($bang->dong !== []) {
            $ws->setAutoFilter("A{$dongTieuDeCot}:{$cuoi}{$cuoiDuLieu}");
        }

        if (isset($them['bang_chu'])) {
            $r++;
            $ws->setCellValue('A'.$r, 'Số tiền bằng chữ: '.SoThanhChu::doc((int) $them['bang_chu']).' đồng.');
            $ws->getStyle('A'.$r)->getFont()->setItalic(true);
            $r++;
        }
        if (! empty($them['dai_dien'])) {
            // Mẫu bảng quyết toán: 2 bên đại diện (trường | đơn vị liên kết – để trống chữ ký như mẫu cũ)
            $r += 1;
            $giua = Coordinate::stringFromColumnIndex(intdiv($soCot, 2) + 1);
            $ws->setCellValue('A'.$r, $them['dai_dien'][0]);
            $ws->setCellValue($giua.$r, $them['dai_dien'][1]);
            $ws->getStyle("A{$r}:{$cuoi}{$r}")->getFont()->setBold(true);
        }
        if (! empty($them['nguoi_ky'])) {
            $r += 1;
            $buoc = max(1, intdiv($soCot, count($them['nguoi_ky'])));
            foreach ($them['nguoi_ky'] as $n => $ky) {
                $c = Coordinate::stringFromColumnIndex(1 + $n * $buoc);
                $ws->setCellValue($c.$r, $ky['chuc_vu']);
                $ws->setCellValue($c.($r + 4), $ky['ho_ten']);
                $ws->getStyle($c.$r)->getFont()->setBold(true);
                $ws->getStyle($c.$r)->getAlignment()->setWrapText(true);
                $ws->getStyle($c.($r + 4))->getFont()->setBold(true);
            }
        }

        $ws->getPageSetup()->setOrientation(count($khoa) > 6 ? 'landscape' : 'portrait')->setFitToWidth(1)->setFitToHeight(0);
        $ws->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($dongTieuDeCot, $dongTieuDeCot);
    }
}
