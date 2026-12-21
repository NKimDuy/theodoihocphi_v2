<?php

namespace App\Http\Controllers\QuyetToan;

use App\Enums\HanhDongQuyetToan;
use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Enums\TrangThaiQuyetToan;
use App\Exceptions\NghiepVuException;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\QuyetToan;
use App\Models\QuyetToanChiBoSung;
use App\Services\QuyetToan\PhienTinh;
use App\Services\QuyetToan\QuyetToanService;
use App\Support\DinhDang;
use App\Support\KyHoc;
use App\Support\LuaChon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

/** Danh sách phiếu (một trang chung cho mọi vai trò), xem phiếu, các nút chuyển trạng thái, khoản chi bổ sung. */
class QuyetToanController extends Controller
{
    public function __construct(private QuyetToanService $service)
    {
    }

    public function index(Request $request, string $loai): View
    {
        $loai = LoaiQuyetToan::tuDuongDan($loai);
        $user = $request->user();
        $dangXem = LuaChon::hienTai($request, $user);

        $query = QuyetToan::query()->with('donVi')->where('loai', $loai->value)->duocXemBoi($user);
        if (! $dangXem['tat_ca'] && $dangXem['don_vi']) {
            $query->where('don_vi_id', $dangXem['don_vi']->id);
        }
        if ($tt = $request->query('trang_thai')) {
            $query->where('trang_thai', $tt);
        }
        if ($loai === LoaiQuyetToan::HocPhi && ($nh = $request->query('nam_hoc'))) {
            $query->where('nam_hoc', $nh);
        }
        if ($loai === LoaiQuyetToan::Thi && ($hk = $request->query('nhhk'))) {
            $query->where('nhhk', $hk);
        }
        if ($tim = trim((string) $request->query('tim'))) {
            $query->where(fn ($q) => $q->where('so_phieu', 'like', "%{$tim}%")->orWhere('ten_don_vi', 'like', "%{$tim}%"));
        }

        $demTrangThai = (clone $query)->reorder()->selectRaw('trang_thai, count(*) as so, sum(tien_quyet_toan + tien_bo_sung) as tien')
            ->groupBy('trang_thai')->get()->keyBy(fn ($r) => $r->trang_thai instanceof TrangThaiQuyetToan ? $r->trang_thai->value : $r->trang_thai);
        $phieu = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('quyet-toan.index', compact('loai', 'phieu', 'demTrangThai', 'dangXem'));
    }

    public function create(Request $request, string $loai): View
    {
        Gate::authorize('create', QuyetToan::class);
        $loai = LoaiQuyetToan::tuDuongDan($loai);
        $dangXem = LuaChon::hienTai($request, $request->user());
        $donVi = DonVi::query()->where('con_quyet_toan', true)->orderBy('ma')->get();
        [$namHoc, $dot] = KyHoc::dotChuaNgay(now()->toImmutable()->subMonths(4));

        return view('quyet-toan.create', compact('loai', 'donVi', 'dangXem', 'namHoc', 'dot'));
    }

