<?php

namespace App\Http\Controllers\TuyenSinh;

use App\Enums\LoaiNguoiNhan;
use App\Enums\TrangThaiThanhToan;
use App\Http\Controllers\Controller;
use App\Http\Requests\CapNhatThanhToanRequest;
use App\Models\ThanhToanTuyenSinh;
use App\Services\OuApi\OuApiClient;
use App\Services\OuApi\OuApiException;
use App\Services\TuyenSinh\ThanhToanTuyenSinhService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Illuminate\View\View;

/**
 * Màn hình "Quyết toán tiền tuyển sinh":
 *  index  - danh sách các bộ bảng thanh toán
 *  create - bước 1: chọn đơn vị liên kết (từ API) + tải lên file danh sách sinh viên
 *  store  - đọc, kiểm tra file; không lỗi thì tạo bộ bảng mới
 *  show   - màn hình nhập 3 bảng + người ký
 *  update - lưu (và có thể kèm hành động: hoàn tất, xác nhận đã thanh toán, tạo/xóa bảng bổ sung)
 *  nhapLai, destroy
 */
class ThanhToanController extends Controller
{
    /** Số lỗi import tối đa đưa ra màn hình (tránh session quá lớn khi file sai hàng loạt). */
    private const SO_LOI_HIEN_THI = 300;

    public function __construct(private ThanhToanTuyenSinhService $service)
    {
    }

