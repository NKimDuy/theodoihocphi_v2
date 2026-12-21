<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\NhatKyDangNhap;
use App\Models\User;
use App\Support\MatKhauCu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Đăng nhập bằng email + mật khẩu.
 *  - Tài khoản chuyển từ hệ thống cũ: lần đầu đăng nhập, nếu mật khẩu khớp mã cũ thì tự lưu lại theo bcrypt và xóa mã cũ.
 *  - Sai quá 5 lần trong 1 phút (cùng email + IP) thì khóa tạm.
 *  - Mọi lần đăng nhập (thành công / thất bại) ghi vào nhat_ky_dang_nhap.
 */
class DangNhapController extends Controller
{
    public function form(): View
    {
        return view('auth.dang-nhap');
    }

    public function dangNhap(Request $request): RedirectResponse
    {
        $thongTin = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['password' => 'mật khẩu']);

        $email = Str::lower(trim($thongTin['email']));
        $khoa = $email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($khoa, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Đăng nhập sai quá nhiều lần. Vui lòng thử lại sau '.RateLimiter::availableIn($khoa).' giây.',
            ]);
        }

        $user = User::query()->where('email', $email)->first();
        $dung = $user !== null && $this->kiemTraMatKhau($user, $thongTin['password']);

        NhatKyDangNhap::create([
            'email' => $email, 'user_id' => $user?->id, 'thanh_cong' => $dung && $user->hoat_dong,
            'ip' => $request->ip(), 'trinh_duyet' => Str::limit((string) $request->userAgent(), 250),
        ]);

        if (! $dung) {
            RateLimiter::hit($khoa, 60);
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }
        if (! $user->hoat_dong) {
            throw ValidationException::withMessages(['email' => 'Tài khoản đã bị khóa. Liên hệ quản trị viên.']);
        }

        RateLimiter::clear($khoa);
        Auth::login($user, $request->boolean('ghi_nho'));
        $request->session()->regenerate();
        $user->forceFill(['dang_nhap_luc' => now()])->save();

        return redirect()->intended(route('trang-chu'));
    }

    public function dangXuat(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function kiemTraMatKhau(User $user, string $matKhau): bool
    {
        if ($user->password && Hash::check($matKhau, $user->password)) {
            return true;
        }

        if (($user->mat_khau_cu || $user->mat_khau_cu_2) && MatKhauCu::khop($matKhau, $user->email, $user->mat_khau_cu, $user->mat_khau_cu_2)) {
            // Đổi sang cách lưu mới, người dùng không phải làm gì.
            $user->forceFill(['password' => $matKhau, 'mat_khau_cu' => null, 'mat_khau_cu_2' => null])->save();

            return true;
        }

        return false;
    }
}