    /** Bước 1 khi tạo phiếu: kiểm tra điều kiện, mở phiên tính, sang trang lấy dữ liệu có tiến độ. */
    public function chuanBi(Request $request, string $loai): RedirectResponse
    {
        Gate::authorize('create', QuyetToan::class);
        $loai = LoaiQuyetToan::tuDuongDan($loai);
        $duLieu = $request->validate([
            'don_vi_id' => ['required', 'integer', 'exists:don_vi,id'],
            'he' => [$loai === LoaiQuyetToan::HocPhi ? 'required' : 'nullable', 'in:TX,VL'],
            'nam_hoc' => [$loai === LoaiQuyetToan::HocPhi ? 'required' : 'nullable', 'regex:/^\d{4}-\d{4}$/'],
            'dot' => [$loai === LoaiQuyetToan::HocPhi ? 'required' : 'nullable', 'integer', 'between:1,3'],
            'nhhk' => [$loai === LoaiQuyetToan::Thi ? 'required' : 'nullable', 'regex:/^\d{4}[123]$/'],
        ], [], ['don_vi_id' => 'đơn vị', 'he' => 'hệ', 'nam_hoc' => 'năm học', 'dot' => 'đợt', 'nhhk' => 'học kỳ']);

        $donVi = DonVi::findOrFail($duLieu['don_vi_id']);
        $he = $loai === LoaiQuyetToan::HocPhi ? He::from($duLieu['he']) : He::TrucTuyen;

        try {
            [$tu, $den] = $loai === LoaiQuyetToan::HocPhi ? KyHoc::khoangNgayDot($duLieu['nam_hoc'], (int) $duLieu['dot']) : [null, null];
            $this->service->kiemTraTaoPhieuThuong($loai, $donVi, $he, $duLieu['nam_hoc'] ?? null, isset($duLieu['dot']) ? (int) $duLieu['dot'] : null, $duLieu['nhhk'] ?? null);
        } catch (NghiepVuException|InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $phien = PhienTinh::tao(PhienTinh::TAO, $loai, $donVi, $he, $duLieu['nam_hoc'] ?? null, isset($duLieu['dot']) ? (int) $duLieu['dot'] : null, $tu, $den, $duLieu['nhhk'] ?? null, null, $request->user());

        return redirect()->route('tinh.tai', $phien->ma);
    }

    public function show(Request $request, QuyetToan $phieu): View
    {
        Gate::authorize('view', $phieu);
        $phieu->load(['donVi', 'nguoiTao', 'phieuGoc', 'phieuBoSung', 'lichSu.nguoiThucHien', 'chiBoSung.nguoiTao']);
        $tongHop = $phieu->tongHop()->orderBy('ma_lop')->orderBy('ma_mh')->get();
        $chiTiet = $phieu->chiTiet()->orderBy('ma_lop')->orderBy('ma_sv')->orderBy('ma_mh')->get();
        $biLoai = $phieu->biLoai()->orderBy('ly_do')->orderBy('ma_sv')->get();
        $khoanDaXoa = $request->user()->laAdmin() ? $phieu->chiBoSung()->onlyTrashed()->get() : collect();

        return view('quyet-toan.show', compact('phieu', 'tongHop', 'chiTiet', 'biLoai', 'khoanDaXoa'));
    }

    public function hanhDong(Request $request, QuyetToan $phieu): RedirectResponse
    {
        $hd = HanhDongQuyetToan::tryFrom((string) $request->input('hanh_dong'));
        abort_if($hd === null || $hd->denTrangThai() === null, 404);
        Gate::authorize('hanhDong', [$phieu, $hd]);

        $them = [];
        if ($hd === HanhDongQuyetToan::XacNhanChi) {
            $them['ngay_chi'] = $request->validate(['ngay_chi' => ['required', 'date', 'before_or_equal:today']], [], ['ngay_chi' => 'ngày chi'])['ngay_chi'];
        }

        try {
            $this->service->chuyen($phieu, $hd, $request->user(), $request->input('ly_do'), $them);
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Sau khi ĐVLK yêu cầu điều chỉnh, phiếu về Nháp nên ĐVLK không xem được nữa → đưa về danh sách thay vì báo lỗi 403.
        if ($request->user()->cannot('view', $phieu->refresh())) {
            return redirect()->route('quyet-toan.index', $phieu->loai->duongDan())->with('success', $hd->nhan().': xong. Phiếu đã chuyển về Trường.');
        }

        return back()->with('success', $hd->nhan().': xong.');
    }

    public function xoa(QuyetToan $phieu): RedirectResponse
    {
        Gate::authorize('quanLy', $phieu);
        try {
            $this->service->xoa($phieu);
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('quyet-toan.index', $phieu->loai->duongDan())->with('success', "Đã xóa phiếu nháp {$phieu->so_phieu}. Các dòng tiền của phiếu đã được nhả ra.");
    }

    public function ghiChu(Request $request, QuyetToan $phieu): RedirectResponse
    {
        Gate::authorize('quanLy', $phieu);
        $ghiChu = $request->validate(['ghi_chu' => ['nullable', 'string', 'max:2000']])['ghi_chu'] ?? null;
        $this->service->suaGhiChu($phieu, $ghiChu, $request->user());

        return back()->with('success', 'Đã lưu ghi chú.');
    }

    public function tinhLai(Request $request, QuyetToan $phieu): RedirectResponse
    {
        Gate::authorize('quanLy', $phieu);
        if ($phieu->trang_thai !== TrangThaiQuyetToan::Nhap) {
            return back()->with('error', 'Chỉ tính lại được phiếu Nháp.');
        }
        $phien = PhienTinh::tao(PhienTinh::TINH_LAI, $phieu->loai, $phieu->donVi, $phieu->he, $phieu->nam_hoc, $phieu->dot,
            $phieu->tu_ngay?->toImmutable(), $phieu->den_ngay?->toImmutable(), $phieu->nhhk, $phieu, $request->user());

        return redirect()->route('tinh.tai', $phien->ma);
    }

    public function boSung(Request $request, QuyetToan $phieu): RedirectResponse
    {
        Gate::authorize('quanLy', $phieu);
        try {
            $this->service->kiemTraTaoPhieuBoSung($phieu);
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }
        $phien = PhienTinh::tao(PhienTinh::BO_SUNG, $phieu->loai, $phieu->donVi, $phieu->he, $phieu->nam_hoc, $phieu->dot,
            $phieu->tu_ngay?->toImmutable(), $phieu->den_ngay?->toImmutable(), $phieu->nhhk, $phieu, $request->user());

        return redirect()->route('tinh.tai', $phien->ma);
    }

    // ---------------------------------------------------------------- Khoản chi bổ sung

    public function themKhoan(Request $request, QuyetToan $phieu): RedirectResponse
    {
        Gate::authorize('hanhDong', [$phieu, HanhDongQuyetToan::ThemKhoan]);
        [$soTien, $lyDo] = $this->docKhoan($request);
        try {
            $this->service->themKhoan($phieu, $soTien, $lyDo, $request->user());
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã thêm khoản chi bổ sung.');
    }

    public function suaKhoan(Request $request, QuyetToan $phieu, QuyetToanChiBoSung $khoan): RedirectResponse
    {
        abort_unless($khoan->quyet_toan_id === $phieu->id, 404);
        Gate::authorize('hanhDong', [$phieu, HanhDongQuyetToan::SuaKhoan]);
        [$soTien, $lyDo] = $this->docKhoan($request);
        try {
            $this->service->suaKhoan($khoan, $soTien, $lyDo, (string) $request->input('ly_do_sua'), $request->user());
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã sửa khoản chi bổ sung.');
    }

    public function xoaKhoan(Request $request, QuyetToan $phieu, QuyetToanChiBoSung $khoan): RedirectResponse
    {
        abort_unless($khoan->quyet_toan_id === $phieu->id, 404);
        Gate::authorize('hanhDong', [$phieu, HanhDongQuyetToan::XoaKhoan]);
        try {
            $this->service->xoaKhoan($khoan, (string) $request->input('ly_do'), $request->user());
        } catch (NghiepVuException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã xóa khoản chi bổ sung (vẫn lưu để tra lại).');
    }

    /** @return array{0: int, 1: string} */
    private function docKhoan(Request $request): array
    {
        $request->validate(['so_tien' => ['required', 'string', 'max:20'], 'ly_do_khoan' => ['required', 'string', 'max:1000']], [], ['so_tien' => 'số tiền', 'ly_do_khoan' => 'lý do']);
        $chuoi = trim((string) $request->input('so_tien'));
        $am = str_starts_with($chuoi, '-');
        try {
            $so = DinhDang::docTien(ltrim($chuoi, '-'));
        } catch (InvalidArgumentException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['so_tien' => 'Số tiền không hợp lệ.']);
        }

        return [($am ? -1 : 1) * (int) $so, trim((string) $request->input('ly_do_khoan'))];
    }
}
