<?php

namespace App\Http\Middleware;

use App\Support\LuaChon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Đưa "đang xem" (đơn vị + học kỳ đã chọn, đã nhớ) vào mọi view để hiện ở thanh đầu trang. */
class DangXem
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            View::share('dangXem', LuaChon::hienTai($request, $user));
        }

        return $next($request);
    }
}
