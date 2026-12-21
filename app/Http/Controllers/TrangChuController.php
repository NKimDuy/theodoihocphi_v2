<?php

namespace App\Http\Controllers;

use App\Enums\HanhDongQuyetToan;
use App\Enums\TrangThaiQuyetToan;
use App\Models\QuyetToan;
use App\Models\QuyetToanLichSu;
use App\Models\YeuCauDanhMuc;
use App\Services\DanhMuc\DanhMucService;
use App\Support\LuaChon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrangChuController extends Controller
{
    public function index(Request $request, DanhMucService $danhMuc): View
    {
        $user = $request->user();
        $phieu = QuyetToan::query()->duocXemBoi($user);

        $dem = (clone $phieu)->selectRaw('loai, trang_thai, count(*) as so')->groupBy('loai', 'trang_thai')->get()
            ->mapWithKeys(fn ($r) => [$r->loai->value.'.'.$r->trang_thai->value => $r->so]);

        $choXacNhan = (clone $phieu)->with('donVi')->where('trang_thai', TrangThaiQuyetToan::ChoDvlk)->latest('gui_luc')->limit(8)->get();
        $choChi = $user->laNoiBo() ? QuyetToan::query()->with('donVi')->where('trang_thai', TrangThaiQuyetToan::DvlkDaXacNhan)->oldest('dvlk_xac_nhan_luc')->limit(8)->get() : collect();
        $biTraVe = $user->laNoiBo()
            ? QuyetToan::query()->with('donVi')->where('trang_thai', TrangThaiQuyetToan::Nhap)
                ->whereHas('lichSu', fn ($q) => $q->where('hanh_dong', HanhDongQuyetToan::YeuCauDieuChinh->value))->limit(8)->get()
            : collect();
        $yeuCau = $user->laAdmin() ? YeuCauDanhMuc::query()->where('trang_thai', 'cho_xu_ly')->count() : 0;
        $lopChuaPhanCong = $user->laAdmin() ? $danhMuc->lopChuaPhanCong()->count() : 0;

        $hoatDong = QuyetToanLichSu::query()->with(['nguoiThucHien'])
            ->whereIn('quyet_toan_id', (clone $phieu)->select('id'))
            ->latest('id')->limit(10)->get();
        $soPhieu = QuyetToan::query()->whereIn('id', $hoatDong->pluck('quyet_toan_id'))->pluck('so_phieu', 'id');

        return view('trang-chu', compact('dem', 'choXacNhan', 'choChi', 'biTraVe', 'yeuCau', 'lopChuaPhanCong', 'hoatDong', 'soPhieu'));
    }

    public function doiDangXem(Request $request): RedirectResponse
    {
        LuaChon::ghi($request, $request->user(), $request->input('don_vi_id'), $request->input('nhhk'));

        return back()->with('success', 'Đã đổi đơn vị / học kỳ đang xem.');
    }
}
