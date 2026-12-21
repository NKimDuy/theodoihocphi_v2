<?php
use App\Http\Controllers\TuyenSinh\ThanhToanController;
use App\Http\Controllers\TuyenSinh\XuatFileController;
use App\Http\Controllers\Admin\ApiController;
use App\Http\Controllers\Admin\HeThongController;
use App\Http\Controllers\Admin\NguoiDungController;
use App\Http\Controllers\Admin\NhatKyController;
use App\Http\Controllers\Auth\DangNhapController;
use App\Http\Controllers\Auth\MatKhauController;
use App\Http\Controllers\DanhMuc\DonViController;
use App\Http\Controllers\DanhMuc\LopController;
use App\Http\Controllers\DanhMuc\YeuCauController;
use App\Http\Controllers\HuongDanController;
use App\Http\Controllers\QuyetToan\DoiChieuController;
use App\Http\Controllers\QuyetToan\QuyetToanController;
use App\Http\Controllers\QuyetToan\ThongKeController;
use App\Http\Controllers\QuyetToan\TinhPhieuController;
use App\Http\Controllers\QuyetToan\XuatPhieuController;
use App\Http\Controllers\TraCuu\SinhVienController;
use App\Http\Controllers\TraCuu\TraCuuController;
use App\Http\Controllers\Auth\QuenMatKhauController;
use App\Http\Controllers\TrangChuController;
use App\Http\Middleware\ChiAdmin;
use App\Http\Middleware\ChiNoiBo;
use Illuminate\Support\Facades\Route;

