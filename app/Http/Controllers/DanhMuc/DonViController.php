<?php

namespace App\Http\Controllers\DanhMuc;

use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\LichSuTyLe;
use App\Services\DanhMuc\DanhMucService;
use App\Services\Xuat\BangXuat;
use App\Support\DinhDang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Danh mục đơn vị liên kết. Xem: kế toán + admin. Sửa / đồng bộ / thêm: chỉ admin (route đã chặn). */
class DonViController extends Controller
{
    use XuatDanhSach;

    public function __construct(private DanhMucService $danhMuc)
    {
    }

    public function index(Request $request)
    {
        $q = DonVi::query()
            ->withCount('danhSachLop')
            ->when($request->filled('tim'), fn ($q) => $q->where(fn ($w) => $w->where('ma', 'like', '%'.$request->tim.'%')->orWhere('ten', 'like', '%'.$request->tim.'%')))
            ->when($request->query('trang_thai') === 'con', fn ($q) => $q->where('con_quyet_toan', true))
            ->when($request->query('trang_thai') === 'ngung', fn ($q) => $q->where('con_quyet_toan', false))
            ->orderBy('ma');

        if ($xuat = $this->xuatNeuCan($request, 'don-vi', fn () => new BangXuat('Danh sách đơn vị liên kết', [
            'ma' => ['nhan' => 'Mã', 'rong' => 8], 'ten' => ['nhan' => 'Tên đơn vị', 'rong' => 46], 'so_lop' => ['nhan' => 'Số lớp', 'kieu' => 'so'],
            'ty_le_thi' => ['nhan' => '% thi', 'kieu' => 'ty_le'], 'trang_thai' => ['nhan' => 'Trạng thái', 'rong' => 14], 'nguon' => ['nhan' => 'Nguồn', 'rong' => 10],
        ], $q->get()->map(fn (DonVi $d) => ['ma' => $d->ma, 'ten' => $d->ten, 'so_lop' => $d->danh_sach_lop_count, 'ty_le_thi' => (int) $d->ty_le_thi,
            'trang_thai' => $d->con_quyet_toan ? 'Còn quyết toán' : 'Ngừng', 'nguon' => $d->nguon === 'api' ? 'API' : 'Admin thêm'])->all(),
            array_filter([$request->tim ? 'Tìm: '.$request->tim : null])))) {
            return $xuat;
        }

        return view('danh-muc.don-vi.index', [
            'donVi' => $q->paginate(50)->withQueryString(),
            'dem' => ['tat_ca' => DonVi::count(), 'con' => DonVi::where('con_quyet_toan', true)->count(), 'ngung' => DonVi::where('con_quyet_toan', false)->count()],
        ]);
    }

    public function show(Request $request, DonVi $donVi)
    {
        $lop = $donVi->danhSachLop()->with(['lop', 'saoChepTu'])->orderBy('ma_lop')
            ->when($request->filled('tim'), fn ($q) => $q->where('ma_lop', 'like', '%'.$request->tim.'%'))->get();

        if ($xuat = $this->xuatNeuCan($request, 'lop-'.$donVi->ma, fn () => new BangXuat('Danh sách lớp nhận tiền của đơn vị'."\n".$donVi->ma.' – '.$donVi->ten, [
            'ma_lop' => ['nhan' => 'Mã lớp', 'rong' => 14], 'ten_lop' => ['nhan' => 'Tên lớp', 'rong' => 46], 'he' => ['nhan' => 'Hệ', 'rong' => 6],
            'ty_le' => ['nhan' => 'Phần trăm', 'kieu' => 'ty_le'], 'hop_dong' => ['nhan' => 'Hợp đồng', 'rong' => 18], 'nguon' => ['nhan' => 'Nguồn', 'rong' => 14],
        ], $lop->map(fn ($pc) => ['ma_lop' => $pc->ma_lop, 'ten_lop' => $pc->lop?->ten_lop, 'he' => $pc->lop?->ma_he?->value, 'ty_le' => $pc->ty_le,
            'hop_dong' => trim($pc->so_hop_dong.' '.$pc->nam_hop_dong), 'nguon' => $pc->nguon->nhan()])->all()))) {
            return $xuat;
        }

        return view('danh-muc.don-vi.show', [
            'donVi' => $donVi,
            'lop' => $lop,
            'lichSu' => LichSuTyLe::query()->with('nguoi')->where('don_vi_id', $donVi->id)->latest('id')->limit(30)->get(),
            'cacDonVi' => DonVi::query()->where('id', '!=', $donVi->id)->orderBy('ma')->get(['id', 'ma', 'ten']),
        ]);
    }

