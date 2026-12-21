<?php

namespace App\Services\QuyetToan;

use App\Enums\LoaiQuyetToan;
use App\Models\QuyetToan;
use Illuminate\Support\Facades\DB;

/**
 * Tìm các dòng đã quyết toán:
 *  - Dữ liệu MỚI: bảng quyet_toan_chi_tiet (khóa loai + id_invoice + ma_mh + nhom_to), mọi đơn vị.
 *  - Dữ liệu CŨ học phí: student_accounting, đúng 2 lần so của hệ thống cũ (mã lớp + IDPThu; mã nhóm + IDPThu), mọi đơn vị.
 *  - Dữ liệu CŨ thi: elo_student_accounting (IDPThu + mã môn).
 */
class KiemTraTrung
{
    /**
     * @param  list<array>  $dong
     * @return array<string, array{quyet_toan_id: int, so_phieu: string, don_vi_id: int, ma_don_vi: string, trang_thai: string}> khóa dòng => phiếu đang giữ dòng đó
     */
    public static function moi(array $dong, LoaiQuyetToan $loai): array
    {
        $kq = [];
        foreach (array_chunk(array_values(array_unique(array_column($dong, 'id_invoice'))), 500) as $lo) {
            $rows = DB::table('quyet_toan_chi_tiet as c')
                ->join('quyet_toan as q', 'q.id', '=', 'c.quyet_toan_id')
                ->join('don_vi as d', 'd.id', '=', 'q.don_vi_id')
                ->where('c.loai', $loai->value)
                ->whereIn('c.id_invoice', $lo)
                ->get(['c.loai', 'c.id_invoice', 'c.ma_mh', 'c.nhom_to', 'q.id as quyet_toan_id', 'q.so_phieu', 'q.don_vi_id', 'd.ma as ma_don_vi', 'q.trang_thai']);
            foreach ($rows as $r) {
                $kq[$r->loai.'|'.$r->id_invoice.'|'.$r->ma_mh.'|'.$r->nhom_to] = [
                    'quyet_toan_id' => (int) $r->quyet_toan_id, 'so_phieu' => $r->so_phieu,
                    'don_vi_id' => (int) $r->don_vi_id, 'ma_don_vi' => $r->ma_don_vi, 'trang_thai' => $r->trang_thai,
                ];
            }
        }

        return $kq;
    }

    /**
     * Học phí – dữ liệu cũ. Trả về khóa dòng => mã phiếu cũ.
     *
     * @return array<string, string>
     */
    public static function cuHocPhi(array $dong): array
    {
        $cap = [];
        foreach (array_chunk(array_values(array_filter(array_unique(array_column($dong, 'id_pthu')))), 500) as $lo) {
            foreach (DB::table('student_accounting')->whereIn('id_bill', $lo)->get(['id_group', 'id_bill', 'ID_accounting']) as $r) {
                $cap[trim((string) $r->id_group).'|'.trim((string) $r->id_bill)] = (string) $r->ID_accounting;
            }
        }

        $kq = [];
        foreach ($dong as $d) {
            if ($d['id_pthu'] === null) {
                continue;
            }
            $phieu = $cap[$d['ma_lop'].'|'.$d['id_pthu']] ?? $cap[$d['nhom_to'].'|'.$d['id_pthu']] ?? null;
            if ($phieu !== null) {
                $kq[TachDongTien::khoa($d)] = $phieu;
            }
        }

        return $kq;
    }

    /** @return array<string, string> khóa dòng => mã phiếu thi cũ */
    public static function cuThi(array $dong): array
    {
        $cap = [];
        foreach (array_chunk(array_values(array_filter(array_unique(array_column($dong, 'id_pthu')))), 500) as $lo) {
            foreach (DB::table('elo_student_accounting')->whereIn('id_bill', $lo)->get(['id_bill', 'id_subject', 'ID_accounting']) as $r) {
                $cap[trim((string) $r->id_bill).'|'.trim((string) $r->id_subject)] = (string) $r->ID_accounting;
            }
        }

        $kq = [];
        foreach ($dong as $d) {
            if ($d['id_pthu'] !== null && isset($cap[$d['id_pthu'].'|'.$d['ma_mh']])) {
                $kq[TachDongTien::khoa($d)] = $cap[$d['id_pthu'].'|'.$d['ma_mh']];
            }
        }

        return $kq;
    }

    /** Thi cấp 1: đơn vị + học kỳ đã có phiếu (cũ hoặc mới, không tính phiếu bổ sung). Trả về mô tả phiếu đã có, hoặc null. */
    public static function thiDaCoPhieu(string $maDonVi, int $donViId, string $nhhk): ?string
    {
        $moi = QuyetToan::query()->where('loai', LoaiQuyetToan::Thi->value)->where('don_vi_id', $donViId)
            ->where('nhhk', $nhhk)->whereNull('phieu_goc_id')->value('so_phieu');
        if ($moi) {
            return "phiếu {$moi}";
        }

        $cu = DB::table('elo_accounting')->where('ma_dvlk', $maDonVi)->where('id_nhhk', $nhhk)->value('ID_accounting');

        return $cu ? "phiếu {$cu} (hệ thống cũ)" : null;
    }
}