Route::pattern('phieu', '[0-9]+');
Route::pattern('loai', 'hoc-phi|thi');
Route::pattern('thanhToan', '[0-9]+');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [DangNhapController::class, 'form'])->name('login');
    Route::post('/dang-nhap', [DangNhapController::class, 'dangNhap'])->middleware('throttle:20,1')->name('login.post');
    Route::get('/quen-mat-khau', [QuenMatKhauController::class, 'form'])->name('password.request');
    Route::post('/quen-mat-khau', [QuenMatKhauController::class, 'gui'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [QuenMatKhauController::class, 'formDatLai'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [QuenMatKhauController::class, 'datLai'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/dang-xuat', [DangNhapController::class, 'dangXuat'])->name('logout');
    Route::get('/', [TrangChuController::class, 'index'])->name('trang-chu');
    Route::post('/dang-xem', [TrangChuController::class, 'doiDangXem'])->name('dang-xem.doi');

    Route::get('/mat-khau', [MatKhauController::class, 'form'])->name('mat-khau.form');
    Route::post('/mat-khau', [MatKhauController::class, 'doi'])->name('mat-khau.doi');

     // Quyết toán tuyển sinh (bản demo cũ, vẫn dùng giao diện AdminLTE 2)
    Route::middleware(ChiNoiBo::class)->prefix('quyet-toan-tuyen-sinh')->name('tuyen-sinh.')->group(function () {
        Route::get('/', [ThanhToanController::class, 'index'])->name('index');
        Route::get('/file-mau', [XuatFileController::class, 'fileMau'])->name('file-mau');
        Route::get('/tao-moi', [ThanhToanController::class, 'create'])->name('create');
        Route::post('/', [ThanhToanController::class, 'store'])->name('store');
        Route::get('/{thanhToan}', [ThanhToanController::class, 'show'])->name('show');
        Route::put('/{thanhToan}', [ThanhToanController::class, 'update'])->name('update');
        Route::delete('/{thanhToan}', [ThanhToanController::class, 'destroy'])->name('destroy');
        Route::post('/{thanhToan}/nhap-lai-danh-sach', [ThanhToanController::class, 'nhapLai'])->name('nhap-lai');
        Route::get('/{thanhToan}/pdf/{bang}', [XuatFileController::class, 'pdf'])->whereIn('bang', ['1', '2', '3', 'tat-ca'])->name('pdf');
        Route::get('/{thanhToan}/excel', [XuatFileController::class, 'excel'])->name('excel');
    });

    Route::get('/huong-dan', [HuongDanController::class, 'index'])->name('huong-dan.index');
    Route::get('/huong-dan/{vaiTro}/{bai}', [HuongDanController::class, 'show'])->where(['vaiTro' => '[a-z-]+', 'bai' => '[a-z0-9-]+'])->name('huong-dan.show');

    // ---------------- Tra cứu
    Route::get('/tra-cuu', [TraCuuController::class, 'index'])->name('tra-cuu.index');
    Route::get('/tra-cuu/lop/{maLop}', [TraCuuController::class, 'lop'])->name('tra-cuu.lop');
    Route::get('/tra-cuu/mon', [TraCuuController::class, 'mon'])->name('tra-cuu.mon');
    Route::get('/tra-cuu/xuat/{bang}/{dinhDang}', [TraCuuController::class, 'xuat'])->whereIn('dinhDang', ['pdf', 'excel'])->name('tra-cuu.xuat');

    Route::get('/sinh-vien', [SinhVienController::class, 'tim'])->name('sinh-vien.tim');
    Route::get('/sinh-vien/{mssv}', [SinhVienController::class, 'show'])->where('mssv', '[A-Za-z0-9]+')->name('sinh-vien.show');
    Route::get('/sinh-vien/{mssv}/xuat/{dinhDang}', [SinhVienController::class, 'xuat'])->where('mssv', '[A-Za-z0-9]+')->whereIn('dinhDang', ['pdf', 'excel'])->name('sinh-vien.xuat');

    Route::get('/doi-chieu', [DoiChieuController::class, 'index'])->name('doi-chieu.index');
    Route::post('/doi-chieu', [DoiChieuController::class, 'chuanBi'])->name('doi-chieu.chuan-bi');

    // ---------------- Tính (chung cho tạo phiếu, bổ sung, tính lại, đối chiếu)
    Route::get('/tinh/{ma}', [TinhPhieuController::class, 'tai'])->name('tinh.tai');
    Route::post('/tinh/{ma}/phan', [TinhPhieuController::class, 'taiPhan'])->name('tinh.tai-phan');
    Route::post('/tinh/{ma}', [TinhPhieuController::class, 'tinh'])->name('tinh.tinh');
    Route::get('/tinh/{ma}/ket-qua', [TinhPhieuController::class, 'xemTruoc'])->name('tinh.xem-truoc');
    Route::post('/tinh/{ma}/luu', [TinhPhieuController::class, 'luu'])->name('tinh.luu');
    Route::get('/tinh/{ma}/xuat/{dinhDang}', [XuatPhieuController::class, 'ketQuaTinh'])->whereIn('dinhDang', ['pdf', 'excel'])->name('tinh.xuat');

    // ---------------- Quyết toán
    Route::get('/quyet-toan/{loai}', [QuyetToanController::class, 'index'])->name('quyet-toan.index');
    Route::get('/quyet-toan/{loai}/tao', [QuyetToanController::class, 'create'])->name('quyet-toan.create');
    Route::post('/quyet-toan/{loai}/tao', [QuyetToanController::class, 'chuanBi'])->name('quyet-toan.chuan-bi');
    Route::get('/phieu/{phieu}', [QuyetToanController::class, 'show'])->name('quyet-toan.show');
    Route::post('/phieu/{phieu}/hanh-dong', [QuyetToanController::class, 'hanhDong'])->name('quyet-toan.hanh-dong');
    Route::delete('/phieu/{phieu}', [QuyetToanController::class, 'xoa'])->name('quyet-toan.xoa');
    Route::put('/phieu/{phieu}/ghi-chu', [QuyetToanController::class, 'ghiChu'])->name('quyet-toan.ghi-chu');
    Route::post('/phieu/{phieu}/tinh-lai', [QuyetToanController::class, 'tinhLai'])->name('quyet-toan.tinh-lai');
    Route::post('/phieu/{phieu}/bo-sung', [QuyetToanController::class, 'boSung'])->name('quyet-toan.bo-sung');
    Route::post('/phieu/{phieu}/khoan', [QuyetToanController::class, 'themKhoan'])->name('quyet-toan.khoan.them');
    Route::put('/phieu/{phieu}/khoan/{khoan}', [QuyetToanController::class, 'suaKhoan'])->name('quyet-toan.khoan.sua');
    Route::delete('/phieu/{phieu}/khoan/{khoan}', [QuyetToanController::class, 'xoaKhoan'])->name('quyet-toan.khoan.xoa');
    Route::get('/phieu/{phieu}/xuat/{mau}/{dinhDang}', [XuatPhieuController::class, 'phieu'])
        ->whereIn('mau', ['quyet-toan', 'danh-sach', 'khong-tinh'])->whereIn('dinhDang', ['pdf', 'excel'])->name('quyet-toan.xuat');

    Route::get('/thong-ke', [ThongKeController::class, 'index'])->name('thong-ke.index');

    // ---------------- Danh mục (kế toán xem, admin sửa)
    Route::middleware(ChiNoiBo::class)->prefix('danh-muc')->name('danh-muc.')->group(function () {
        Route::get('/don-vi', [DonViController::class, 'index'])->name('don-vi.index');
        Route::get('/don-vi/{donVi}', [DonViController::class, 'show'])->name('don-vi.show');
        Route::get('/lop', [LopController::class, 'index'])->name('lop.index');
        Route::get('/lop/{maLop}', [LopController::class, 'show'])->name('lop.show');

        Route::middleware(ChiAdmin::class)->group(function () {
            Route::post('/don-vi/dong-bo', [DonViController::class, 'dongBo'])->name('don-vi.dong-bo');
            Route::post('/don-vi', [DonViController::class, 'store'])->name('don-vi.store');
            Route::put('/don-vi/{donVi}', [DonViController::class, 'update'])->name('don-vi.update');
            Route::post('/lop/dong-bo', [LopController::class, 'dongBo'])->name('lop.dong-bo');
            Route::post('/lop/gan', [LopController::class, 'gan'])->name('lop.gan');
            Route::post('/lop/sao-chep', [LopController::class, 'saoChep'])->name('lop.sao-chep');
            Route::put('/phan-cong/{phanCong}', [LopController::class, 'suaPhanCong'])->name('lop.sua-phan-cong');
            Route::delete('/phan-cong/{phanCong}', [LopController::class, 'xoaPhanCong'])->name('lop.xoa-phan-cong');
        });
    });

    Route::middleware(ChiNoiBo::class)->group(function () {
        Route::get('/yeu-cau', [YeuCauController::class, 'index'])->name('yeu-cau.index');
        Route::post('/yeu-cau', [YeuCauController::class, 'store'])->name('yeu-cau.store');
        Route::post('/yeu-cau/{yeuCau}/duyet', [YeuCauController::class, 'duyet'])->middleware(ChiAdmin::class)->name('yeu-cau.duyet');
        Route::post('/yeu-cau/{yeuCau}/tu-choi', [YeuCauController::class, 'tuChoi'])->middleware(ChiAdmin::class)->name('yeu-cau.tu-choi');
    });

    // ---------------- Quản trị
    Route::middleware(ChiAdmin::class)->prefix('quan-tri')->name('admin.')->group(function () {
        Route::get('/nguoi-dung', [NguoiDungController::class, 'index'])->name('nguoi-dung.index');
        Route::get('/nguoi-dung/tao', [NguoiDungController::class, 'create'])->name('nguoi-dung.create');
        Route::post('/nguoi-dung', [NguoiDungController::class, 'store'])->name('nguoi-dung.store');
        Route::get('/nguoi-dung/{nguoiDung}', [NguoiDungController::class, 'edit'])->name('nguoi-dung.edit');
        Route::put('/nguoi-dung/{nguoiDung}', [NguoiDungController::class, 'update'])->name('nguoi-dung.update');
        Route::post('/nguoi-dung/{nguoiDung}/khoa', [NguoiDungController::class, 'khoa'])->name('nguoi-dung.khoa');
        Route::post('/nguoi-dung/{nguoiDung}/dat-lai-mat-khau', [NguoiDungController::class, 'datLaiMatKhau'])->name('nguoi-dung.dat-lai');
        Route::post('/nguoi-dung/{nguoiDung}/dang-nhap-thay', [NguoiDungController::class, 'dangNhapThay'])->name('nguoi-dung.dang-nhap-thay');
        Route::post('/nguoi-dung/quyen-hang-loat', [NguoiDungController::class, 'quyenHangLoat'])->name('nguoi-dung.quyen-hang-loat');
        Route::get('/bang-quyen', [NguoiDungController::class, 'bangQuyen'])->name('bang-quyen');

        Route::get('/api', [ApiController::class, 'index'])->name('api.index');
        Route::post('/api/goi', [ApiController::class, 'goi'])->name('api.goi');
        Route::post('/api/kiem-tra-nhanh', [ApiController::class, 'kiemTraNhanh'])->name('api.kiem-tra-nhanh');

        Route::get('/nhat-ky', [NhatKyController::class, 'index'])->name('nhat-ky.index');

        Route::get('/he-thong', [HeThongController::class, 'index'])->name('he-thong.index');
        Route::put('/he-thong/cau-hinh', [HeThongController::class, 'luuCauHinh'])->name('he-thong.cau-hinh');
        Route::post('/he-thong/bao-tri', [HeThongController::class, 'baoTri'])->name('he-thong.bao-tri');
        Route::post('/he-thong/xoa-cache', [HeThongController::class, 'xoaCache'])->name('he-thong.xoa-cache');
    });

    // Thoát "đăng nhập thay" (không nằm trong nhóm admin vì lúc đó đang là người khác).
    Route::post('/quan-tri/thoi-dang-nhap-thay', [NguoiDungController::class, 'thoiDangNhapThay'])->name('admin.nguoi-dung.thoi-dang-nhap-thay');
});
