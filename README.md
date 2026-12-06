# Hệ thống theo dõi học phí — chức năng Quyết toán tiền tuyển sinh (bản demo)

Bản viết lại trên **Laravel 13** (PHP ≥ 8.3), giữ giao diện **AdminLTE 2.4.15 / Bootstrap 3.4.1** (skin-blue, sidebar-mini) của hệ thống cũ.
Chức năng đầu tiên: quyết toán tiền tuyển sinh cho đơn vị liên kết (import danh sách SV → 3 bảng thanh toán → PDF/Excel).

## 1. Cài đặt

Yêu cầu: PHP 8.3+ (bật `zip`, `gd`, `mbstring`, `intl`, `pdo_mysql` hoặc `pdo_sqlite`), Composer 2.

```bash
composer install
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Sửa `.env`:

| Biến | Ý nghĩa |
|---|---|
| `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kết nối MariaDB/MySQL (mặc định là SQLite trong `database/database.sqlite`) |
| `OU_API_GIA_LAP` | `true`: dùng danh sách ĐVLK giả lập (`storage/app/private/ou-api/dvlk-gia-lap.json`). `false`: gọi API thật |
| `OU_API_TOKEN` | Token API của Trường (KHÔNG ghi trong code) |
| `DEMO_EMAIL`, `DEMO_PASSWORD` | Tài khoản demo do seeder tạo; để trống mật khẩu thì hệ thống tự sinh và in ra |

```bash
php artisan migrate --seed      # tạo bảng + tài khoản demo
php artisan serve               # mở http://localhost:8000
```

Triển khai trên IIS: trỏ website vào thư mục `public/` (đã có `public/web.config`, cần module URL Rewrite),
cấp quyền ghi cho `storage/` và `bootstrap/cache/`.

## 2. Kiểm thử

```bash
php artisan test                                   # toàn bộ PHPUnit (Unit + Feature)
php tests/standalone/kiem_tra_logic.php            # kiểm tra nhanh công thức, không cần Composer
php tests/standalone/sinh_mau_so.php > mau.json && node tests/standalone/kiem_tra_js.js mau.json   # đối chiếu JS với PHP
```

## 3. Cấu trúc chính

| Đường dẫn | Nội dung |
|---|---|
| `app/Services/TuyenSinh/TinhToanThanhToan.php` | Toàn bộ công thức tính tiền 3 bảng (không phụ thuộc Laravel) |
| `app/Services/TuyenSinh/SoThanhChu.php` | Đọc số tiền thành chữ ("… đồng chẵn./.") |
| `app/Services/TuyenSinh/DocFileDanhSach.php` | Đọc + kiểm tra file Excel danh sách SV |
| `app/Services/TuyenSinh/ThanhToanTuyenSinhService.php` | Lưu dữ liệu, kiểm tra đủ thông tin, chuyển trạng thái |
| `app/Services/TuyenSinh/XuatExcelThanhToan.php` | Xuất Excel |
| `app/Services/OuApi/OuApiClient.php` | Gọi API Trường (danh sách ĐVLK) |
| `app/Http/Controllers/TuyenSinh/*` | Màn hình và xuất file |
| `resources/views/tuyen-sinh/*` | Giao diện (AdminLTE) và mẫu PDF (`pdf/`) |
| `public/js/tuyen-sinh.js` | Thêm/xóa dòng, tính xem trước, số thành chữ phía trình duyệt |
| `storage/app/private/mau/Mau_DS_SV_tuyen_sinh.xlsx` | File mẫu import cho người dùng tải |
| `database/migrations/2026_12_04_000001_create_tuyen_sinh_tables.php` | 4 bảng của chức năng |

Font PDF: Liberation Serif (cỡ chữ tương đương Times New Roman, đủ dấu tiếng Việt, giấy phép SIL OFL — xem `public/fonts/LICENSE-LiberationSerif.txt`).
