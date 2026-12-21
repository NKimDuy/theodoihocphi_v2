<?php

namespace App\Services\OuApi;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Storage;

/**
 * Gọi API của Trường Đại học Mở TP.HCM (thay cho db/api.php + db/connectAPI.php của hệ thống cũ).
 *
 * Khác với hệ thống cũ:
 *  - Token đọc từ .env (OU_API_TOKEN), không viết cứng trong code.
 *  - Mặc định KIỂM TRA chứng chỉ SSL (hệ thống cũ tắt CURLOPT_SSL_VERIFYPEER).
 *  - Có thời gian chờ tối đa (timeout) và cache kết quả để không gọi API liên tục.
 */
class OuApiClient
{
    private const CACHE_DVLK = 'ou_api.danh_sach_dvlk';
    private const CACHE_LOP = 'ou_api.danh_sach_lop';

    /**
     * Danh sách đơn vị liên kết (endpoint /hdmdp), sắp xếp theo tên.
     *
     * @return list<array{ma:string, ten:string}>
     *
     * @throws OuApiException
     */
    public function danhSachDonViLienKet(): array
    {
        $cauHinh = config('services.ou_api');
        $layDanhSach = fn () => $this->chuanHoaDvlk($this->goi('hdmdp'));
        if ($cauHinh['gia_lap']) {
            return $layDanhSach();
        }

        return Cache::remember(self::CACHE_DVLK, now()->addMinutes($cauHinh['cache_phut']), $layDanhSach);
    }

    public function danhSachLop(): array
    {
        $cauHinh = config('services.ou_api');

        $layDanhSach = fn () => $this->chuanHoaLop($this->goi('dslopdp'));
        if ($cauHinh['gia_lap']) {
            return $layDanhSach();
        }

        return Cache::remember(self::CACHE_LOP, now()->addMinutes($cauHinh['cache_phut']), $layDanhSach);
    }

    /** 
     * Danh sách SV của một lớp trong một học kỳ. API: com/getdssvhkbylop 
     * type truyền vào kqdkmh trả về kết quả đkmh học kỳ, bỏ trống sẽ lấy theo lớp sinh viên
     */
    public function danhSachSvTheoLopHk(string $nhhk, string $maLop, ?string $type = null, string $maDvpc = 'TX'): array
    {
        return $this->goi('com/getdssvhkbylop', [
            'madvpc' => $maDvpc,
            'nhhk'   => $nhhk,
            'malop'  => $maLop,
            'type'   => $type,
        ]);
    }

    /** 
     * Thời khóa biểu (các môn mở) của ĐVLK trong một học kỳ. API: tkblopdp 
     * Nếu type truyền vào dslop thì chỉ lấy ds lớp được mở tại địa phương, bỏ trống sẽ lấy thông tin TKB
     */
    public function thoiKhoaBieuDonVi(string $nhhk, string $maDp, ?string $maLop = null, ?string $type = null): array
    {
        return $this->goi('tkblopdp', [
            'nhhk'  => $nhhk,
            'madp'  => $maDp,
            'malop' => $maLop,
            'type'  => $type,
        ]);
    }

    /** Danh sách SV đăng ký một nhóm môn học. API: dkmh/dssv_mh_nh */
    public function danhSachSvNhomLop(string $nhhk, string $maMh, string $maNh, string $maDvpc = 'TX'): array
    {
        return $this->goi('dkmh/dssv_mh_nh', [
            'madvpc' => $maDvpc,
            'nhhk'   => $nhhk,
            'mamh'   => $maMh,
            'manh'   => $maNh,
        ]);
    }

    /** Thông tin cơ bản của một SV. API: student/basicinfo */
    public function thongTinSv(string $mssv): array
    {
        return $this->goi('student/basicinfo', ['masv' => $mssv]);
    }

    /** Các môn SV đã đăng ký trong một học kỳ. API: student/gettkb */
    public function monHocSvDangKy(string $mssv, string $nhhk): array
    {
        return $this->goi('student/gettkb', [
            'nhhk' => $nhhk,
            'masv' => $mssv,
        ]);
    }

    /** Hóa đơn học phí của SV. API: student/hoadonhp (dữ liệu tiền: không cache) */
    public function hoaDonHocPhiSv(string $mssv, ?string $nhhk = null, ?string $soGbhp = null, string $all = '1', string $ttmh = '1'): array
    {
        return $this->goi('student/hoadonhp', [
            'masv'   => $mssv,
            'all'    => $all,
            'nhhk'   => $nhhk,
            'ttmh'   => $ttmh,
            'sogbhp' => $soGbhp,
        ]);
    }

    /** Học phí theo ĐVLK trong một học kỳ. API: qltv/hptheodp (dữ liệu nén) */
    public function hocPhiTheoDonVi(string $nhhk, string $maDp): array
    {
        return $this->goi('qltv/hptheodp', [
            'nhhk' => $nhhk,
            'madp' => $maDp,
        ], giaiNen: true);
    }

    /** Học phí tổ thi trực tuyến của ĐVLK theo học kỳ (quyết toán thi). API: qltv/hptheodpdaterangenhomthi (dữ liệu nén) */
    public function hocPhiToThiTheoHocKy(string $nhhk, string $maDp, string $maDvpc = 'TT'): array
    {
        return $this->goi('qltv/hptheodpdaterangenhomthi', [
            'nhhk'   => $nhhk,
            'madp'   => $maDp,
            'madvpc' => $maDvpc,
        ], giaiNen: true);
    }

    /** Hóa đơn học phí sinh viêm theo khoảng ngày */
    public function hocPhiDongTheoKhoangNgay(string $maDp, string $tuNgay, string $denNgay, string $maDvpc = 'TX'): array
    {
        return $this->goi('qltv/hptheodpdaterangev1', [
            'madvpc'   => $maDvpc,
            'fromdate' => $tuNgay,
            'todate'   => $denNgay,
            'madp'     => $maDp,
        ], giaiNen: true);
    }

