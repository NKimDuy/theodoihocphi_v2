<?php

namespace App\Http\Controllers\DanhMuc;

use App\Enums\LoaiYeuCau;
use App\Enums\TrangThaiYeuCau;
use App\Enums\VaiTro;
use App\Exceptions\NghiepVuException;
use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\Lop;
use App\Models\User;
use App\Models\YeuCauDanhMuc;
use App\Services\DanhMuc\DanhMucService;
use App\Services\Xuat\BangXuat;
use App\Support\DinhDang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Kế toán đề nghị (sửa % lớp, sửa % thi, thêm lớp vào đơn vị) → admin duyệt (hệ thống áp đúng số đề nghị) hoặc từ chối (ghi lý do).
 */
class YeuCauController extends Controller
{
    use XuatDanhSach;

    public function __construct(private DanhMucService $danhMuc)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $trangThai = $request->query('trang_thai', $user->laAdmin() ? TrangThaiYeuCau::ChoXuLy->value : null);
        $q = YeuCauDanhMuc::query()->with(['donVi:id,ma,ten', 'nguoiGui:id,ho_ten', 'nguoiXuLy:id,ho_ten', 'quyetToan:id,so_phieu'])
            ->when($trangThai, fn ($q) => $q->where('trang_thai', $trangThai))
            ->when($request->filled('loai'), fn ($q) => $q->where('loai', $request->loai))
            ->latest('id');

        if ($xuat = $this->xuatNeuCan($request, 'yeu-cau', fn () => new BangXuat('Yêu cầu danh mục', [
            'id' => ['nhan' => 'Số', 'kieu' => 'so'], 'ngay' => ['nhan' => 'Ngày gửi', 'kieu' => 'ngay'], 'loai' => ['nhan' => 'Loại', 'rong' => 22],
            'doi_tuong' => ['nhan' => 'Đối tượng', 'rong' => 18], 'hien_tai' => ['nhan' => '% hiện tại', 'rong' => 10], 'de_nghi' => ['nhan' => '% đề nghị', 'rong' => 10],
            'ly_do' => ['nhan' => 'Lý do', 'rong' => 40], 'nguoi_gui' => ['nhan' => 'Người gửi', 'rong' => 18], 'trang_thai' => ['nhan' => 'Trạng thái', 'rong' => 12],
            'xu_ly' => ['nhan' => 'Ghi chú xử lý', 'rong' => 30],
        ], $q->get()->map(fn (YeuCauDanhMuc $y) => [
            'id' => $y->id, 'ngay' => $y->created_at->format('d/m/Y'), 'loai' => $y->loai->nhan(), 'doi_tuong' => $y->donVi->ma.($y->ma_lop ? ' / '.$y->ma_lop : ''),
            'hien_tai' => $y->ty_le_hien_tai === null ? '' : DinhDang::tyLe($y->ty_le_hien_tai), 'de_nghi' => DinhDang::tyLe($y->ty_le_de_nghi),
            'ly_do' => $y->ly_do, 'nguoi_gui' => $y->nguoiGui->ho_ten, 'trang_thai' => $y->trang_thai->nhan(), 'xu_ly' => $y->ghi_chu_xu_ly,
        ])->all(), [], 'Yêu cầu', false))) {
            return $xuat;
        }

