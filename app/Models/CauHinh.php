<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Cấu hình chung dạng tên – giá trị. Đọc qua CauHinh::lay('ten', mặc định). */
class CauHinh extends Model
{
    protected $table = 'cau_hinh';

    protected $primaryKey = 'ten';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['ten', 'gia_tri'];

    /** Các mục cấu hình và giá trị mặc định (theo mẫu PDF của hệ thống cũ). */
    public const MAC_DINH = [
        'ky_quyet_toan_cv_1' => 'HIỆU TRƯỞNG',
        'ky_quyet_toan_ten_1' => 'Nguyễn Minh Hà',
        'ky_quyet_toan_cv_2' => 'KẾ TOÁN TRƯỞNG',
        'ky_quyet_toan_ten_2' => 'Nguyễn Tấn Lượng',
        'ky_danh_sach_cv_1' => "KT. HIỆU TRƯỞNG\nPHÓ HIỆU TRƯỞNG",
        'ky_danh_sach_ten_1' => 'Lê Xuân Trường',
        'ky_danh_sach_cv_2' => 'TRƯỞNG PHÒNG TC-KT',
        'ky_danh_sach_ten_2' => 'Nguyễn Tấn Lượng',
        'ky_danh_sach_cv_3' => 'NGƯỜI LẬP BẢNG',
        'ky_danh_sach_ten_3' => 'Võ Thị Mỹ Vân',
        'email_gui_thong_bao' => '',
    ];

    public const NHAN = [
        'ky_quyet_toan_cv_1' => 'Bảng quyết toán – chức danh người ký 1',
        'ky_quyet_toan_ten_1' => 'Bảng quyết toán – họ tên người ký 1',
        'ky_quyet_toan_cv_2' => 'Bảng quyết toán – chức danh người ký 2',
        'ky_quyet_toan_ten_2' => 'Bảng quyết toán – họ tên người ký 2',
        'ky_danh_sach_cv_1' => 'Danh sách đóng tiền – chức danh người ký 1',
        'ky_danh_sach_ten_1' => 'Danh sách đóng tiền – họ tên người ký 1',
        'ky_danh_sach_cv_2' => 'Danh sách đóng tiền – chức danh người ký 2',
        'ky_danh_sach_ten_2' => 'Danh sách đóng tiền – họ tên người ký 2',
        'ky_danh_sach_cv_3' => 'Danh sách đóng tiền – chức danh người ký 3',
        'ky_danh_sach_ten_3' => 'Danh sách đóng tiền – họ tên người ký 3',
        'email_gui_thong_bao' => 'Email nhận bản sao thông báo (để trống nếu không cần)',
    ];

    public static function lay(string $ten): string
    {
        $tatCa = Cache::rememberForever('cau_hinh', fn () => self::query()->pluck('gia_tri', 'ten')->all());

        return (string) ($tatCa[$ten] ?? self::MAC_DINH[$ten] ?? '');
    }

    public static function ghi(array $giaTri): void
    {
        foreach ($giaTri as $ten => $gt) {
            if (array_key_exists($ten, self::MAC_DINH)) {
                self::query()->updateOrCreate(['ten' => $ten], ['gia_tri' => $gt]);
            }
        }
        Cache::forget('cau_hinh');
    }

    /** Người ký chép vào phiếu khi Hoàn tất. */
    public static function nguoiKyHienTai(): array
    {
        return [
            'quyet_toan' => [
                ['chuc_vu' => self::lay('ky_quyet_toan_cv_1'), 'ho_ten' => self::lay('ky_quyet_toan_ten_1')],
                ['chuc_vu' => self::lay('ky_quyet_toan_cv_2'), 'ho_ten' => self::lay('ky_quyet_toan_ten_2')],
            ],
            'danh_sach' => [
                ['chuc_vu' => self::lay('ky_danh_sach_cv_1'), 'ho_ten' => self::lay('ky_danh_sach_ten_1')],
                ['chuc_vu' => self::lay('ky_danh_sach_cv_2'), 'ho_ten' => self::lay('ky_danh_sach_ten_2')],
                ['chuc_vu' => self::lay('ky_danh_sach_cv_3'), 'ho_ten' => self::lay('ky_danh_sach_ten_3')],
            ],
        ];
    }
}
