<?php

namespace App\Http\Controllers\QuyetToan;

use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Services\QuyetToan\PhienTinh;
use App\Support\KyHoc;
use App\Support\LuaChon;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ĐVLK (và kế toán) tự đối chiếu tiền SV đã đóng theo khoảng ngày bất kỳ.
 * Dùng lại đúng phần tính xem trước của quyết toán học phí; chỉ xem, không lưu.
 */
class DoiChieuController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $dangXem = LuaChon::hienTai($request, $user);
        [$namHoc, $dot] = KyHoc::dotChuaNgay();
        [$tuMacDinh, $denMacDinh] = KyHoc::khoangNgayDot($namHoc, $dot);
        $nho = $request->session()->get('doi_chieu', []);

        return view('doi-chieu.index', [
            'dangXem' => $dangXem,
            'donVi' => $user->donViDuocXem()->get(),
            'tu' => $nho['tu'] ?? $tuMacDinh->toDateString(),
            'den' => $nho['den'] ?? min($denMacDinh, CarbonImmutable::today())->toDateString(),
            'he' => $nho['he'] ?? 'TX',
        ]);
    }

    public function chuanBi(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'don_vi_id' => ['required', 'integer', 'exists:don_vi,id'],
            'he' => ['required', 'in:TX,VL'],
            'tu' => ['required', 'date'],
            'den' => ['required', 'date', 'after_or_equal:tu', 'before_or_equal:today'],
        ], [], ['don_vi_id' => 'đơn vị', 'he' => 'hệ', 'tu' => 'từ ngày', 'den' => 'đến ngày']);

        $donVi = DonVi::findOrFail($duLieu['don_vi_id']);
        abort_unless($request->user()->xemDuocDonVi($donVi->id), 403);
        $request->session()->put('doi_chieu', ['tu' => $duLieu['tu'], 'den' => $duLieu['den'], 'he' => $duLieu['he']]);

        $phien = PhienTinh::tao(PhienTinh::DOI_CHIEU, LoaiQuyetToan::HocPhi, $donVi, He::from($duLieu['he']), null, null,
            CarbonImmutable::parse($duLieu['tu']), CarbonImmutable::parse($duLieu['den']), null, null, $request->user());

        return redirect()->route('tinh.tai', $phien->ma);
    }
}
