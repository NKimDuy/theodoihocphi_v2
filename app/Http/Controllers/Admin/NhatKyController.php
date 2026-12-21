<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\LichSuNguoiDung;
use App\Models\LichSuTyLe;
use App\Models\NhatKyApi;
use App\Models\NhatKyDangNhap;
use App\Models\QuyetToanLichSu;
use App\Services\Xuat\BangXuat;
use App\Support\DinhDang;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Một trang xem mọi nhật ký: đăng nhập, gọi API, thao tác phiếu, thay đổi %, thay đổi người dùng. */
class NhatKyController extends Controller
{
    use XuatDanhSach;

    public const LOAI = [
        'phieu' => 'Thao tác phiếu', 'ty_le' => 'Thay đổi %', 'nguoi_dung' => 'Người dùng', 'dang_nhap' => 'Đăng nhập', 'api' => 'Gọi API',
    ];

    public function index(Request $request)
    {
        $loai = array_key_exists($request->query('loai'), self::LOAI) ? $request->query('loai') : 'phieu';
        $tu = CarbonImmutable::parse($request->query('tu', now()->subDays(30)->toDateString()))->startOfDay();
        $den = CarbonImmutable::parse($request->query('den', now()->toDateString()))->endOfDay();
        $tim = trim((string) $request->query('tim'));

        [$q, $cot, $dong] = match ($loai) {
            'phieu' => [
                QuyetToanLichSu::query()->with(['quyetToan:id,so_phieu', 'nguoiThucHien:id,ho_ten'])
                    ->when($tim, fn ($q) => $q->where(fn ($w) => $w->whereHas('quyetToan', fn ($p) => $p->where('so_phieu', 'like', "%{$tim}%"))->orWhere('ly_do', 'like', "%{$tim}%"))),
                ['luc' => 'Lúc', 'phieu' => 'Phiếu', 'hanh_dong' => 'Hành động', 'trang_thai' => 'Trạng thái', 'nguoi' => 'Người làm', 'ly_do' => 'Lý do'],
                fn ($x) => ['luc' => $x->created_at->format('d/m/Y H:i'), 'phieu' => $x->quyetToan?->so_phieu, 'hanh_dong' => $x->hanh_dong->nhan(),
                    'trang_thai' => trim(($x->tu_trang_thai?->nhan() ?? '').' → '.($x->den_trang_thai?->nhan() ?? ''), ' →'),
                    'nguoi' => $x->nguoiThucHien?->ho_ten.' ('.$x->vai_tro->nhan().(! empty($x->du_lieu['thay_vai_tro']) ? ', thay ĐVLK' : '').')', 'ly_do' => $x->ly_do,
                    'url' => $x->quyetToan ? route('quyet-toan.show', $x->quyet_toan_id) : null],
            ],
            'ty_le' => [
                LichSuTyLe::query()->with(['donVi:id,ma', 'nguoi:id,ho_ten'])
                    ->when($tim, fn ($q) => $q->where(fn ($w) => $w->where('ma_lop', 'like', "%{$tim}%")->orWhereHas('donVi', fn ($d) => $d->where('ma', $tim)))),
                ['luc' => 'Lúc', 'doi_tuong' => 'Đối tượng', 'thay_doi' => 'Thay đổi', 'nguon' => 'Nguồn', 'nguoi' => 'Người làm', 'ly_do' => 'Lý do'],
                fn ($x) => ['luc' => $x->created_at->format('d/m/Y H:i'), 'doi_tuong' => $x->donVi?->ma.' / '.($x->ma_lop ?? '% thi'),
                    'thay_doi' => ($x->ty_le_cu === null ? 'mới' : DinhDang::tyLe($x->ty_le_cu)).' → '.DinhDang::tyLe($x->ty_le_moi),
                    'nguon' => $x->nguon->nhan(), 'nguoi' => $x->nguoi?->ho_ten, 'ly_do' => $x->ly_do,
                    'url' => $x->ma_lop ? route('danh-muc.lop.show', $x->ma_lop) : route('danh-muc.don-vi.show', $x->don_vi_id)],
            ],
            'nguoi_dung' => [
                LichSuNguoiDung::query()->with(['nguoiThucHien:id,ho_ten'])->join('users', 'users.id', '=', 'lich_su_nguoi_dung.user_id')
                    ->select('lich_su_nguoi_dung.*', 'users.email as email_nd')
                    ->when($tim, fn ($q) => $q->where('users.email', 'like', "%{$tim}%")),
                ['luc' => 'Lúc', 'nguoi_dung' => 'Tài khoản', 'hanh_dong' => 'Hành động', 'nguoi' => 'Người làm', 'chi_tiet' => 'Chi tiết'],
                fn ($x) => ['luc' => $x->created_at->format('d/m/Y H:i'), 'nguoi_dung' => $x->email_nd, 'hanh_dong' => str_replace('_', ' ', $x->hanh_dong),
                    'nguoi' => $x->nguoiThucHien?->ho_ten, 'chi_tiet' => $x->du_lieu ? json_encode($x->du_lieu, JSON_UNESCAPED_UNICODE) : '',
                    'url' => route('admin.nguoi-dung.edit', $x->user_id)],
            ],
            'dang_nhap' => [
                NhatKyDangNhap::query()->when($tim, fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', "%{$tim}%")->orWhere('ip', $tim)))
                    ->when($request->query('ket_qua') === 'sai', fn ($q) => $q->where('thanh_cong', false)),
                ['luc' => 'Lúc', 'email' => 'Email', 'ket_qua' => 'Kết quả', 'ip' => 'IP', 'trinh_duyet' => 'Trình duyệt'],
                fn ($x) => ['luc' => $x->created_at->format('d/m/Y H:i:s'), 'email' => $x->email, 'ket_qua' => $x->thanh_cong ? 'Thành công' : 'Thất bại',
                    'ip' => $x->ip, 'trinh_duyet' => $x->trinh_duyet, 'loi' => ! $x->thanh_cong],
            ],
            'api' => [
                NhatKyApi::query()->with('user:id,ho_ten')->when($tim, fn ($q) => $q->where('api', 'like', "%{$tim}%"))
                    ->when($request->query('ket_qua') === 'sai', fn ($q) => $q->where('thanh_cong', false)),
                ['luc' => 'Lúc', 'api' => 'API', 'tham_so' => 'Tham số', 'ket_qua' => 'Kết quả', 'thoi_gian' => 'Thời gian', 'nguoi' => 'Người gọi'],
                fn ($x) => ['luc' => $x->created_at->format('d/m/Y H:i:s'), 'api' => $x->api, 'tham_so' => json_encode($x->tham_so, JSON_UNESCAPED_UNICODE),
                    'ket_qua' => $x->thanh_cong ? $x->so_dong.' dòng' : 'Lỗi: '.$x->loi, 'thoi_gian' => $x->thoi_gian_ms.' ms', 'nguoi' => $x->user?->ho_ten.' · '.$x->nguon,
                    'loi' => ! $x->thanh_cong],
            ],
        };
        $bang = $q->getModel()->getTable();
        $q->whereBetween($bang.'.created_at', [$tu, $den])->orderByDesc($bang.'.id');

        if ($xuat = $this->xuatNeuCan($request, 'nhat-ky-'.$loai, fn () => new BangXuat('Nhật ký – '.self::LOAI[$loai],
            array_map(fn ($n) => ['nhan' => $n, 'rong' => 22], $cot), $q->limit(5000)->get()->map($dong)->all(),
            ['Từ '.$tu->format('d/m/Y').' đến '.$den->format('d/m/Y')], 'Nhật ký', false))) {
            return $xuat;
        }

        $trang = $q->paginate(50)->withQueryString();

        return view('admin.nhat-ky.index', [
            'loai' => $loai, 'cot' => $cot, 'dong' => $trang->getCollection()->map($dong), 'trang' => $trang,
            'tu' => $tu->toDateString(), 'den' => $den->toDateString(),
        ]);
    }
}