    public function dongBo(): RedirectResponse
    {
        $kq = $this->danhMuc->dongBoDonVi();

        return back()->with('success', "Đã đồng bộ đơn vị từ API: thêm {$kq['them']}, đổi tên {$kq['cap_nhat']}.");
    }

    /** Admin thêm đơn vị mà API chưa có (nguon = admin_them). */
    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'ma' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9_]+$/', Rule::unique('don_vi', 'ma')],
            'ten' => ['required', 'string', 'max:255'],
        ], [], ['ma' => 'mã đơn vị', 'ten' => 'tên đơn vị']);
        $donVi = DonVi::create(['ma' => strtoupper($d['ma']), 'ten' => $d['ten'], 'nguon' => 'admin_them']);

        return redirect()->route('danh-muc.don-vi.show', $donVi)->with('success', "Đã thêm đơn vị {$donVi->ma}.");
    }

    public function update(Request $request, DonVi $donVi): RedirectResponse
    {
        $d = $request->validate([
            'con_quyet_toan' => ['required', 'boolean'],
            'ty_le_thi' => ['nullable', 'string', 'max:10'],
            'ly_do_ty_le' => ['nullable', 'string', 'max:1000'],
            'so_hop_dong_thi' => ['nullable', 'string', 'max:100'],
            'nam_hop_dong_thi' => ['nullable', 'string', 'max:10'],
            'ma_so_thue' => ['nullable', 'string', 'max:20'],
            'ngan_hang' => ['nullable', 'string', 'max:255'],
            'so_tai_khoan' => ['nullable', 'string', 'max:30'],
            'chu_tai_khoan' => ['nullable', 'string', 'max:255'],
            'ten' => [Rule::requiredIf($donVi->nguon === 'admin_them'), 'nullable', 'string', 'max:255'],
        ]);

        $tyLe = DinhDang::thuDocTyLe($d['ty_le_thi'] ?? null);
        if (($d['ty_le_thi'] ?? '') !== '' && $tyLe === null) {
            return back()->withErrors(['ty_le_thi' => '% thi không hợp lệ (ví dụ 5 hoặc 5,5).'])->withInput();
        }
        if ($tyLe !== null && $tyLe !== $donVi->ty_le_thi) {
            if (blank($d['ly_do_ty_le'] ?? null)) {
                return back()->withErrors(['ly_do_ty_le' => 'Đổi % thi phải ghi lý do.'])->withInput();
            }
            $this->danhMuc->suaTyLeThi($donVi, $tyLe, $request->user(), $d['ly_do_ty_le']);
        }

        $donVi->update([
            'con_quyet_toan' => (bool) $d['con_quyet_toan'],
            'so_hop_dong_thi' => $d['so_hop_dong_thi'] ?? null, 'nam_hop_dong_thi' => $d['nam_hop_dong_thi'] ?? null,
            'ma_so_thue' => $d['ma_so_thue'] ?? null, 'ngan_hang' => $d['ngan_hang'] ?? null,
            'so_tai_khoan' => $d['so_tai_khoan'] ?? null, 'chu_tai_khoan' => $d['chu_tai_khoan'] ?? null,
        ] + ($donVi->nguon === 'admin_them' ? ['ten' => $d['ten']] : []));

        return back()->with('success', 'Đã lưu thông tin đơn vị '.$donVi->ma.'.');
    }
}
