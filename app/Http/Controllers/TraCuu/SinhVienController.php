<?php

namespace App\Http\Controllers\TraCuu;

use App\Http\Controllers\Controller;
use App\Models\QuyetToanChiTiet;
use App\Services\OuApi\OuApiClient;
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
 * Xem một sinh viên: thông tin, các hóa đơn học phí (mọi học kỳ), môn đăng ký trong học kỳ đang xem,
 * và dòng nào của SV đã vào phiếu quyết toán. ĐVLK chỉ xem được SV thuộc lớp của đơn vị mình.
 */
class SinhVienController extends Controller
{
    public function __construct(private OuApiClient $api, private TraCuuService $tc)
    {
    }

    public function tim(Request $request)
    {
        $mssv = strtoupper(trim((string) $request->query('mssv')));
        if ($mssv !== '') {
            if (! preg_match('/^[A-Z0-9]{4,20}$/', $mssv)) {
                return back()->with('error', 'MSSV chỉ gồm chữ và số.');
            }

            return redirect()->route('sinh-vien.show', $mssv);
        }

        return view('sinh-vien.tim', ['ganDay' => array_slice($request->session()->get('sv_gan_day', []), 0, 8)]);
    }

    public function show(Request $request, string $mssv)
    {
        $mssv = strtoupper($mssv);
        $nhhk = (string) $request->query('nhhk', LuaChon::hienTai($request, $request->user())['nhhk']);
        try {
            $ds = $this->api->thongTinSinhVien($mssv);
        } catch (OuApiException $e) {
            return view('sinh-vien.show', ['mssv' => $mssv, 'loiApi' => $e->getMessage()]);
        }
        $sv = $ds[0] ?? null;
        if ($sv === null) {
            return redirect()->route('sinh-vien.tim')->with('warning', "Không tìm thấy sinh viên {$mssv}.");
        }
        abort_unless($this->tc->duocXemLop($request->user(), $sv['MaLop'] ?? null), 403, 'Sinh viên này không thuộc lớp của đơn vị anh/chị.');

        $ganDay = collect($request->session()->get('sv_gan_day', []))->reject(fn ($x) => $x['mssv'] === $mssv)
            ->prepend(['mssv' => $mssv, 'ten' => trim(($sv['HoLotSV'] ?? '').' '.($sv['TenSV'] ?? ''))])->take(8)->values()->all();
        $request->session()->put('sv_gan_day', $ganDay);

        return view('sinh-vien.show', [
            'mssv' => $mssv, 'sv' => $sv, 'nhhk' => $nhhk,
            'hoaDon' => $this->hoaDon($mssv),
            'monDk' => $this->api->monHocSvDangKy($mssv, $nhhk),
            'daQuyetToan' => QuyetToanChiTiet::query()->with('quyetToan:id,so_phieu,trang_thai')->where('ma_sv', $mssv)
                ->whereHas('quyetToan', fn ($q) => $q->duocXemBoi($request->user()))->get()->groupBy('quyet_toan_id'),
        ]);
    }

    public function xuat(Request $request, string $mssv, string $dinhDang): Response
    {
        $mssv = strtoupper($mssv);
        $sv = $this->api->thongTinSinhVien($mssv)[0] ?? abort(404);
        abort_unless($this->tc->duocXemLop($request->user(), $sv['MaLop'] ?? null), 403);
        $dong = [];
        foreach ($this->hoaDon($mssv) as $hd) {
            foreach ($hd['mon'] as $m) {
                $dong[] = ['nhhk' => KyHoc::nhanNhhk($hd['nhhk']), 'so_gbhp' => $hd['so_gbhp'], 'ma_mh' => $m['ma_mh'], 'ten_mh' => $m['ten_mh'], 'nhom' => $m['nhom'],
                    'phai_thu' => $m['phai_thu'], 'tinh_trang' => $hd['da_dong'] ? 'Đã đóng' : 'Chưa đóng', 'ngay' => $hd['ngay_dong'] ? date('d/m/Y', strtotime($hd['ngay_dong'])) : ''];
            }
        }
        $b = new BangXuat('Học phí của sinh viên '.$mssv, [
            'nhhk' => ['nhan' => 'Học kỳ', 'rong' => 22], 'so_gbhp' => ['nhan' => 'Số GBHP', 'rong' => 12], 'ma_mh' => ['nhan' => 'Mã môn', 'rong' => 11],
            'ten_mh' => ['nhan' => 'Tên môn', 'rong' => 34], 'nhom' => ['nhan' => 'Nhóm', 'rong' => 10], 'phai_thu' => ['nhan' => 'Phải thu', 'kieu' => 'tien'],
            'tinh_trang' => ['nhan' => 'Tình trạng', 'rong' => 12], 'ngay' => ['nhan' => 'Ngày đóng', 'kieu' => 'ngay'],
        ], $dong, [trim(($sv['HoLotSV'] ?? '').' '.($sv['TenSV'] ?? '')).' · Lớp '.($sv['MaLop'] ?? '')]);

        return $dinhDang === 'pdf' ? app(XuatPdf::class)->danhSach($b, 'sv-'.$mssv) : app(XuatExcel::class)->taiVe('sv-'.$mssv, [$b]);
    }

    /** @return list<array{nhhk: string, so_gbhp: string, tong: int, da_dong: bool, ngay_dong: ?string, id_pthu: ?string, mon: list<array>}> */
    private function hoaDon(string $mssv): array
    {
        return collect($this->api->hoaDonHocPhiSv($mssv))->map(function ($hd) {
            $ngay = $hd['TTTChi']['NgayTChi'] ?? null;

            return [
                'nhhk' => (string) ($hd['NHHK'] ?? ''), 'so_gbhp' => (string) ($hd['SoGBHP'] ?? ''), 'tong' => (int) round((float) ($hd['TongTien'] ?? 0)),
                'da_dong' => ! empty($ngay), 'ngay_dong' => $ngay ?: null, 'id_pthu' => $hd['IDPThu'] ?? null,
                'mon' => collect($hd['DSMH'] ?? [])->map(fn ($m) => ['ma_mh' => $m['MaMH'] ?? '', 'ten_mh' => $m['TenMH'] ?? '', 'nhom' => $m['MaNH'] ?? '',
                    'phai_thu' => (int) round((float) ($m['PhaiThu'] ?? 0))])->all(),
            ];
        })->sortByDesc('nhhk')->values()->all();
    }
}