        return view('danh-muc.yeu-cau.index', [
            'yeuCau' => $q->paginate(30)->withQueryString(),
            'trangThai' => $trangThai,
            'dem' => YeuCauDanhMuc::query()->selectRaw('trang_thai, count(*) so')->groupBy('trang_thai')->pluck('so', 'trang_thai'),
            'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten', 'ty_le_thi']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'loai' => ['required', Rule::enum(LoaiYeuCau::class)],
            'don_vi_id' => ['required', 'exists:don_vi,id'],
            'ma_lop' => ['nullable', 'string', 'max:20', 'required_unless:loai,sua_ty_le_thi'],
            'ty_le_de_nghi' => ['required', 'string', 'max:10'],
            'ly_do' => ['required', 'string', 'max:2000'],
            'quyet_toan_id' => ['nullable', 'exists:quyet_toan,id'],
        ], ['ma_lop.required_unless' => 'Chưa nhập mã lớp.', 'ly_do.required' => 'Phải ghi lý do đề nghị.']);

        $tyLe = DinhDang::thuDocTyLe($d['ty_le_de_nghi']);
        if ($tyLe === null || $tyLe > 10000) {
            throw ValidationException::withMessages(['ty_le_de_nghi' => '% đề nghị không hợp lệ (ví dụ 17 hoặc 17,5).']);
        }
        $loai = LoaiYeuCau::from($d['loai']);
        $donVi = DonVi::findOrFail($d['don_vi_id']);
        $maLop = $loai === LoaiYeuCau::SuaTyLeThi ? null : strtoupper(trim($d['ma_lop']));

        $hienTai = match ($loai) {
            LoaiYeuCau::SuaTyLeThi => $donVi->ty_le_thi,
            LoaiYeuCau::SuaTyLeLop => DonViLop::query()->where('don_vi_id', $donVi->id)->where('ma_lop', $maLop)->value('ty_le')
                ?? throw new NghiepVuException("Lớp {$maLop} chưa có trong danh sách của {$donVi->ma}. Hãy chọn loại \"Thêm lớp vào đơn vị\"."),
            LoaiYeuCau::ThemLop => null,
        };
        if ($loai === LoaiYeuCau::ThemLop) {
            if (! Lop::query()->where('ma_lop', $maLop)->exists()) {
                throw new NghiepVuException("Không có lớp {$maLop} trong danh mục lớp. Nhờ admin đồng bộ lớp từ API trước.");
            }
            if (DonViLop::query()->where('don_vi_id', $donVi->id)->where('ma_lop', $maLop)->exists()) {
                throw new NghiepVuException("Lớp {$maLop} đã có trong danh sách của {$donVi->ma}.");
            }
        }
        $trung = YeuCauDanhMuc::query()->where('trang_thai', TrangThaiYeuCau::ChoXuLy)->where('loai', $loai)
            ->where('don_vi_id', $donVi->id)->where('ma_lop', $maLop)->exists();
        if ($trung) {
            throw new NghiepVuException('Đã có một đề nghị giống vậy đang chờ admin xử lý.');
        }

        $yc = YeuCauDanhMuc::create([
            'loai' => $loai, 'don_vi_id' => $donVi->id, 'ma_lop' => $maLop, 'ty_le_hien_tai' => $hienTai, 'ty_le_de_nghi' => $tyLe,
            'ly_do' => $d['ly_do'], 'quyet_toan_id' => $d['quyet_toan_id'] ?? null, 'nguoi_gui_id' => $request->user()->id,
        ]);
        $this->baoTin(User::query()->where('vai_tro', VaiTro::Admin)->where('hoat_dong', true)->pluck('email')->all(),
            "Đề nghị #{$yc->id}: {$loai->nhan()} – {$donVi->ma}".($maLop ? " / {$maLop}" : ''),
            "{$request->user()->ho_ten} đề nghị ".DinhDang::tyLe($tyLe).". Lý do: {$yc->ly_do}");

        return back()->with('success', "Đã gửi đề nghị #{$yc->id} tới admin.");
    }

    public function duyet(Request $request, YeuCauDanhMuc $yeuCau): RedirectResponse
    {
        $ghiChu = $request->validate(['ghi_chu' => ['nullable', 'string', 'max:1000']])['ghi_chu'] ?? null;
        $this->danhMuc->duyetYeuCau($yeuCau, $request->user(), $ghiChu);
        $this->baoTin([$yeuCau->nguoiGui->email], "Đề nghị #{$yeuCau->id} đã được duyệt", 'Hệ thống đã cập nhật '.DinhDang::tyLe($yeuCau->ty_le_de_nghi).'. Nếu phiếu đang Nháp, hãy bấm "Tính lại".');

        return back()->with('success', "Đã duyệt đề nghị #{$yeuCau->id}, % đã được cập nhật.");
    }

    public function tuChoi(Request $request, YeuCauDanhMuc $yeuCau): RedirectResponse
    {
        $ghiChu = $request->validate(['ly_do' => ['required', 'string', 'max:1000']], ['ly_do.required' => 'Từ chối phải ghi lý do.'])['ly_do'];
        $this->danhMuc->tuChoiYeuCau($yeuCau, $request->user(), $ghiChu);
        $this->baoTin([$yeuCau->nguoiGui->email], "Đề nghị #{$yeuCau->id} bị từ chối", 'Lý do: '.$ghiChu);

        return back()->with('success', "Đã từ chối đề nghị #{$yeuCau->id}.");
    }

    /** Email báo tin ngắn; lỗi gửi mail không làm hỏng thao tác. */
    private function baoTin(array $nguoiNhan, string $tieuDe, string $noiDung): void
    {
        $nguoiNhan = array_values(array_filter($nguoiNhan));
        if ($nguoiNhan === []) {
            return;
        }
        try {
            Mail::raw($noiDung."\n\n".route('yeu-cau.index'), fn ($m) => $m->to($nguoiNhan)->subject('[Theo dõi học phí] '.$tieuDe));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
