<?php

namespace App\Http\Controllers\QuyetToan;

use App\Enums\LoaiQuyetToan;
use App\Enums\LyDoBiLoai;
use App\Http\Controllers\Controller;
use App\Models\CauHinh;
use App\Models\QuyetToan;
use App\Services\QuyetToan\PhienTinh;
use App\Services\Xuat\BangXuat;
use App\Services\Xuat\XuatExcel;
use App\Services\Xuat\XuatPdf;
use App\Support\KyHoc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xuất phiếu theo 4 mẫu của hệ thống cũ (bảng quyết toán học phí / thi, danh sách đóng học phí / dự thi)
 * và xuất kết quả tính (xem trước, đối chiếu).
 */
class XuatPhieuController extends Controller
{
    public function __construct(private XuatPdf $pdf, private XuatExcel $excel)
    {
    }

    public function phieu(Request $request, QuyetToan $phieu, string $mau, string $dinhDang): Response
    {
        Gate::authorize('view', $phieu);
        $laThi = $phieu->loai === LoaiQuyetToan::Thi;
        $tongHop = $phieu->tongHop()->orderBy('ma_lop')->orderBy('ma_mh')->get();
        $chiTiet = $phieu->chiTiet()->orderBy('ma_lop')->orderBy('ma_sv')->orderBy('ma_mh')->get();
        $ky = $phieu->nguoi_ky ?? CauHinh::nguoiKyHienTai();
        $ten = $phieu->so_phieu;

        if ($mau === 'khong-tinh') {
            $bang = $this->bangKhongTinh($phieu->biLoai()->get()->map(fn ($b) => ['ly_do' => $b->ly_do->nhan()] + $b->toArray())->all(), $laThi, 'Các dòng không tính – '.$phieu->so_phieu, $this->dieuKienPhieu($phieu));

            return $dinhDang === 'pdf' ? $this->pdf->danhSach($bang, $ten.'-khong-tinh') : $this->excel->taiVe($ten.'-khong-tinh', [$bang]);
        }

        if ($dinhDang === 'pdf') {
            if ($mau === 'quyet-toan') {
                return $this->pdf->moView('pdf.quyet-toan', ['phieu' => $phieu, 'tongHop' => $tongHop, 'nguoiKy' => $ky['quyet_toan']], $ten);
            }
            if ($laThi) {
                return $this->pdf->moView('pdf.danh-sach-thi', ['phieu' => $phieu, 'chiTiet' => $chiTiet, 'nguoiKy' => $ky['danh_sach']], $ten.'-danh-sach');
            }

            return $this->pdf->moView('pdf.danh-sach-hoc-phi', ['phieu' => $phieu, 'nhomLop' => $this->nhomTheoLop($chiTiet, $tongHop), 'nguoiKy' => $ky['danh_sach']], $ten.'-danh-sach');
        }

        // Excel
        $dieuKien = $this->dieuKienPhieu($phieu);
        $bangTongHop = new BangXuat(
            ($laThi ? 'BẢNG QUYẾT TOÁN CHI PHÍ TỔ CHỨC THI' : 'BẢNG QUYẾT TOÁN HỌC PHÍ')."\nHÌNH THỨC ".mb_strtoupper($phieu->he->nhanHinhThuc())."\nTẠI ".mb_strtoupper($phieu->ten_don_vi),
            [
                'ma' => ['nhan' => $laThi ? 'Mã môn học' : 'Mã lớp', 'rong' => 14],
                'ten' => ['nhan' => $laThi ? 'Tên môn học' : 'Tên lớp', 'rong' => 44],
                'so_sv' => ['nhan' => 'Số SV', 'kieu' => 'so'],
                'tong_tien' => ['nhan' => 'Tổng thu', 'kieu' => 'tien'],
                'ty_le' => ['nhan' => 'Phần trăm', 'kieu' => 'ty_le'],
                'tien_chi' => ['nhan' => 'Tổng chi cho ĐVLK', 'kieu' => 'tien'],
            ],
            $tongHop->map(fn ($t) => ['ma' => $t->ma_mh ?? $t->ma_lop, 'ten' => $t->ten_mh ?? $t->ten_lop, 'so_sv' => $t->so_sv, 'tong_tien' => $t->tong_tien, 'ty_le' => $t->ty_le, 'tien_chi' => $t->tien_chi])->all(),
            $dieuKien, 'Tổng hợp'
        );
        $bangChiTiet = $this->bangChiTiet($chiTiet->map(fn ($c) => $c->toArray() + ['ngay' => $c->ngay_dong?->format('d/m/Y')])->all(), $laThi, $laThi ? 'DANH SÁCH SINH VIÊN ĐĂNG KÝ DỰ THI' : 'DANH SÁCH ĐÓNG HỌC PHÍ', $dieuKien);

        if ($mau === 'danh-sach') {
            return $this->excel->taiVe($ten.'-danh-sach', [$bangChiTiet], ['dau_trang' => true, 'bang_chu' => $phieu->tong_tien_sv, 'nguoi_ky' => $ky['danh_sach']]);
        }

        $bangKhongTinh = $this->bangKhongTinh($phieu->biLoai()->get()->map(fn ($b) => ['ly_do' => $b->ly_do->nhan()] + $b->toArray())->all(), $laThi, 'CÁC DÒNG KHÔNG TÍNH', $dieuKien);
        $cacBang = [$bangTongHop, $bangChiTiet, $bangKhongTinh];
        if ($phieu->chiBoSung()->exists()) {
            $cacBang[] = new BangXuat('KHOẢN CHI BỔ SUNG', [
                'ngay' => ['nhan' => 'Ngày', 'kieu' => 'ngay'], 'nguoi' => ['nhan' => 'Người nhập'], 'ly_do' => ['nhan' => 'Lý do', 'rong' => 50], 'so_tien' => ['nhan' => 'Số tiền', 'kieu' => 'tien'],
            ], $phieu->chiBoSung()->with('nguoiTao')->get()->map(fn ($k) => ['ngay' => $k->created_at->format('d/m/Y'), 'nguoi' => $k->nguoiTao->ho_ten, 'ly_do' => $k->ly_do, 'so_tien' => $k->so_tien])->all(), $dieuKien, 'Chi bổ sung');
        }

        return $this->excel->taiVe($ten, $cacBang, ['dau_trang' => true, 'bang_chu' => $phieu->thuc_chi, 'dai_dien' => ['ĐẠI DIỆN TRƯỜNG ĐẠI HỌC MỞ TP.HCM', 'ĐẠI DIỆN '.mb_strtoupper($phieu->ten_don_vi)], 'nguoi_ky' => $ky['quyet_toan']]);
    }

