<?php

use App\Exceptions\NghiepVuException;
use App\Http\Middleware\DangXem;
use App\Http\Middleware\KiemTraHoatDong;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [KiemTraHoatDong::class, DangXem::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('trang-chu'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Lỗi nghiệp vụ (vd "Yêu cầu đã được xử lý") không phải lỗi hệ thống: quay lại trang trước và báo bằng thông báo đỏ.
        $exceptions->render(function (NghiepVuException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'chi_tiet' => $e->chiTiet], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
