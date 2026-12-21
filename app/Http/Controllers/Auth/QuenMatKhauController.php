<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as LuatMatKhau;
use Illuminate\View\View;

/**
 * Quên mật khẩu / đặt mật khẩu lần đầu: gửi link có hạn 60 phút về email.
 * Admin không bao giờ biết mật khẩu người dùng: "Đặt lại mật khẩu" ở backend cũng chỉ gửi link này.
 */
class QuenMatKhauController extends Controller
{
    public function form(): View
    {
        return view('auth.quen-mat-khau');
    }

    public function gui(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $email = Str::lower(trim($request->email));
        if (User::query()->where('email', $email)->where('hoat_dong', true)->exists()) {
            Password::sendResetLink(['email' => $email]);
        }

        // Luôn báo giống nhau để không lộ email nào có trong hệ thống.
        return back()->with('success', 'Nếu email có trong hệ thống, link đặt mật khẩu đã được gửi. Link có hạn 60 phút.');
    }

    public function formDatLai(Request $request, string $token): View
    {
        return view('auth.dat-lai-mat-khau', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function datLai(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', LuatMatKhau::min(8)->letters()->numbers()],
        ], [], ['password' => 'mật khẩu']);

        $ketQua = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $matKhau) {
            $user->forceFill(['password' => Hash::make($matKhau), 'mat_khau_cu' => null, 'mat_khau_cu_2' => null, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $ketQua === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Đã đặt mật khẩu mới. Mời đăng nhập.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Link đã hết hạn hoặc không đúng. Vui lòng yêu cầu link mới.']);
    }
}