    public function ketQuaTinh(Request $request, string $ma, string $dinhDang): Response
    {
        $phien = PhienTinh::lay($ma, $request->user());
        abort_unless($request->user()->xemDuocDonVi($phien->donViId) && $phien->ketQua, 404);
        $kq = $phien->ketQua;
        $laThi = $phien->loai === LoaiQuyetToan::Thi;
        $donVi = $phien->donVi();
        $dieuKien = [$donVi->ma.' – '.$donVi->ten, $laThi ? KyHoc::nhanNhhk($phien->nhhk) : 'Hệ '.$phien->he->value.' · Từ '.$phien->tu()->format('d/m/Y').' đến '.$phien->den()->format('d/m/Y')];
        $ten = ($phien->mucDich === PhienTinh::DOI_CHIEU ? 'doi-chieu-' : 'xem-truoc-').$donVi->ma.'-'.now()->format('Ymd-His');

        $bangTongHop = new BangXuat($phien->nhanMucDich().' – tổng hợp theo '.($laThi ? 'môn' : 'lớp'), [
            'ma' => ['nhan' => $laThi ? 'Mã môn' : 'Mã lớp', 'rong' => 14], 'ten' => ['nhan' => $laThi ? 'Tên môn' : 'Tên lớp', 'rong' => 44],
            'so_sv' => ['nhan' => 'Số SV', 'kieu' => 'so'], 'tong_tien' => ['nhan' => 'Tổng thu', 'kieu' => 'tien'],
            'ty_le' => ['nhan' => 'Phần trăm', 'kieu' => 'ty_le'], 'tien_chi' => ['nhan' => 'Tổng chi cho ĐVLK', 'kieu' => 'tien'],
        ], array_map(fn ($t) => ['ma' => $t['ma_mh'] ?? $t['ma_lop'], 'ten' => $t['ten_mh'] ?? $t['ten_lop']] + $t, $kq->tongHop), $dieuKien, 'Tổng hợp');
        $bangChiTiet = $this->bangChiTiet(array_map(fn ($d) => $d + ['ngay' => $d['ngay_dong'] ? substr($d['ngay_dong'], 8, 2).'/'.substr($d['ngay_dong'], 5, 2).'/'.substr($d['ngay_dong'], 0, 4) : ''], $kq->duocTinh), $laThi,
            $phien->mucDich === PhienTinh::DOI_CHIEU ? 'Các dòng chưa quyết toán' : 'Chi tiết sinh viên', $dieuKien);
        $bangKhongTinh = $this->bangKhongTinh(array_map(fn ($b) => ['ly_do' => LyDoBiLoai::from($b['ly_do'])->nhan()] + $b, $kq->biLoai), $laThi,
            $phien->mucDich === PhienTinh::DOI_CHIEU ? 'Các dòng đã quyết toán / không tính' : 'Các dòng không tính', $dieuKien);

        return $dinhDang === 'pdf'
            ? $this->pdf->moView('pdf.nhieu-bang', ['cacBang' => [$bangTongHop, $bangChiTiet, $bangKhongTinh]], $ten)
            : $this->excel->taiVe($ten, [$bangTongHop, $bangChiTiet, $bangKhongTinh]);
    }

