<?php

namespace App\Http\Controllers\TraCuu;

use App\Enums\QuyenThem;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Services\OuApi\OuApiException;
use App\Services\TraCuu\TraCuuService;
use App\Services\Xuat\BangXuat;
use App\Services\Xuat\XuatExcel;
use App\Services\Xuat\XuatPdf;
use App\Support\KyHoc;
use App\Support\LuaChon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tra cứu đơn vị theo học kỳ: 3 tab (Lớp & SV · Đăng ký môn học · Doanh thu).
 * Đơn vị + học kỳ lấy từ thanh "Đang xem" (có thể ghi đè bằng ?don_vi_id=&nhhk= để mở link trực tiếp).
 */
class TraCuuController extends Controller
{
    public function __construct(private TraCuuService $tc)
    {
    }

    public function index(Request $request)
    {
        [$donVi, $nhhk] = $this->chon($request);
        $user = $request->user();
        $coDoanhThu = $user->coQuyen(QuyenThem::XemDoanhThu) || $user->laNoiBo();
        if ($donVi === null) {
            return view('tra-cuu.index', ['donVi' => null, 'nhhk' => $nhhk, 'coDoanhThu' => $coDoanhThu]);
        }

        try {
            $dong = $this->tc->dongHocPhi($donVi, $nhhk, $request->boolean('lam_moi'));
            $tkb = $this->tc->thoiKhoaBieu($donVi, $nhhk, $request->boolean('lam_moi'));
        } catch (OuApiException $e) {
            return view('tra-cuu.index', ['donVi' => $donVi, 'nhhk' => $nhhk, 'coDoanhThu' => $coDoanhThu, 'loiApi' => $e->getMessage()]);
        }

        return view('tra-cuu.index', [
            'donVi' => $donVi, 'nhhk' => $nhhk, 'coDoanhThu' => $coDoanhThu,
            'lop' => $this->tc->tongHopLop($donVi, $dong),
            'mon' => $this->tc->tongHopMon($tkb, $dong),
            'doanhThu' => $coDoanhThu ? $this->tc->doanhThu($donVi, $dong) : collect(),
            'tong' => [
                'so_sv' => $dong->pluck('ma_sv')->unique()->count(),
                'phai_thu' => $dong->sum('phai_thu'),
                'da_dong' => $dong->where('da_dong', true)->sum('phai_thu'),
                'so_mon' => $tkb->count(),
            ],
        ]);
    }

    /** Bấm vào một lớp: danh sách SV của lớp trong học kỳ + tình trạng đóng tiền. */
    public function lop(Request $request, string $maLop)
    {
        [$donVi, $nhhk] = $this->chon($request);
        abort_unless($this->tc->duocXemLop($request->user(), $maLop), 403, 'Lớp này không thuộc đơn vị của anh/chị.');
        $sv = $this->dsLop($donVi, $nhhk, $maLop);

        return view('tra-cuu.danh-sach', [
            'tieuDe' => 'Lớp '.$maLop, 'phu' => ($sv->first()['ten_lop'] ?? '').' · '.KyHoc::nhanNhhk($nhhk),
            'sv' => $sv, 'donVi' => $donVi, 'nhhk' => $nhhk, 'xuat' => ['bang' => 'ds-lop', 'ma_lop' => $maLop],
        ]);
    }

