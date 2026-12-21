<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChucDanh;
use App\Enums\QuyenThem;
use App\Enums\VaiTro;
use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\LichSuNguoiDung;
use App\Models\NhatKyDangNhap;
use App\Models\User;
use App\Models\UserQuyenThem;
use App\Services\Xuat\BangXuat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Quản lý người dùng: vai trò, chức danh (chỉ ĐVLK), đơn vị (chỉ ĐVLK), quyền thêm, khóa/mở,
 * gửi link đặt lại mật khẩu, đăng nhập thay. Mọi thay đổi ghi lich_su_nguoi_dung (cũ → mới).
 */
class NguoiDungController extends Controller
{
    use XuatDanhSach;

    private const KHOA_THAY = 'dang_dang_nhap_thay';

    public function index(Request $request)
    {
        $q = User::query()->with(['donVi:id,ma', 'quyenThem'])
            ->when($request->filled('vai_tro'), fn ($q) => $q->where('vai_tro', $request->vai_tro))
            ->when($request->filled('don_vi_id'), fn ($q) => $q->whereHas('donVi', fn ($w) => $w->where('don_vi.id', $request->don_vi_id)))
            ->when($request->query('trang_thai') === 'khoa', fn ($q) => $q->where('hoat_dong', false))
            ->when($request->query('trang_thai') === 'chua_dang_nhap', fn ($q) => $q->whereNull('dang_nhap_luc'))
            ->when($request->filled('tim'), fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', '%'.$request->tim.'%')->orWhere('ho_ten', 'like', '%'.$request->tim.'%')))
            ->orderBy('vai_tro')->orderBy('ho_ten');

        if ($xuat = $this->xuatNeuCan($request, 'nguoi-dung', fn () => new BangXuat('Danh sách người dùng', [
            'ho_ten' => ['nhan' => 'Họ tên', 'rong' => 24], 'email' => ['nhan' => 'Email', 'rong' => 30], 'vai_tro' => ['nhan' => 'Vai trò', 'rong' => 14],
            'chuc_danh' => ['nhan' => 'Chức danh', 'rong' => 18], 'don_vi' => ['nhan' => 'Đơn vị', 'rong' => 18], 'quyen' => ['nhan' => 'Quyền thêm', 'rong' => 24],
            'trang_thai' => ['nhan' => 'Trạng thái', 'rong' => 10], 'dang_nhap' => ['nhan' => 'Đăng nhập gần nhất', 'rong' => 18],
        ], $q->get()->map(fn (User $u) => [
            'ho_ten' => $u->ho_ten, 'email' => $u->email, 'vai_tro' => $u->vai_tro->nhan(), 'chuc_danh' => $u->chuc_danh?->nhan(),
            'don_vi' => $u->donVi->pluck('ma')->join(', '), 'quyen' => $u->quyenThem->map(fn ($x) => QuyenThem::from($x->quyen)->nhan())->join(', '),
            'trang_thai' => $u->hoat_dong ? 'Hoạt động' : 'Khóa', 'dang_nhap' => $u->dang_nhap_luc?->format('d/m/Y H:i'),
        ])->all(), [], 'Người dùng', false))) {
            return $xuat;
        }

        return view('admin.nguoi-dung.index', [
            'nguoiDung' => $q->paginate(50)->withQueryString(),
            'dem' => User::query()->selectRaw('vai_tro, count(*) so')->groupBy('vai_tro')->pluck('so', 'vai_tro'),
            'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten']),
        ]);
    }

    public function create()
    {
        return view('admin.nguoi-dung.form', ['nd' => new User(['vai_tro' => VaiTro::Dvlk, 'hoat_dong' => true]), 'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->kiemTra($request);
        $nd = DB::transaction(function () use ($d, $request) {
            $nd = User::create(['email' => $d['email'], 'ho_ten' => $d['ho_ten'], 'dien_thoai' => $d['dien_thoai'] ?? null,
                'vai_tro' => $d['vai_tro'], 'chuc_danh' => $d['chuc_danh'] ?? null, 'hoat_dong' => true, 'password' => null]);
            $this->ganQuanHe($nd, $d);
            $this->ghi($nd, 'tao', ['moi' => $this->anh($nd)], $request->user());

            return $nd;
        });
        if ($request->boolean('gui_link')) {
            Password::sendResetLink(['email' => $nd->email]);
        }

        return redirect()->route('admin.nguoi-dung.edit', $nd)->with('success', "Đã tạo tài khoản {$nd->email}.".($request->boolean('gui_link') ? ' Đã gửi link đặt mật khẩu.' : ''));
    }

    public function edit(User $nguoiDung)
    {
        return view('admin.nguoi-dung.form', [
            'nd' => $nguoiDung->load(['donVi', 'quyenThem']),
            'cacDonVi' => DonVi::query()->orderBy('ma')->get(['id', 'ma', 'ten']),
            'lichSu' => LichSuNguoiDung::query()->with('nguoiThucHien:id,ho_ten')->where('user_id', $nguoiDung->id)->latest('id')->limit(30)->get(),
            'dangNhap' => NhatKyDangNhap::query()->where('user_id', $nguoiDung->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(Request $request, User $nguoiDung): RedirectResponse
    {
        $d = $this->kiemTra($request, $nguoiDung);
        if ($nguoiDung->is($request->user()) && $d['vai_tro'] !== VaiTro::Admin->value) {
            return back()->with('error', 'Không thể tự bỏ vai trò admin của chính mình.');
        }
        DB::transaction(function () use ($nguoiDung, $d, $request) {
            $cu = $this->anh($nguoiDung->load(['donVi', 'quyenThem']));
            $nguoiDung->update(['email' => $d['email'], 'ho_ten' => $d['ho_ten'], 'dien_thoai' => $d['dien_thoai'] ?? null,
                'vai_tro' => $d['vai_tro'], 'chuc_danh' => $d['vai_tro'] === VaiTro::Dvlk->value ? ($d['chuc_danh'] ?? null) : null]);
            $this->ganQuanHe($nguoiDung, $d);
            $moi = $this->anh($nguoiDung->fresh(['donVi', 'quyenThem']));
            if ($cu !== $moi) {
                $this->ghi($nguoiDung, 'sua', ['cu' => array_diff_assoc($cu, $moi), 'moi' => array_diff_assoc($moi, $cu)], $request->user());
            }
        });

        return back()->with('success', 'Đã lưu.');
    }

    public function khoa(Request $request, User $nguoiDung): RedirectResponse
    {
        abort_if($nguoiDung->is($request->user()), 422, 'Không thể tự khóa chính mình.');
        $nguoiDung->update(['hoat_dong' => ! $nguoiDung->hoat_dong]);
        if (! $nguoiDung->hoat_dong) {
            DB::table('sessions')->where('user_id', $nguoiDung->id)->delete(); // đá ra khỏi các phiên đang mở
        }
        $this->ghi($nguoiDung, $nguoiDung->hoat_dong ? 'mo_khoa' : 'khoa', ['ly_do' => $request->input('ly_do')], $request->user());

        return back()->with('success', ($nguoiDung->hoat_dong ? 'Đã mở khóa ' : 'Đã khóa ').$nguoiDung->email.'.');
    }

    public function datLaiMatKhau(Request $request, User $nguoiDung): RedirectResponse
    {
        $kq = Password::sendResetLink(['email' => $nguoiDung->email]);
        $this->ghi($nguoiDung, 'gui_link_mat_khau', null, $request->user());

        return back()->with($kq === Password::RESET_LINK_SENT ? 'success' : 'error',
            $kq === Password::RESET_LINK_SENT ? "Đã gửi link đặt mật khẩu tới {$nguoiDung->email} (hạn 60 phút)." : 'Vừa gửi gần đây, vui lòng đợi một chút rồi gửi lại.');
    }

    /** Admin vào hệ thống dưới tên người khác để xem họ thấy gì / làm giúp. Ghi nhật ký lúc vào và lúc ra. */
    public function dangNhapThay(Request $request, User $nguoiDung): RedirectResponse
    {
        $admin = $request->user();
        if ($nguoiDung->laAdmin() || ! $nguoiDung->hoat_dong) {
            return back()->with('error', 'Không đăng nhập thay được admin khác hoặc tài khoản đang khóa.');
        }
        $this->ghi($nguoiDung, 'dang_nhap_thay', ['admin' => $admin->email], $admin);
        Auth::login($nguoiDung);
        $request->session()->regenerate();
        $request->session()->put(self::KHOA_THAY, $admin->id);
        $request->session()->forget('dang_xem');

        return redirect()->route('trang-chu')->with('warning', "Anh/chị đang xem hệ thống với tư cách {$nguoiDung->ho_ten}.");
    }

    public function thoiDangNhapThay(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull(self::KHOA_THAY);
        $admin = $adminId ? User::query()->where('id', $adminId)->where('vai_tro', VaiTro::Admin)->where('hoat_dong', true)->first() : null;
        abort_if($admin === null, 403);
        $this->ghi($request->user(), 'thoi_dang_nhap_thay', ['admin' => $admin->email], $admin);
        $nguoi = $request->user();
        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->forget('dang_xem');

        return redirect()->route('admin.nguoi-dung.edit', $nguoi)->with('success', 'Đã trở về tài khoản admin.');
    }

    /** Cấp / thu một quyền thêm cho nhiều người một lúc. */
    public function quyenHangLoat(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'user_id' => ['required', 'array', 'min:1'], 'user_id.*' => ['integer', 'exists:users,id'],
            'quyen' => ['required', Rule::enum(QuyenThem::class)], 'cach' => ['required', 'in:cap,thu'],
        ], ['user_id.required' => 'Chưa chọn người nào.']);
        $so = 0;
        DB::transaction(function () use ($d, $request, &$so) {
            foreach (User::query()->whereIn('id', $d['user_id'])->get() as $u) {
                $co = UserQuyenThem::query()->where('user_id', $u->id)->where('quyen', $d['quyen'])->exists();
                if ($d['cach'] === 'cap' && ! $co) {
                    UserQuyenThem::create(['user_id' => $u->id, 'quyen' => $d['quyen']]);
                } elseif ($d['cach'] === 'thu' && $co) {
                    UserQuyenThem::query()->where('user_id', $u->id)->where('quyen', $d['quyen'])->delete();
                } else {
                    continue;
                }
                $this->ghi($u, $d['cach'] === 'cap' ? 'cap_quyen' : 'thu_quyen', ['quyen' => $d['quyen']], $request->user());
                $so++;
            }
        });

        return back()->with('success', ($d['cach'] === 'cap' ? 'Đã cấp' : 'Đã thu').' quyền "'.QuyenThem::from($d['quyen'])->nhan()."\" cho {$so} người.");
    }

    /** Bảng quyền: ai làm được gì (theo vai trò) + ai đang có quyền thêm. */
    public function bangQuyen()
    {
        return view('admin.nguoi-dung.bang-quyen', [
            'coQuyen' => UserQuyenThem::query()->with('user:id,ho_ten,email')->get()->groupBy('quyen'),
            'dvlk' => User::query()->where('vai_tro', VaiTro::Dvlk)->where('hoat_dong', true)->with(['donVi:id,ma', 'quyenThem'])->orderBy('ho_ten')->get(),
        ]);
    }

    // ---------------------------------------------------------------- nội bộ

    private function kiemTra(Request $request, ?User $nd = null): array
    {
        $d = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($nd?->id)],
            'ho_ten' => ['required', 'string', 'max:255'], 'dien_thoai' => ['nullable', 'string', 'max:30'],
            'vai_tro' => ['required', Rule::enum(VaiTro::class)],
            'chuc_danh' => ['nullable', Rule::requiredIf($request->vai_tro === VaiTro::Dvlk->value), Rule::enum(ChucDanh::class)],
            'don_vi_id' => [Rule::requiredIf($request->vai_tro === VaiTro::Dvlk->value), 'array'], 'don_vi_id.*' => ['integer', 'exists:don_vi,id'],
            'quyen' => ['nullable', 'array'], 'quyen.*' => [Rule::enum(QuyenThem::class)],
        ], ['don_vi_id.required' => 'Tài khoản ĐVLK phải có ít nhất 1 đơn vị.', 'chuc_danh.required' => 'Tài khoản ĐVLK phải có chức danh.'],
            ['ho_ten' => 'họ tên', 'vai_tro' => 'vai trò', 'chuc_danh' => 'chức danh']);
        $d['email'] = Str::lower(trim($d['email']));

        return $d;
    }

    private function ganQuanHe(User $nd, array $d): void
    {
        $nd->donVi()->sync($d['vai_tro'] === VaiTro::Dvlk->value ? ($d['don_vi_id'] ?? []) : []);
        $quyen = $d['vai_tro'] === VaiTro::Admin->value ? [] : array_unique($d['quyen'] ?? []);
        UserQuyenThem::query()->where('user_id', $nd->id)->whereNotIn('quyen', $quyen)->delete();
        foreach ($quyen as $q) {
            UserQuyenThem::query()->firstOrCreate(['user_id' => $nd->id, 'quyen' => $q]);
        }
    }

    /** Ảnh chụp các trường quan trọng để so cũ/mới. */
    private function anh(User $u): array
    {
        return [
            'email' => $u->email, 'ho_ten' => $u->ho_ten, 'dien_thoai' => (string) $u->dien_thoai, 'vai_tro' => $u->vai_tro->value,
            'chuc_danh' => (string) $u->chuc_danh?->value, 'don_vi' => $u->donVi->pluck('ma')->sort()->join(','),
            'quyen' => $u->quyenThem->pluck('quyen')->sort()->join(','),
        ];
    }

    private function ghi(User $u, string $hanhDong, ?array $duLieu, User $nguoi): void
    {
        LichSuNguoiDung::create(['user_id' => $u->id, 'hanh_dong' => $hanhDong, 'du_lieu' => $duLieu, 'nguoi_thuc_hien_id' => $nguoi->id]);
    }
}
