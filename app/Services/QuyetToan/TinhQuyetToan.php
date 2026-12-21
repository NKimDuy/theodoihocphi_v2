<?php

namespace App\Services\QuyetToan;

use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Enums\LyDoBiLoai;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\Lop;

/**
 * Tính một phiếu từ dữ liệu API. KHÔNG ghi database: chỉ đọc danh mục và các bảng để kiểm tra trùng.
 *
 * Học phí (giữ cách tính cũ):
 *   - bỏ phiếu thu có số chứng từ bắt đầu "TX";
 *   - tiền của môn thuộc lớp TỔ CHỨC MÔN (DSMH.MaLop), tra trong danh sách lớp của đơn vị (don_vi_lop), đúng hệ;
 *   - tổng theo lớp × % của lớp, làm tròn một lần mỗi lớp.
 * Thi:
 *   - không bỏ "TX"; môn phải thi tại đúng đơn vị (DSMH.MaDP); % thi của đơn vị; tổng theo môn.
 *   - trùng với dữ liệu cũ hoặc phiếu của đơn vị khác thì CHẶN (cấp 2).
 */
class TinhQuyetToan
{
    /**
     * @param  list<int>  $phieuCungKy  phiếu gốc và các phiếu bổ sung của cùng kỳ: dòng đã nằm ở đây thì bỏ qua (không ghi bị loại)
     * @param  int|null  $phieuTinhLai  phiếu đang tính lại: dòng của chính phiếu này coi như chưa quyết toán
     */
    public function hocPhi(DonVi $donVi, He $he, array $hoaDon, array $phieuCungKy = [], ?int $phieuTinhLai = null): KetQuaTinh
    {
        $dong = TachDongTien::tach($hoaDon, LoaiQuyetToan::HocPhi);
        $moi = KiemTraTrung::moi($dong, LoaiQuyetToan::HocPhi);
        $cu = KiemTraTrung::cuHocPhi($dong);

        $danhSach = DonViLop::query()->where('don_vi_id', $donVi->id)->get(['ma_lop', 'ty_le'])->keyBy('ma_lop');
        $maLop = array_values(array_unique(array_filter(array_column($dong, 'ma_lop'))));
        $heLop = Lop::query()->whereIn('ma_lop', $maLop)->get(['ma_lop', 'ma_he', 'ten_lop'])->keyBy('ma_lop');
        $noiKhac = DonViLop::query()->whereIn('ma_lop', $maLop)->where('don_vi_id', '!=', $donVi->id)
            ->join('don_vi', 'don_vi.id', '=', 'don_vi_lop.don_vi_id')
            ->get(['don_vi_lop.ma_lop', 'don_vi.ma'])->groupBy('ma_lop')->map(fn ($g) => $g->pluck('ma')->all());

        $duocTinh = [];
        $biLoai = [];
        $daCo = 0;

        foreach ($dong as $d) {
            $khoa = TachDongTien::khoa($d);

            if (str_starts_with(strtoupper($d['so_ctu']), 'TX')) {
                $biLoai[] = $this->loai($d, LyDoBiLoai::ChungTuTx, 'Số chứng từ '.$d['so_ctu']);

                continue;
            }

            if (isset($moi[$khoa]) && $moi[$khoa]['quyet_toan_id'] !== $phieuTinhLai) {
                if (in_array($moi[$khoa]['quyet_toan_id'], $phieuCungKy, true)) {
                    $daCo++;

                    continue;
                }
                $biLoai[] = $this->loai($d, LyDoBiLoai::DaQuyetToan, 'Phiếu '.$moi[$khoa]['so_phieu'].' ('.$moi[$khoa]['ma_don_vi'].')');

                continue;
            }

            if (isset($cu[$khoa])) {
                $biLoai[] = $this->loai($d, LyDoBiLoai::DaQuyetToanHeThongCu, 'Phiếu cũ '.$cu[$khoa]);

                continue;
            }

            $phanCong = $danhSach->get($d['ma_lop']);
            if ($phanCong === null) {
                if (isset($noiKhac[$d['ma_lop']])) {
                    $biLoai[] = $this->loai($d, LyDoBiLoai::LopDonViKhac, 'Lớp '.$d['ma_lop'].' thuộc '.implode(', ', $noiKhac[$d['ma_lop']]));
                } else {
                    $biLoai[] = $this->loai($d, LyDoBiLoai::LopChuaCo, 'Lớp '.$d['ma_lop'].' chưa có trong danh sách của '.$donVi->ma);
                }

                continue;
            }

            $heCuaLop = $heLop->get($d['ma_lop'])?->ma_he;
            if ($heCuaLop !== null && $heCuaLop !== $he) {
                $biLoai[] = $this->loai($d, LyDoBiLoai::KhacHe, 'Lớp '.$d['ma_lop'].' thuộc hệ '.$heCuaLop->value);

                continue;
            }

            $duocTinh[] = $d + ['ty_le' => (int) $phanCong->ty_le];
        }

        $tongHop = [];
        foreach ($duocTinh as $d) {
            $th = &$tongHop[$d['ma_lop']];
            $th ??= ['ma_lop' => $d['ma_lop'], 'ten_lop' => $heLop->get($d['ma_lop'])?->ten_lop ?: $d['ten_lop_sv'], 'ma_mh' => null, 'ten_mh' => null, 'sv' => [], 'tong_tien' => 0, 'ty_le' => $d['ty_le']];
            $th['sv'][$d['ma_sv']] = true;
            $th['tong_tien'] += $d['phai_thu'];
            unset($th);
        }

        $canhBao = [];
        foreach ($tongHop as &$th) {
            $th['so_sv'] = count($th['sv']);
            unset($th['sv']);
            $th['tien_chi'] = KetQuaTinh::tienChi($th['tong_tien'], $th['ty_le']);
            if ($th['ty_le'] === 0) {
                $canhBao[] = "Lớp {$th['ma_lop']} đang 0%: SV đóng ".number_format($th['tong_tien'], 0, ',', '.').'đ nhưng không chia cho đơn vị. Nếu cần, gửi đề nghị sửa % trước khi tạo phiếu.';
            }
        }
        unset($th);
        ksort($tongHop);

        $chuaCo = array_unique(array_map(fn ($b) => $b['ma_lop'], array_filter($biLoai, fn ($b) => $b['ly_do'] === LyDoBiLoai::LopChuaCo->value)));
        if ($chuaCo !== []) {
            $canhBao[] = 'Có lớp chưa có trong danh sách của đơn vị: '.implode(', ', $chuaCo).'. Tiền của các lớp này chưa được tính; sau khi bổ sung lớp có thể làm phiếu bổ sung.';
        }

        return new KetQuaTinh($duocTinh, $biLoai, array_values($tongHop), $canhBao, $daCo);
    }

