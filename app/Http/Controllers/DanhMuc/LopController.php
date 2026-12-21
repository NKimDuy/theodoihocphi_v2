<?php

namespace App\Http\Controllers\DanhMuc;

use App\Enums\NguonTyLe;
use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\LichSuTyLe;
use App\Models\Lop;
use App\Models\QuyetToanTongHop;
use App\Services\DanhMuc\DanhMucService;
use App\Services\Xuat\BangXuat;
use App\Support\DinhDang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lớp (từ API) và phân công lớp cho đơn vị nhận tiền (don_vi_lop – chỉ người quyết định).
 * Bộ lọc "chưa có đơn vị nhận tiền" = lớp trong bảng lop nhưng chưa nằm trong danh sách của đơn vị nào.
 */
class LopController extends Controller
{
    use XuatDanhSach;

    public function __construct(private DanhMucService $danhMuc)
    {
    }

    public function index(Request $request)
    {
        $chuaCo = $request->query('loc') === 'chua_co';
        $q = ($chuaCo ? $this->danhMuc->lopChuaPhanCong() : Lop::query()->orderBy('ma_lop'))
            ->withCount('phanCong')
            ->with('phanCong.donVi:id,ma')
            ->when($request->query('loc') === 'nhieu_don_vi', fn ($q) => $q->has('phanCong', '>', 1))
            ->when($request->filled('ma_dp'), fn ($q) => $q->where('ma_dp', $request->ma_dp))
            ->when($request->filled('he'), fn ($q) => $q->where('ma_he', $request->he))
            ->when($request->filled('tim'), fn ($q) => $q->where(fn ($w) => $w->where('ma_lop', 'like', '%'.$request->tim.'%')->orWhere('ten_lop', 'like', '%'.$request->tim.'%')));

        if ($xuat = $this->xuatNeuCan($request, $chuaCo ? 'lop-chua-co-don-vi' : 'lop', fn () => new BangXuat($chuaCo ? 'Lớp chưa có đơn vị nhận tiền' : 'Danh sách lớp', [
            'ma_lop' => ['nhan' => 'Mã lớp', 'rong' => 14], 'ten_lop' => ['nhan' => 'Tên lớp', 'rong' => 46], 'he' => ['nhan' => 'Hệ', 'rong' => 6],
            'nien_khoa' => ['nhan' => 'Niên khóa', 'rong' => 12], 'ma_dp' => ['nhan' => 'ĐV theo API', 'rong' => 10], 'nhan_tien' => ['nhan' => 'Đơn vị nhận tiền (%)', 'rong' => 30],
        ], $q->get()->map(fn (Lop $l) => ['ma_lop' => $l->ma_lop, 'ten_lop' => $l->ten_lop, 'he' => $l->ma_he?->value, 'nien_khoa' => $l->nien_khoa, 'ma_dp' => $l->ma_dp,
            'nhan_tien' => $l->phanCong->map(fn ($pc) => $pc->donVi->ma.' '.DinhDang::tyLe($pc->ty_le))->join(', ')])->all()))) {
            return $xuat;
        }

        return view('danh-muc.lop.index', [
            'lop' => $q->paginate(50)->withQueryString(),
            'chuaCo' => $chuaCo,
            'soChuaCo' => $this->danhMuc->lopChuaPhanCong()->count(),
            'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten', 'con_quyet_toan']),
            'cacMaDp' => Lop::query()->whereNotNull('ma_dp')->distinct()->orderBy('ma_dp')->pluck('ma_dp'),
        ]);
    }

    public function show(string $maLop)
    {
        $lop = Lop::query()->where('ma_lop', $maLop)->with(['phanCong.donVi', 'phanCong.saoChepTu'])->firstOrFail();

        return view('danh-muc.lop.show', [
            'lop' => $lop,
            'lichSu' => LichSuTyLe::query()->with(['nguoi', 'donVi'])->where('ma_lop', $maLop)->latest('id')->get(),
            'phieu' => QuyetToanTongHop::query()->with('quyetToan:id,so_phieu,trang_thai,don_vi_id')->where('ma_lop', $maLop)->latest('id')->limit(20)->get(),
            'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten']),
        ]);
    }

    public function dongBo(): RedirectResponse
    {
        $kq = $this->danhMuc->dongBoLop();

        return back()->with('success', "Đã đồng bộ lớp từ API: thêm {$kq['them']}, cập nhật {$kq['cap_nhat']}. Còn {$kq['chua_phan_cong']} lớp chưa có đơn vị nhận tiền.");
    }

    /** Chọn nhiều lớp → một đơn vị → một %. */
    public function gan(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'ma_lop' => ['required', 'array', 'min:1'], 'ma_lop.*' => ['string', 'max:20'],
            'don_vi_id' => ['required', 'exists:don_vi,id'], 'ty_le' => ['required', 'string'], 'ly_do' => ['nullable', 'string', 'max:1000'],
        ], ['ma_lop.required' => 'Chưa chọn lớp nào.']);
        $tyLe = $this->tyLe($d['ty_le']);
        $so = $this->danhMuc->ganLop(DonVi::findOrFail($d['don_vi_id']), $d['ma_lop'], $tyLe, $request->user(), lyDo: $d['ly_do'] ?? null);
        $boQua = count(array_unique($d['ma_lop'])) - $so;

        return back()->with('success', "Đã gán {$so} lớp với ".DinhDang::tyLe($tyLe).'.'.($boQua ? " Bỏ qua {$boQua} lớp đã có trong đơn vị này." : ''));
    }

    public function saoChep(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'tu_don_vi_id' => ['required', 'exists:don_vi,id'], 'den_don_vi_id' => ['required', 'exists:don_vi,id', 'different:tu_don_vi_id'],
            'ma_lop' => ['required', 'array', 'min:1'], 'ma_lop.*' => ['string', 'max:20'],
        ], ['den_don_vi_id.different' => 'Đơn vị nhận phải khác đơn vị nguồn.', 'ma_lop.required' => 'Chưa chọn lớp nào.']);
        $den = DonVi::findOrFail($d['den_don_vi_id']);
        $so = $this->danhMuc->saoChepLop(DonVi::findOrFail($d['tu_don_vi_id']), $den, $d['ma_lop'], $request->user());

        return back()->with('success', "Đã sao chép {$so} lớp sang {$den->ma} (giữ nguyên %). Lớp vẫn còn ở đơn vị cũ.");
    }

    public function suaPhanCong(Request $request, DonViLop $phanCong): RedirectResponse
    {
        $d = $request->validate([
            'ty_le' => ['required', 'string'], 'so_hop_dong' => ['nullable', 'string', 'max:100'], 'nam_hop_dong' => ['nullable', 'string', 'max:10'],
            'ly_do' => ['required', 'string', 'max:1000'],
        ], ['ly_do.required' => 'Sửa phân công phải ghi lý do.']);
        $this->danhMuc->suaPhanCong($phanCong, $this->tyLe($d['ty_le']), $d['so_hop_dong'] ?? null, $d['nam_hop_dong'] ?? null, $request->user(), $d['ly_do']);

        return back()->with('success', "Đã lưu lớp {$phanCong->ma_lop} của {$phanCong->donVi->ma}.");
    }

    /** Gỡ lớp khỏi danh sách đơn vị (phiếu cũ không đổi vì phiếu đã lưu số liệu riêng). */
    public function xoaPhanCong(Request $request, DonViLop $phanCong): RedirectResponse
    {
        $lyDo = $request->validate(['ly_do' => ['required', 'string', 'max:1000']], ['ly_do.required' => 'Gỡ lớp phải ghi lý do.'])['ly_do'];
        DB::transaction(function () use ($phanCong, $request, $lyDo) {
            LichSuTyLe::create([
                'loai' => 'lop', 'don_vi_id' => $phanCong->don_vi_id, 'ma_lop' => $phanCong->ma_lop, 'ty_le_cu' => $phanCong->ty_le, 'ty_le_moi' => 0,
                'nguon' => NguonTyLe::AdminTuSua, 'ly_do' => 'Gỡ lớp khỏi đơn vị: '.$lyDo, 'nguoi_id' => $request->user()->id,
            ]);
            $phanCong->delete();
        });

        return back()->with('success', "Đã gỡ lớp {$phanCong->ma_lop} khỏi đơn vị.");
    }

    private function tyLe(string $giaTri): int
    {
        $tyLe = DinhDang::thuDocTyLe($giaTri);
        if ($tyLe === null || $tyLe > 10000) {
            throw ValidationException::withMessages(['ty_le' => 'Phần trăm không hợp lệ (ví dụ 17 hoặc 17,5).']);
        }

        return $tyLe;
    }
}
