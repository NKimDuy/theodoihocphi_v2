<?php

namespace App\Http\Controllers\QuyetToan;

use App\Enums\LoaiQuyetToan;
use App\Enums\QuyenThem;
use App\Enums\TrangThaiQuyetToan;
use App\Http\Controllers\Concerns\XuatDanhSach;
use App\Http\Controllers\Controller;
use App\Models\QuyetToan;
use App\Services\Xuat\BangXuat;
use App\Support\KyHoc;
use Illuminate\Http\Request;

/**
 * Thống kê quyết toán theo năm học và theo đơn vị (từ dữ liệu phiếu của hệ thống mới).
 * Kế toán, admin: mọi đơn vị. ĐVLK có quyền "xem thống kê": chỉ đơn vị mình, không thấy phiếu Nháp.
 */
class ThongKeController extends Controller
{
    use XuatDanhSach;

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->laNoiBo() || $user->coQuyen(QuyenThem::XemThongKe), 403, 'Anh/chị chưa được cấp quyền xem thống kê.');
        $loai = LoaiQuyetToan::tryFrom((string) $request->query('loai'));
        $namHoc = $request->query('nam_hoc');

        $phieu = QuyetToan::query()->duocXemBoi($user)->with('donVi:id,ma,ten')
            ->when($loai, fn ($q) => $q->where('loai', $loai->value))
            ->get(['id', 'loai', 'don_vi_id', 'ten_don_vi', 'nam_hoc', 'nhhk', 'trang_thai', 'tong_tien_sv', 'tien_quyet_toan', 'tien_bo_sung'])
            ->each(fn ($p) => $p->nam = $p->loai === LoaiQuyetToan::Thi ? KyHoc::tachNhhk($p->nhhk)[0] : $p->nam_hoc);

        $theoNam = $phieu->groupBy('nam')->sortKeys()->map(fn ($g, $nam) => [
            'nam' => $nam, 'so_phieu' => $g->count(), 'tien_sv' => $g->sum('tong_tien_sv'), 'chi' => $g->sum(fn ($p) => $p->thuc_chi),
        ])->values();
        $chon = $namHoc ? $phieu->where('nam', $namHoc) : $phieu;
        $hoanTat = TrangThaiQuyetToan::HoanTat;
        $theoDonVi = $chon->groupBy('don_vi_id')->map(fn ($g) => [
            'ma' => $g->first()->donVi->ma, 'ten' => $g->first()->donVi->ten, 'so_phieu' => $g->count(),
            'tien_sv' => $g->sum('tong_tien_sv'), 'chi' => $g->sum(fn ($p) => $p->thuc_chi),
            'da_chi' => $g->where('trang_thai', $hoanTat)->sum(fn ($p) => $p->thuc_chi),
            'dang_xu_ly' => $g->where('trang_thai', '!=', $hoanTat)->count(),
        ])->sortByDesc('chi')->values();

        if ($xuat = $this->xuatNeuCan($request, 'thong-ke', fn () => new BangXuat('Thống kê quyết toán theo đơn vị', [
            'ma' => ['nhan' => 'Mã', 'rong' => 8], 'ten' => ['nhan' => 'Đơn vị', 'rong' => 44], 'so_phieu' => ['nhan' => 'Số phiếu', 'kieu' => 'so'],
            'tien_sv' => ['nhan' => 'Tổng tiền SV', 'kieu' => 'tien'], 'chi' => ['nhan' => 'Thực chi', 'kieu' => 'tien'], 'da_chi' => ['nhan' => 'Đã hoàn tất chi', 'kieu' => 'tien'],
            'dang_xu_ly' => ['nhan' => 'Phiếu chưa xong', 'kieu' => 'so'],
        ], $theoDonVi->all(), array_filter([$loai?->nhan() ?? 'Học phí và thi', $namHoc ? 'Năm học '.$namHoc : 'Mọi năm học'])))) {
            return $xuat;
        }

        return view('thong-ke.index', [
            'loai' => $loai, 'namHoc' => $namHoc, 'theoNam' => $theoNam, 'theoDonVi' => $theoDonVi,
            'tong' => ['so_phieu' => $chon->count(), 'tien_sv' => $chon->sum('tong_tien_sv'), 'chi' => $chon->sum(fn ($p) => $p->thuc_chi),
                'da_chi' => $chon->where('trang_thai', $hoanTat)->sum(fn ($p) => $p->thuc_chi), 'dem' => $chon->countBy(fn ($p) => $p->trang_thai->value)],
            'cacNam' => $phieu->pluck('nam')->unique()->sortDesc()->values(),
        ]);
    }
}