    /** Tìm một đơn vị theo mã; trả về null nếu không có. */
    public function timDonVi(string $ma): ?array
    {
        foreach ($this->danhSachDonViLienKet() as $dv) {
            if ($dv['maDp'] === $ma) {
                return $dv;
            }
        }

        return null;
    }

    private function goi(string $duongDan, array $thamSo = [], bool $giaiNen = false): array
    {
        $cauHinh = config('services.ou_api');

        if ($cauHinh['gia_lap'])
            return $this->docGiaLap($duongDan);

        if (empty($cauHinh['token']))
            throw new OuApiException('Chưa cấu hình OU_API_TOKEN trong file .env');

        try {
            $phanHoi = Http::withToken($cauHinh['token'])
                ->acceptJson()
                ->timeout($cauHinh['timeout'])
                ->withOptions(['verify' => $cauHinh['verify_ssl']])
                ->get(rtrim($cauHinh['base_url'], '/').'/'.$duongDan, $thamSo);
        } catch (ConnectionException $e) {
            throw new OuApiException('Không kết nối được API của Trường: '.$e->getMessage(), 0, $e);
        }

        if (! $phanHoi->successful()) {
            throw new OuApiException("API {$duongDan} trả về lỗi HTTP {$phanHoi->status()}.");
        }

        $json = $phanHoi->json();
        if (! is_array($json) || ! array_key_exists('data', $json)) {
            throw new OuApiException("API {$duongDan} trả về dữ liệu không đúng định dạng.");
        }

        if ($giaiNen) {
            return $this->giaiNen($json['data'], $duongDan);
        }

        return is_array($json['data']) ? $json['data'] : [];
    }

    private function giaiNen(mixed $data, string $duongDan): array
    {
        if (! function_exists('bzdecompress')) {
            throw new OuApiException('Máy chủ chưa bật tiện ích PHP bz2 (extension=bz2 trong php.ini).');
        }

        $nhiPhan = base64_decode((string) $data, true);
        $chuoiJson = $nhiPhan === false ? false : bzdecompress($nhiPhan);
        if (! is_string($chuoiJson)) {
            throw new OuApiException("Không giải nén được dữ liệu của API {$duongDan}.");
        }

        $mang = json_decode($chuoiJson, true);
        if (! is_array($mang)) {
            throw new OuApiException("Dữ liệu giải nén của API {$duongDan} không phải JSON hợp lệ.");
        }

        return $mang;
    }
    
    private function docGiaLap(string $duongDan): array
    {
        $tenFile = 'ou-api/' . str_replace('/', '__', $duongDan) . '.json';

        if (! Storage::disk('local')->exists($tenFile)) {
            throw new OuApiException("Đang bật giả lập nhưng chưa có file storage/app/private/{$tenFile}.");
        }

        $noiDung = Storage::disk('local')->get($tenFile);
        $data = json_decode((string) $noiDung, true);

        if (! is_array($data)) {
            throw new OuApiException("Không đọc được file giả lập {$tenFile}");
        }

        return $data;
    }
    
    private function chuanHoaDuLieuTraVeTuApi(mixed $value): string 
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    private function sapXepDuLieuTraVeTuApi(array $ds, string $giaTriSapXep): array
    {
        $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        usort($ds, fn ($a, $b) => $collator ? $collator->compare($a[$giaTriSapXep], $b[$giaTriSapXep]) : strcmp($a[$giaTriSapXep], $b[$giaTriSapXep]));
        
        return $ds;
    }

    /** Bỏ dòng thiếu, bỏ khoảng trắng thừa, sắp xếp theo tên tiếng Việt. */
    private function chuanHoaDvlk(array $ds): array
    {
        $ds = array_values(array_filter(array_map(fn ($d) => [
            'maDp' => $this->chuanHoaDuLieuTraVeTuApi($d['MaDP'] ?? null),
            'tenDp' => $this->chuanHoaDuLieuTraVeTuApi($d['TenDP'] ?? null),
        ], $ds), fn ($d) => $d['maDp'] !== '' && $d['tenDp'] !== '') ?? null);

        return $this->sapXepDuLieuTraVeTuApi($ds, 'tenDp');
    }

    /** Bỏ dòng thiếu, bỏ khoảng trắng thừa, sắp xếp theo tên tiếng Việt. */
    private function chuanHoaLop(array $ds): array
    {
        $ds = array_values(
            array_filter(
                array_map(fn ($d) => [
                    'maLop' => $this->chuanHoaDuLieuTraVeTuApi($d['MaLop'] ?? null),
                    'tenLop' => $this->chuanHoaDuLieuTraVeTuApi($d['TenLop'] ?? null),
                    'nienKhoa' => $this->chuanHoaDuLieuTraVeTuApi($d['NienKhoa'] ?? null),
                    'maHe' => $this->chuanHoaDuLieuTraVeTuApi($d['MaHe'] ?? null),
                    'tenHe' => $this->chuanHoaDuLieuTraVeTuApi($d['TenHe'] ?? null),
                    'tenNganh' => $this->chuanHoaDuLieuTraVeTuApi($d['TenNgChng'] ?? null),
                    'maDp' => $this->chuanHoaDuLieuTraVeTuApi($d['MaDP'] ?? null),
                    'tenDp' => $this->chuanHoaDuLieuTraVeTuApi($d['TenDP'] ?? null),
                ], $ds), fn ($d) => $d['maLop'] !== '' && $d['tenLop'] !== '' 
            )
        );

        return $this->sapXepDuLieuTraVeTuApi($ds, 'tenLop');
    }
}
