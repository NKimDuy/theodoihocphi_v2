<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Tài khoản bị khóa trong lúc đang đăng nhập thì đăng xuất ngay. */
class KiemTraHoatDong
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hoat_dong) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Tài khoản đã bị khóa. Liên hệ quản trị viên.']);
        }

        return $next($request);
    }
}