    /** Bấm vào một nhóm môn: danh sách SV của nhóm + tình trạng đóng tiền môn đó. */
    public function mon(Request $request)
    {
        [$donVi, $nhhk] = $this->chon($request);
        abort_if($donVi === null, 404);
        $d = $request->validate(['ma_mh' => ['required', 'string', 'max:20'], 'nhom_to' => ['required', 'string', 'max:30']]);
        $nhom = $this->tc->thoiKhoaBieu($donVi, $nhhk)->first(fn ($t) => ($t['MaMH'] ?? '') === $d['ma_mh'] && ($t['NhomTo'] ?? '') === $d['nhom_to']);
        abort_if($nhom === null, 404, 'Nhóm môn không thuộc thời khóa biểu của đơn vị.');
        $sv = $this->dsMon($donVi, $nhhk, $d['ma_mh'], $d['nhom_to']);

        return view('tra-cuu.danh-sach', [
            'tieuDe' => $d['ma_mh'].' – '.($nhom['TenMH'] ?? ''), 'phu' => 'Nhóm '.$d['nhom_to'].' · '.KyHoc::nhanNhhk($nhhk).' · '.($nhom['TENDNTGHOC'] ?? ''),
            'sv' => $sv, 'donVi' => $donVi, 'nhhk' => $nhhk, 'xuat' => ['bang' => 'ds-mon'] + $d,
        ]);
    }

    public function xuat(Request $request, string $bang, string $dinhDang): Response
    {
        [$donVi, $nhhk] = $this->chon($request);
        abort_if($donVi === null, 404);
        $dieuKien = [$donVi->ma.' – '.$donVi->ten, KyHoc::nhanNhhk($nhhk)];
        $cotSv = [
            'ma_sv' => ['nhan' => 'Mã số SV', 'rong' => 14], 'ho_lot' => ['nhan' => 'Họ lót', 'rong' => 20], 'ten' => ['nhan' => 'Tên', 'rong' => 9],
            'ngay_sinh' => ['nhan' => 'Ngày sinh', 'kieu' => 'ngay'], 'ma_lop' => ['nhan' => 'Lớp', 'rong' => 12], 'so_mon' => ['nhan' => 'Số môn', 'kieu' => 'so'],
            'phai_thu' => ['nhan' => 'Phải thu', 'kieu' => 'tien'], 'da_dong' => ['nhan' => 'Đã đóng', 'kieu' => 'tien'], 'tinh_trang' => ['nhan' => 'Tình trạng', 'rong' => 16],
        ];
        $nhanTt = fn ($c) => $c->map(fn ($r) => ['tinh_trang' => TraCuuService::nhanTinhTrang($r['tinh_trang'])[0]] + $r)->all();

        $b = match ($bang) {
            'lop' => new BangXuat('Danh sách lớp – sinh viên', [
                'ma_lop' => ['nhan' => 'Mã lớp', 'rong' => 14], 'ten_lop' => ['nhan' => 'Tên lớp', 'rong' => 46], 'so_sv' => ['nhan' => 'Số SV', 'kieu' => 'so'],
                'so_sv_da_dong' => ['nhan' => 'SV đã đóng', 'kieu' => 'so'], 'phai_thu' => ['nhan' => 'Phải thu', 'kieu' => 'tien'], 'da_dong' => ['nhan' => 'Đã đóng', 'kieu' => 'tien'],
            ], $this->tc->tongHopLop($donVi, $this->tc->dongHocPhi($donVi, $nhhk))->all(), $dieuKien),
            'mon' => new BangXuat('Kết quả đăng ký môn học', [
                'ma_mh' => ['nhan' => 'Mã môn', 'rong' => 11], 'ten_mh' => ['nhan' => 'Tên môn', 'rong' => 34], 'nhom_to' => ['nhan' => 'Nhóm', 'rong' => 10],
                'ma_lop' => ['nhan' => 'Lớp', 'rong' => 12], 'lich' => ['nhan' => 'Lịch học', 'rong' => 20], 'ngay_thi' => ['nhan' => 'Ngày thi', 'kieu' => 'ngay'],
                'si_so' => ['nhan' => 'Sĩ số', 'kieu' => 'so'], 'co_hoa_don' => ['nhan' => 'Có hóa đơn', 'kieu' => 'so'], 'da_dong' => ['nhan' => 'Đã đóng', 'kieu' => 'so'],
            ], $this->tc->tongHopMon($this->tc->thoiKhoaBieu($donVi, $nhhk), $this->tc->dongHocPhi($donVi, $nhhk))->all(), $dieuKien, 'Danh sách', false),
            'doanh-thu' => $this->bangDoanhThu($request, $donVi, $nhhk, $dieuKien),
            'ds-lop' => new BangXuat('Danh sách sinh viên lớp '.$request->query('ma_lop'), $cotSv,
                $nhanTt($this->dsLop($donVi, $nhhk, (string) $request->query('ma_lop'), true)), $dieuKien),
            'ds-mon' => new BangXuat('Danh sách sinh viên môn '.$request->query('ma_mh').' – nhóm '.$request->query('nhom_to'), $cotSv,
                $nhanTt($this->dsMon($donVi, $nhhk, (string) $request->query('ma_mh'), (string) $request->query('nhom_to'))), $dieuKien),
            default => abort(404),
        };
        $ten = 'tra-cuu-'.$bang.'-'.$donVi->ma.'-'.$nhhk;

        return $dinhDang === 'pdf' ? app(XuatPdf::class)->danhSach($b, $ten) : app(XuatExcel::class)->taiVe($ten, [$b]);
    }

