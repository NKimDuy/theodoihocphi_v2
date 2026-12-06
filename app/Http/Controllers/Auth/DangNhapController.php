<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Đăng nhập / đăng xuất đơn giản bằng email + mật khẩu (bảng users của Laravel).
 * Mật khẩu được băm bằng bcrypt (thay cho hash_hmac của hệ thống cũ).
 * Sai quá 5 lần / phút thì khóa tạm (chống dò mật khẩu).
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
        ]);

        $khoa = Str::lower($thongTin['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($khoa, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($khoa)]),
            ]);
        }

        if (! Auth::attempt($thongTin, $request->boolean('ghi_nho'))) {
            RateLimiter::hit($khoa, 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($khoa);
        $request->session()->regenerate();

        return redirect()->intended(route('tuyen-sinh.index'));
    }

    public function dangXuat(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
