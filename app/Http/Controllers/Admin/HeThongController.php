<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CauHinh;
use App\Models\NhatKyApi;
use App\Models\QuyetToan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cấu hình người ký + email, chế độ bảo trì, xóa cache, thông tin máy chủ. */
class HeThongController extends Controller
{
    public function index()
    {
        return view('admin.he-thong.index', [
            'cauHinh' => collect(CauHinh::NHAN)->mapWithKeys(fn ($nhan, $ten) => [$ten => ['nhan' => $nhan, 'gia_tri' => CauHinh::lay($ten)]]),
            'baoTri' => app()->isDownForMaintenance(),
            'thongTin' => [
                'PHP' => PHP_VERSION, 'Laravel' => app()->version(), 'Môi trường' => app()->environment(),
                'Cơ sở dữ liệu' => config('database.default').' · '.config('database.connections.'.config('database.default').'.database'),
                'Cache' => config('cache.default'), 'Mail' => config('mail.default'),
                'API Trường' => config('services.ou_api.gia_lap') ? 'GIẢ LẬP (OU_API_GIA_LAP=true)' : 'Thật · '.config('services.ou_api.base_url'),
                'PHP bz2' => function_exists('bzdecompress') ? 'có' : 'THIẾU', 'PHP intl' => extension_loaded('intl') ? 'có' : 'thiếu',
                'PHP gd' => extension_loaded('gd') ? 'có' : 'thiếu',
            ],
            'so' => [
                'Người dùng' => User::count(), 'Phiếu' => QuyetToan::count(),
                'Lỗi API 24 giờ' => NhatKyApi::query()->where('thanh_cong', false)->where('created_at', '>=', now()->subDay())->count(),
                'Phiên đăng nhập đang mở' => DB::table('sessions')->whereNotNull('user_id')->where('last_activity', '>=', now()->subHour()->timestamp)->count(),
            ],
        ]);
    }

    public function luuCauHinh(Request $request): RedirectResponse
    {
        $luat = collect(CauHinh::MAC_DINH)->map(fn ($v, $ten) => $ten === 'email_gui_thong_bao' ? ['nullable', 'email'] : ['required', 'string', 'max:255'])->all();
        $d = $request->validate($luat);
        CauHinh::ghi(array_map(fn ($v) => (string) $v, $d));

        return back()->with('success', 'Đã lưu cấu hình. Phiếu đã Hoàn tất giữ người ký lúc hoàn tất; phiếu sau dùng người ký mới.');
    }

    /** Bật/tắt bảo trì. Khi bật, admin vẫn vào được nhờ link bí mật (cookie bỏ qua bảo trì). */
    public function baoTri(Request $request): RedirectResponse
    {
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');

            return redirect()->route('admin.he-thong.index')->with('success', 'Đã tắt bảo trì, mọi người dùng lại được.');
        }
        $biMat = Str::random(32);
        Artisan::call('down', ['--secret' => $biMat, '--retry' => 60]);

        return redirect('/'.$biMat)->with('success', 'Đã bật bảo trì. Người dùng khác thấy trang "Đang bảo trì"; riêng trình duyệt này vẫn vào được.');
    }

    public function xoaCache(): RedirectResponse
    {
        Cache::flush();
        Artisan::call('view:clear');

        return back()->with('success', 'Đã xóa cache (dữ liệu API lưu tạm, cấu hình). Lần mở trang tới sẽ gọi lại API.');
    }
}