    public function thi(DonVi $donVi, array $hoaDon, array $phieuCungKy = [], ?int $phieuTinhLai = null): KetQuaTinh
    {
        $dong = TachDongTien::tach($hoaDon, LoaiQuyetToan::Thi);
        $moi = KiemTraTrung::moi($dong, LoaiQuyetToan::Thi);
        $cu = KiemTraTrung::cuThi($dong);
        $tyLe = (int) ($donVi->ty_le_thi ?? 0);

        $duocTinh = [];
        $biLoai = [];
        $trung = [];
        $daCo = 0;

        foreach ($dong as $d) {
            $khoa = TachDongTien::khoa($d);

            if ($d['ma_dp_thi'] !== $donVi->ma) {
                $biLoai[] = $this->loai($d, LyDoBiLoai::DonViKhac, 'Thi tại '.($d['ma_dp_thi'] ?: '(trống)'));

                continue;
            }

            if (isset($moi[$khoa]) && $moi[$khoa]['quyet_toan_id'] !== $phieuTinhLai) {
                if (in_array($moi[$khoa]['quyet_toan_id'], $phieuCungKy, true)) {
                    $daCo++;

                    continue;
                }
                $trung[] = $d + ['trung_voi' => 'Phiếu '.$moi[$khoa]['so_phieu'].' ('.$moi[$khoa]['ma_don_vi'].')'];

                continue;
            }

            if (isset($cu[$khoa])) {
                $trung[] = $d + ['trung_voi' => 'Phiếu cũ '.$cu[$khoa]];

                continue;
            }

            $duocTinh[] = $d + ['ty_le' => $tyLe];
        }

        $tongHop = [];
        foreach ($duocTinh as $d) {
            $th = &$tongHop[$d['ma_mh']];
            $th ??= ['ma_lop' => null, 'ten_lop' => null, 'ma_mh' => $d['ma_mh'], 'ten_mh' => $d['ten_mh'], 'sv' => [], 'tong_tien' => 0, 'ty_le' => $tyLe];
            $th['sv'][$d['ma_sv']] = true;
            $th['tong_tien'] += $d['phai_thu'];
            unset($th);
        }
        foreach ($tongHop as &$th) {
            $th['so_sv'] = count($th['sv']);
            unset($th['sv']);
            $th['tien_chi'] = KetQuaTinh::tienChi($th['tong_tien'], $th['ty_le']);
        }
        unset($th);
        ksort($tongHop);

        $canhBao = [];
        if ($donVi->ty_le_thi === null) {
            $canhBao[] = "Đơn vị {$donVi->ma} chưa có % thi (đang tính 0%). Nếu cần, gửi đề nghị sửa % trước khi tạo phiếu.";
        }

        return new KetQuaTinh($duocTinh, $biLoai, array_values($tongHop), $canhBao, $daCo, $trung);
    }

    private function loai(array $d, LyDoBiLoai $lyDo, string $chiTiet): array
    {
        return [
            'ly_do' => $lyDo->value,
            'chi_tiet_ly_do' => $chiTiet,
            'id_invoice' => $d['id_invoice'],
            'id_pthu' => $d['id_pthu'],
            'so_ctu' => $d['so_ctu'],
            'ma_sv' => $d['ma_sv'],
            'ho_ten' => trim($d['ho_lot'].' '.$d['ten']),
            'ma_mh' => $d['ma_mh'],
            'ten_mh' => $d['ten_mh'],
            'nhom_to' => $d['nhom_to'],
            'ma_lop' => $d['ma_lop'],
            'ma_dp_thi' => $d['ma_dp_thi'],
            'ngay_dong' => $d['ngay_dong'],
            'phai_thu' => $d['phai_thu'],
        ];
    }
}