    private function bangDoanhThu(Request $request, DonVi $donVi, string $nhhk, array $dieuKien): BangXuat
    {
        abort_unless($request->user()->laNoiBo() || $request->user()->coQuyen(QuyenThem::XemDoanhThu), 403);

        return new BangXuat('Doanh thu theo lớp tổ chức môn', [
            'ma_lop' => ['nhan' => 'Mã lớp', 'rong' => 14], 'ten_lop' => ['nhan' => 'Tên lớp', 'rong' => 44], 'so_sv' => ['nhan' => 'Số SV', 'kieu' => 'so'],
            'da_thu' => ['nhan' => 'Đã thu', 'kieu' => 'tien'], 'chua_thu' => ['nhan' => 'Chưa thu', 'kieu' => 'tien'], 'ty_le' => ['nhan' => 'Phần trăm', 'kieu' => 'ty_le'],
            'du_kien_chi' => ['nhan' => 'Dự kiến chi ĐVLK', 'kieu' => 'tien'],
        ], $this->tc->doanhThu($donVi, $this->tc->dongHocPhi($donVi, $nhhk))->all(), $dieuKien);
    }

    private function dsLop(?DonVi $donVi, string $nhhk, string $maLop, bool $kiemTra = false)
    {
        if ($kiemTra) {
            abort_unless($this->tc->duocXemLop(request()->user(), $maLop), 403);
        }
        $dong = $donVi ? $this->tc->dongHocPhi($donVi, $nhhk) : collect();

        return $this->tc->ghepTinhTrang(app(\App\Services\OuApi\OuApiClient::class)->danhSachSvTheoLopHk($nhhk, $maLop), $dong);
    }

    private function dsMon(DonVi $donVi, string $nhhk, string $maMh, string $nhomTo)
    {
        abort_unless($this->tc->thoiKhoaBieu($donVi, $nhhk)->contains(fn ($t) => ($t['MaMH'] ?? '') === $maMh && ($t['NhomTo'] ?? '') === $nhomTo), 404);

        return $this->tc->ghepTinhTrang(app(\App\Services\OuApi\OuApiClient::class)->danhSachSvNhomLop($nhhk, $maMh, $nhomTo), $this->tc->dongHocPhi($donVi, $nhhk), $maMh);
    }

    /** @return array{0: ?DonVi, 1: string} */
    private function chon(Request $request): array
    {
        $user = $request->user();
        if ($request->hasAny(['don_vi_id', 'nhhk'])) {
            LuaChon::ghi($request, $user, $request->query('don_vi_id'), $request->query('nhhk'));
        }
        $dx = LuaChon::hienTai($request, $user);
        view()->share('dangXem', $dx); // thanh "Đang xem" hiện đúng lựa chọn vừa đổi bằng ?don_vi_id=&nhhk=

        return [$dx['don_vi'], $dx['nhhk']];
    }
}
