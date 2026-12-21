<?php

namespace App\Http\Controllers\QuyetToan;

use App\Enums\LoaiQuyetToan;
use App\Exceptions\NghiepVuException;
use App\Http\Controllers\Controller;
use App\Models\QuyetToan;
use App\Services\OuApi\OuApiException;
use App\Services\QuyetToan\PhienTinh;
use App\Services\QuyetToan\QuyetToanService;
use App\Services\QuyetToan\TaiDuLieuApi;
use App\Services\QuyetToan\TinhQuyetToan;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Các bước chung của mọi lần tính (tạo phiếu, bổ sung, tính lại, đối chiếu):
 *   tai      → trang lấy dữ liệu có thanh tiến độ thật
 *   taiPhan  → (JSON) lấy một tháng / một học kỳ từ API
 *   tinh     → gộp, tính, cất kết quả
 *   xemTruoc → hiện kết quả (chưa ghi database)
 *   luu      → ghi phiếu (không áp dụng cho đối chiếu)
 */
class TinhPhieuController extends Controller
{
    public function __construct(private TaiDuLieuApi $tai, private TinhQuyetToan $may, private QuyetToanService $service)
    {
    }

    public function tai(Request $request, string $ma): View
    {
        $phien = $this->phien($request, $ma);

        return view('tinh.tai', ['phien' => $phien, 'phan' => $this->danhSachPhan($phien), 'donVi' => $phien->donVi()]);
    }

    public function taiPhan(Request $request, string $ma): JsonResponse
    {
        $phien = $this->phien($request, $ma);
        $i = (int) $request->input('phan');
        $phan = $this->danhSachPhan($phien)[$i] ?? abort(404);
        $maDp = $phien->donVi()->ma;

        try {
            $so = $phien->loai === LoaiQuyetToan::Thi
                ? $this->tai->taiThi($maDp, $phien->nhhk)
                : $this->tai->taiThangHocPhi($maDp, CarbonImmutable::parse($phan['tu']), CarbonImmutable::parse($phan['den']));
        } catch (OuApiException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json(['so_hoa_don' => $so]);
    }

    public function tinh(Request $request, string $ma): RedirectResponse
    {
        $phien = $this->phien($request, $ma);
        $donVi = $phien->donVi();
        $phieu = $phien->phieu();
        $goc = $phieu ? ($phieu->phieuGoc ?? $phieu) : null;

        try {
            if ($phien->loai === LoaiQuyetToan::Thi) {
                $duLieu = $this->tai->gopThi($donVi->ma, $phien->nhhk);
            } else {
                $duLieu = $this->tai->gopHocPhi($donVi->ma, $phien->tu(), $phien->den());
            }
        } catch (OuApiException $e) {
            return redirect()->route('tinh.tai', $ma)->with('error', $e->getMessage());
        }

        $cungKy = match ($phien->mucDich) {
            PhienTinh::BO_SUNG, PhienTinh::TINH_LAI => $goc ? QuyetToanService::phieuCungKy($goc) : [],
            default => [],
        };
        $tinhLai = $phien->mucDich === PhienTinh::TINH_LAI ? $phieu?->id : null;

        $phien->ketQua = $phien->loai === LoaiQuyetToan::Thi
            ? $this->may->thi($donVi, $duLieu, $cungKy, $tinhLai)
            : $this->may->hocPhi($donVi, $phien->he, $duLieu, $cungKy, $tinhLai);
        $phien->luu();

        return redirect()->route('tinh.xem-truoc', $ma);
    }

    public function xemTruoc(Request $request, string $ma): View|RedirectResponse
    {
        $phien = $this->phien($request, $ma);
        if ($phien->ketQua === null) {
            return redirect()->route('tinh.tai', $ma);
        }

        // Đối chiếu: trạng thái của các dòng đã quyết toán (phiếu nào, đang ở bước nào).
        $trangThaiPhieu = [];
        if ($phien->mucDich === PhienTinh::DOI_CHIEU) {
            $so = collect($phien->ketQua->biLoai)->pluck('chi_tiet_ly_do')
                ->map(fn ($t) => preg_match('/Phiếu (\S+)/u', (string) $t, $m) ? $m[1] : null)->filter()->unique();
            $trangThaiPhieu = QuyetToan::query()->whereIn('so_phieu', $so)->get(['id', 'so_phieu', 'trang_thai'])->keyBy('so_phieu');
        }

        return view('tinh.xem-truoc', ['phien' => $phien, 'kq' => $phien->ketQua, 'donVi' => $phien->donVi(), 'phieu' => $phien->phieu(), 'trangThaiPhieu' => $trangThaiPhieu]);
    }

    public function luu(Request $request, string $ma): RedirectResponse
    {
        $phien = $this->phien($request, $ma);
        abort_if($phien->mucDich === PhienTinh::DOI_CHIEU || $phien->ketQua === null, 404);
        abort_unless($request->user()->laNoiBo(), 403);

        try {
            if ($phien->mucDich === PhienTinh::TINH_LAI) {
                $phieu = $this->service->tinhLai($phien->phieu(), $phien->ketQua, $request->user());
                $thongBao = "Đã tính lại phiếu {$phieu->so_phieu}.";
            } else {
                $goc = $phien->mucDich === PhienTinh::BO_SUNG ? $phien->phieu() : null;
                $phieu = $this->service->luu([
                    'loai' => $phien->loai, 'don_vi' => $phien->donVi(), 'he' => $phien->he,
                    'nam_hoc' => $phien->namHoc, 'dot' => $phien->dot, 'tu_ngay' => $phien->tuNgay, 'den_ngay' => $phien->denNgay,
                    'nhhk' => $phien->nhhk, 'phieu_goc' => $goc,
                ], $phien->ketQua, $request->user());
                $thongBao = "Đã tạo phiếu {$phieu->so_phieu} (Nháp).";
            }
        } catch (NghiepVuException $e) {
            return back()->with('loi_chi_tiet', ['thong_bao' => $e->getMessage(), 'dong' => array_slice($e->chiTiet, 0, 200)]);
        }

        $phien->xoa();

        return redirect()->route('quyet-toan.show', $phieu)->with('success', $thongBao);
    }

    private function phien(Request $request, string $ma): PhienTinh
    {
        $phien = PhienTinh::lay($ma, $request->user());
        abort_unless($request->user()->xemDuocDonVi($phien->donViId), 403);
        if ($phien->mucDich !== PhienTinh::DOI_CHIEU) {
            abort_unless($request->user()->laNoiBo(), 403);
        }

        return $phien;
    }

    /** @return list<array{nhan: string, tu?: string, den?: string}> */
    private function danhSachPhan(PhienTinh $phien): array
    {
        if ($phien->loai === LoaiQuyetToan::Thi) {
            return [['nhan' => 'học kỳ '.$phien->nhhk]];
        }

        return $this->tai->phanHocPhi($phien->tu(), $phien->den());
    }
}
