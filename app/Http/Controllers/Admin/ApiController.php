<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NhatKyApi;
use App\Services\OuApi\DanhMucApi;
use App\Services\OuApi\OuApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Trang "Kiểm tra API": gọi thử từng API của Trường ngay trên backend, xem dữ liệu thô và dữ liệu đã chuẩn hóa.
 *  - Không bao giờ hiển thị token (chỉ báo "đã cấu hình" hay chưa).
 *  - Mọi lần gọi đều ghi nhat_ky_api.
 *  - "Lưu làm dữ liệu mẫu" chỉ bật ở môi trường dev (APP_ENV=local), vì dữ liệu thật có thông tin sinh viên.
 */
class ApiController extends Controller
{
    private const TOI_DA_DONG = 200;

    public function index()
    {
        $cauHinh = config('services.ou_api');

        return view('admin.api.index', [
            'danhMuc' => DanhMucApi::tatCa(),
            'cauHinh' => [
                'base_url' => $cauHinh['base_url'] ?? '', 'gia_lap' => (bool) ($cauHinh['gia_lap'] ?? false), 'timeout' => $cauHinh['timeout'] ?? null,
                'verify_ssl' => (bool) ($cauHinh['verify_ssl'] ?? true), 'co_token' => ! empty($cauHinh['token']),
            ],
            'ganDay' => NhatKyApi::query()->with('user:id,ho_ten')->latest('id')->limit(15)->get(),
            'choLuuMau' => app()->isLocal(),
        ]);
    }

    public function goi(Request $request, OuApiClient $api): JsonResponse
    {
        $tatCa = DanhMucApi::tatCa();
        $ma = (string) $request->input('api');
        abort_unless(isset($tatCa[$ma]), 404);
        $dn = $tatCa[$ma];

        $thamSo = [];
        foreach ($dn['tham_so'] as $ten => $ts) {
            $gt = trim((string) $request->input('tham_so.'.$ten, ''));
            if ($gt === '' && ($ts['bat_buoc'] ?? false)) {
                return response()->json(['thanh_cong' => false, 'loi' => 'Thiếu tham số bắt buộc: '.$ts['nhan']], 422);
            }
            if ($gt !== '') {
                $thamSo[$ten] = $gt;
            }
        }

        $batDau = hrtime(true);
        $loi = null;
        $ketQua = [];
        try {
            $ketQua = $api->{$dn['ham']}(...$thamSo);
        } catch (\Throwable $e) {
            $loi = $e->getMessage();
        }
        $ms = (int) round((hrtime(true) - $batDau) / 1e6);
        $soDong = is_array($ketQua) ? count($ketQua) : 0;

        NhatKyApi::create([
            'user_id' => $request->user()->id, 'api' => $dn['duong_dan'], 'tham_so' => $thamSo, 'thanh_cong' => $loi === null,
            'thoi_gian_ms' => $ms, 'so_dong' => $soDong, 'loi' => $loi ? Str::limit($loi, 1000) : null, 'nguon' => 'kiem_tra',
        ]);

        $tepMau = null;
        if ($loi === null && $request->boolean('luu_mau') && app()->isLocal()) {
            $tepMau = 'mau-api/'.$ma.'-'.now()->format('Ymd-His').'.json';
            Storage::put($tepMau, json_encode($api->duLieuThoCuoi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }

        return response()->json([
            'thanh_cong' => $loi === null, 'loi' => $loi, 'thoi_gian_ms' => $ms, 'so_dong' => $soDong,
            'cat_bot' => $soDong > self::TOI_DA_DONG, 'gia_lap' => $api->dangGiaLap(),
            'du_lieu' => $this->catBot($ketQua), 'du_lieu_tho' => $this->catBot($api->duLieuThoCuoi),
            'tep_mau' => $tepMau,
        ]);
    }

    /** Gọi nhanh API danh sách đơn vị để biết kết nối có sống không. */
    public function kiemTraNhanh(Request $request, OuApiClient $api): JsonResponse
    {
        $batDau = hrtime(true);
        try {
            $so = count($api->danhSachDonViLienKet());
            $loi = null;
        } catch (\Throwable $e) {
            $so = 0;
            $loi = $e->getMessage();
        }
        $ms = (int) round((hrtime(true) - $batDau) / 1e6);
        NhatKyApi::create(['user_id' => $request->user()->id, 'api' => 'hdmdp', 'tham_so' => [], 'thanh_cong' => $loi === null,
            'thoi_gian_ms' => $ms, 'so_dong' => $so, 'loi' => $loi, 'nguon' => 'kiem_tra']);

        return response()->json(['thanh_cong' => $loi === null, 'thoi_gian_ms' => $ms, 'so_dong' => $so, 'loi' => $loi]);
    }

    private function catBot(mixed $duLieu): mixed
    {
        return is_array($duLieu) && count($duLieu) > self::TOI_DA_DONG ? array_slice($duLieu, 0, self::TOI_DA_DONG, true) : $duLieu;
    }
}
