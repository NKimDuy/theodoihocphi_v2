<?php

use App\Http\Controllers\Auth\DangNhapController;
use App\Http\Controllers\TuyenSinh\ThanhToanController;
use App\Http\Controllers\TuyenSinh\XuatFileController;
use Illuminate\Support\Facades\Route;

// Mã bộ bảng thanh toán trên URL chỉ là số (để không nhầm với /file-mau, /tao-moi)
Route::pattern('thanhToan', '[0-9]+');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [DangNhapController::class, 'form'])->name('login');
    Route::post('/dang-nhap', [DangNhapController::class, 'dangNhap'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/dang-xuat', [DangNhapController::class, 'dangXuat'])->name('logout');

    Route::redirect('/', '/quyet-toan-tuyen-sinh');

    // Quyết toán tiền tuyển sinh cho đơn vị liên kết
    Route::prefix('quyet-toan-tuyen-sinh')->name('tuyen-sinh.')->group(function () {
        Route::get('/', [ThanhToanController::class, 'index'])->name('index');
        Route::get('/file-mau', [XuatFileController::class, 'fileMau'])->name('file-mau');
        Route::get('/tao-moi', [ThanhToanController::class, 'create'])->name('create');
        Route::post('/', [ThanhToanController::class, 'store'])->name('store');

        Route::get('/{thanhToan}', [ThanhToanController::class, 'show'])->name('show');
        Route::put('/{thanhToan}', [ThanhToanController::class, 'update'])->name('update');
        Route::delete('/{thanhToan}', [ThanhToanController::class, 'destroy'])->name('destroy');
        Route::post('/{thanhToan}/nhap-lai-danh-sach', [ThanhToanController::class, 'nhapLai'])->name('nhap-lai');

        Route::get('/{thanhToan}/pdf/{bang}', [XuatFileController::class, 'pdf'])
            ->whereIn('bang', ['1', '2', '3', 'tat-ca'])->name('pdf');
        Route::get('/{thanhToan}/excel', [XuatFileController::class, 'excel'])->name('excel');
    });
});