    private function bangChiTiet(array $dong, bool $laThi, string $tieuDe, array $dieuKien): BangXuat
    {
        $cot = [
            'ma_sv' => ['nhan' => 'Mã số SV', 'rong' => 14], 'ho_lot' => ['nhan' => 'Họ lót', 'rong' => 20], 'ten' => ['nhan' => 'Tên', 'rong' => 10],
            ($laThi ? 'ten_lop_sv' : 'ma_lop') => ['nhan' => $laThi ? 'Tên lớp' : 'Lớp tổ chức môn', 'rong' => $laThi ? 34 : 14],
            'ma_mh' => ['nhan' => 'Mã môn', 'rong' => 11], 'ten_mh' => ['nhan' => 'Tên môn học', 'rong' => 30], 'nhom_to' => ['nhan' => 'Nhóm', 'rong' => 10],
            'phai_thu' => ['nhan' => 'Học phí', 'kieu' => 'tien'], 'ngay' => ['nhan' => 'Ngày đóng', 'kieu' => 'ngay'], 'so_ctu' => ['nhan' => 'Số chứng từ', 'rong' => 16],
        ];

        return new BangXuat($tieuDe, $cot, $dong, $dieuKien, 'Chi tiết');
    }

    private function bangKhongTinh(array $dong, bool $laThi, string $tieuDe, array $dieuKien): BangXuat
    {
        return new BangXuat($tieuDe, [
            'ly_do' => ['nhan' => 'Lý do', 'rong' => 26], 'chi_tiet_ly_do' => ['nhan' => 'Chi tiết', 'rong' => 34],
            'ma_sv' => ['nhan' => 'Mã số SV', 'rong' => 14], 'ho_ten' => ['nhan' => 'Họ tên', 'rong' => 24],
            ($laThi ? 'ma_dp_thi' : 'ma_lop') => ['nhan' => $laThi ? 'Nơi thi' : 'Lớp', 'rong' => 12],
            'ma_mh' => ['nhan' => 'Mã môn', 'rong' => 11], 'nhom_to' => ['nhan' => 'Nhóm', 'rong' => 10], 'phai_thu' => ['nhan' => 'Tiền', 'kieu' => 'tien'],
        ], $dong, $dieuKien, 'Không tính');
    }

    private function dieuKienPhieu(QuyetToan $phieu): array
    {
        return ['Số phiếu '.$phieu->so_phieu.' · '.$phieu->nhan_ky];
    }

    /** Danh sách đóng học phí theo lớp: mỗi SV mỗi phiếu thu một dòng (cộng các môn), như mẫu cũ. */
    private function nhomTheoLop($chiTiet, $tongHop): array
    {
        $ten = $tongHop->pluck('ten_lop', 'ma_lop');
        $nhom = [];
        foreach ($chiTiet as $c) {
            $k = $c->ma_sv.'|'.$c->id_invoice;
            $n = &$nhom[$c->ma_lop];
            $n ??= ['ten_lop' => $ten[$c->ma_lop] ?? $c->ma_lop, 'dong' => [], 'tong' => 0];
            $n['dong'][$k] ??= ['ma_sv' => $c->ma_sv, 'ho_lot' => $c->ho_lot, 'ten' => $c->ten, 'tien' => 0, 'ngay' => $c->ngay_dong?->format('d/m/Y'), 'noi_dung' => $c->ghi_chu_phieu_thu];
            $n['dong'][$k]['tien'] += $c->phai_thu;
            $n['tong'] += $c->phai_thu;
            unset($n);
        }
        foreach ($nhom as &$n) {
            $n['dong'] = array_values($n['dong']);
        }

        return $nhom;
    }
}