    public function index(Request $request): View
    {
        $ds = ThanhToanTuyenSinh::query()
            ->with('nguoiNhan')
            ->when($request->filled('trang_thai'), fn ($q) => $q->where('trang_thai', $request->string('trang_thai')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('tuyen-sinh.index', ['ds' => $ds, 'trangThai' => TrangThaiThanhToan::cases()]);
    }

    public function create(OuApiClient $api): View
    {
        [$donVi, $loiApi] = $this->layDonVi($api);

        return view('tuyen-sinh.create', ['donVi' => $donVi, 'loiApi' => $loiApi]);
    }

    public function store(Request $request, OuApiClient $api): RedirectResponse
    {
        $request->validate([
            'ma_dvlk' => ['required', 'string', 'max:20'],
            'file_danh_sach' => ['required', 'file', 'extensions:xlsx', 'max:5120'],
        ]);

        try {
            $donVi = $api->timDonVi($request->string('ma_dvlk')->toString());
        } catch (OuApiException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }
        if (! $donVi) {
            return back()->withInput()->withErrors(['ma_dvlk' => 'Không tìm thấy đơn vị liên kết đã chọn trong danh sách của Trường.']);
        }

        $file = $request->file('file_danh_sach');
        $kq = $this->service->docVaKiemTraFile($file);

        if ($kq['loi'] !== []) {
            return back()->withInput()->with('ket_qua_import', $this->gonKetQua($kq, $file->getClientOriginalName()));
        }

        try {
            $tt = $this->service->taoMoi($donVi, $kq, $file->getClientOriginalName(), (int) $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('tuyen-sinh.show', $tt)
            ->with('thanh_cong', sprintf('Đã nhập %d sinh viên, tổng học phí học kỳ đầu tiên %s đồng. Tiếp tục nhập thông tin các bảng.',
                count($kq['sinh_vien']), number_format($kq['tong_hoc_phi'], 0, ',', '.')))
            ->with('canh_bao_import', $kq['canh_bao']);
    }

    public function show(ThanhToanTuyenSinh $thanhToan): View
    {
        $thanhToan->load(['sinhVien', 'nguoiNhan', 'nhatKy.user', 'nguoiTao']);

        // Nếu vừa lưu bị lỗi kiểm tra dữ liệu thì hiển thị lại đúng những gì người dùng đã nhập.
        $dong = fn (LoaiNguoiNhan $loai) => old($loai->value,
            $thanhToan->dongTheoLoai($loai)->map(fn ($d) => $d->only([
                'ho_ten', 'cccd', 'mst', 'chuc_vu', 'noi_dung_cong_viec', 'so_tien', 'dinh_muc',
                'so_luong_sv', 'thue_tncn', 'ngan_hang', 'so_tai_khoan',
            ]))->all());

        return view('tuyen-sinh.show', [
            'tt' => $thanhToan,
            'kq' => $thanhToan->ketQuaTinhToan(),
            'thieu' => $this->service->kiemTraDayDu($thanhToan),
            'dongQuanLy' => $dong(LoaiNguoiNhan::QuanLy),
            'dongTuVan' => $dong(LoaiNguoiNhan::TuVan),
            'dongBoSung' => $dong(LoaiNguoiNhan::BoSung),
        ]);
    }

    public function update(CapNhatThanhToanRequest $request, ThanhToanTuyenSinh $thanhToan): RedirectResponse
    {
        $trangThai = $thanhToan->trang_thai;
        if (! $trangThai->choPhepSua()) {
            return back()->with('loi', 'Bảng thanh toán đã hoàn thành thanh toán, không thể sửa.');
        }

        $hanhDong = $request->input('hanh_dong');
        if (in_array($hanhDong, ['tao_bang_bo_sung', 'xoa_bang_bo_sung'], true) && ! $trangThai->choPhepTaoXoaBangBoSung()) {
            return back()->withInput()->with('loi', 'Chỉ được tạo hoặc xóa bảng bổ sung ở bước "Nhập thông tin ban đầu".');
        }
        $duLieu = $request->duLieuLuu();

        // Ở trạng thái "Hoàn tất và gửi": lưu xong phải còn đủ thông tin, nếu không thì hủy toàn bộ thay đổi.
        if ($trangThai === TrangThaiThanhToan::HoanTatGui) {
            try {
                DB::transaction(function () use ($thanhToan, $duLieu, $hanhDong) {
                    $this->service->luu($thanhToan, $duLieu);
                    $thieu = $this->service->kiemTraDayDu($thanhToan->refresh());
                    if ($thieu !== []) {
                        throw ValidationException::withMessages(['day_du' => $thieu]);
                    }
                    if ($hanhDong === 'da_thanh_toan') {
                        $this->service->chuyenTrangThai($thanhToan, TrangThaiThanhToan::DaThanhToan);
                    }
                });
            } catch (ValidationException $e) {
                return back()->withInput()->withErrors($e->errors())
                    ->with('loi', 'Chưa lưu: ở trạng thái "Hoàn tất và gửi" các bảng phải luôn đủ thông tin.');
            }

            return redirect()->route('tuyen-sinh.show', $thanhToan)->with('thanh_cong',
                $hanhDong === 'da_thanh_toan' ? 'Đã lưu và xác nhận hoàn thành thanh toán. Bảng đã được khóa.' : 'Đã lưu thay đổi.');
        }

        // Trạng thái "Nhập thông tin ban đầu": được lưu dở dang.
        $this->service->luu($thanhToan, $duLieu);
        $chuyenHuong = redirect()->route('tuyen-sinh.show', $thanhToan);

        switch ($hanhDong) {
            case 'tao_bang_bo_sung':
                $this->service->datBangBoSung($thanhToan, true);

                return $chuyenHuong->with('thanh_cong', 'Đã lưu và tạo bảng thanh toán bổ sung (bảng 3).')->withFragment('bang-3');

            case 'xoa_bang_bo_sung':
                $this->service->datBangBoSung($thanhToan, false);

                return $chuyenHuong->with('thanh_cong', 'Đã lưu và xóa bảng thanh toán bổ sung.');

            case 'hoan_tat':
                $thieu = $this->service->kiemTraDayDu($thanhToan->refresh());
                if ($thieu !== []) {
                    return $chuyenHuong->with('loi', 'Đã lưu, nhưng CHƯA thể hoàn tất vì còn thiếu thông tin (xem danh sách bên dưới).');
                }
                $this->service->chuyenTrangThai($thanhToan, TrangThaiThanhToan::HoanTatGui);

                return $chuyenHuong->with('thanh_cong', 'Đã lưu và chuyển sang trạng thái "Hoàn tất và gửi".');

            case 'da_thanh_toan':
                return $chuyenHuong->with('loi', 'Phải "Hoàn tất và gửi" trước khi xác nhận đã thanh toán.');

            default:
                return $chuyenHuong->with('thanh_cong', 'Đã lưu.');
        }
    }

    public function nhapLai(Request $request, ThanhToanTuyenSinh $thanhToan): RedirectResponse
    {
        if (! $thanhToan->trang_thai->choPhepNhapLaiDanhSach()) {
            return back()->with('loi', 'Chỉ được nhập lại danh sách sinh viên ở bước "Nhập thông tin ban đầu".');
        }

        $request->validate(['file_danh_sach' => ['required', 'file', 'extensions:xlsx', 'max:5120']]);

        $file = $request->file('file_danh_sach');
        $kq = $this->service->docVaKiemTraFile($file, $thanhToan->id);

        if ($kq['loi'] !== []) {
            return redirect()->route('tuyen-sinh.show', $thanhToan)
                ->with('ket_qua_import', $this->gonKetQua($kq, $file->getClientOriginalName()))
                ->withFragment('danh-sach');
        }

        try {
            $this->service->nhapLaiDanhSach($thanhToan, $kq, $file->getClientOriginalName());
        } catch (InvalidArgumentException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('tuyen-sinh.show', $thanhToan)
            ->with('thanh_cong', sprintf('Đã nhập lại danh sách: %d sinh viên, tổng học phí %s đồng. Các số liệu của 3 bảng đã được tính lại.',
                count($kq['sinh_vien']), number_format($kq['tong_hoc_phi'], 0, ',', '.')))
            ->with('canh_bao_import', $kq['canh_bao']);
    }

    public function destroy(ThanhToanTuyenSinh $thanhToan): RedirectResponse
    {
        if (! $thanhToan->trang_thai->choPhepXoa()) {
            return back()->with('loi', 'Chỉ được xóa ở bước "Nhập thông tin ban đầu".');
        }

        $ten = $thanhToan->ten_dvlk;
        $thanhToan->delete(); // xóa kèm danh sách SV, người nhận, nhật ký (ON DELETE CASCADE)

        return redirect()->route('tuyen-sinh.index')->with('thanh_cong', 'Đã xóa bảng thanh toán của '.$ten.'. Các sinh viên trong bảng có thể được đưa vào bảng khác.');
    }

    /** @return array{0: list<array{ma:string,ten:string}>, 1: ?string} */
    private function layDonVi(OuApiClient $api): array
    {
        try {
            return [$api->danhSachDonViLienKet(), null];
        } catch (OuApiException $e) {
            return [[], $e->getMessage()];
        }
    }

    /** Rút gọn kết quả import để lưu tạm vào session và hiển thị. */
    private function gonKetQua(array $kq, string $tenFile): array
    {
        return [
            'ten_file' => $tenFile,
            'tong_loi' => count($kq['loi']),
            'loi' => array_slice($kq['loi'], 0, self::SO_LOI_HIEN_THI),
            'canh_bao' => $kq['canh_bao'],
        ];
    }
}
