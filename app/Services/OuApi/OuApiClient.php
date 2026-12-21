<?php

namespace App\Services\OuApi;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Gọi 11 API của Trường (thay db/api.php + db/connectAPI.php cũ).
 *
 *  - Token đọc từ .env (OU_API_TOKEN), không viết trong code.
 *  - Mặc định kiểm tra chứng chỉ SSL; có thời gian chờ tối đa.
 *  - Chế độ giả lập (OU_API_GIA_LAP=true): không gọi mạng, lấy dữ liệu từ GiaLapOuApi (dữ liệu bịa, không phải SV thật).
 *  - Hàm trả về dữ liệu tiền (hóa đơn, học phí) KHÔNG cache ở đây; nơi gọi tự quyết định.
 */
class OuApiClient
{
    /** Dữ liệu thô (đã giải nén) của lần gọi gần nhất. Trang "Kiểm tra API" dùng để hiện. */
    public mixed $duLieuThoCuoi = null;

    public function __construct(private ?GiaLapOuApi $giaLap = null)
    {
    }

    // ---------------------------------------------------------------- Danh mục

    /**
     * Danh sách đơn vị liên kết (hdmdp), sắp theo tên.
     *
     * @return list<array{maDp: string, tenDp: string}>
     */
    public function danhSachDonViLienKet(): array
    {
        return $this->nhoCache('ou_api.hdmdp', fn () => $this->sapXep(
            $this->chuanHoaDanhSach($this->goi('hdmdp'), fn ($d) => [
                'maDp' => $this->chuoi($d['MaDP'] ?? null),
                'tenDp' => $this->chuoi($d['TenDP'] ?? null),
            ], ['maDp', 'tenDp']),
            'tenDp'
        ));
    }

    /**
     * Tìm 1 đơn vị liên kết theo mã (dùng cho phần tuyển sinh). Không thấy thì trả về null.
     *
     * @return array{maDp: string, tenDp: string}|null
     */
    public function timDonVi(string $ma): ?array
    {
        foreach ($this->danhSachDonViLienKet() as $dv) {
            if ($dv['maDp'] === $ma) {
                return $dv;
            }
        }

        return null;
    }

    /**
     * Danh sách lớp (dslopdp). Không truyền tham số thì trả về mọi lớp.
     *
     * @return list<array{maLop: string, tenLop: string, nienKhoa: string, maHe: string, tenHe: string, tenNganh: string, maDp: string, tenDp: string}>
     */
    public function danhSachLop(?string $maDp = null, ?string $maLop = null): array
    {
        $khoa = 'ou_api.dslopdp.'.($maDp ?? '*').'.'.($maLop ?? '*');

        return $this->nhoCache($khoa, fn () => $this->sapXep(
            $this->chuanHoaDanhSach($this->goi('dslopdp', ['madp' => $maDp, 'malop' => $maLop]), fn ($d) => [
                'maLop' => $this->chuoi($d['MaLop'] ?? null),
                'tenLop' => $this->chuoi($d['TenLop'] ?? null),
                'nienKhoa' => $this->chuoi($d['NienKhoa'] ?? null),
                'maHe' => strtoupper($this->chuoi($d['MaHe'] ?? null)),
                'tenHe' => $this->chuoi($d['TenHe'] ?? null),
                'tenNganh' => $this->chuoi($d['TenNganh'] ?? null),
                'maDp' => $this->chuoi($d['MaDP'] ?? null),
                'tenDp' => $this->chuoi($d['TenDP'] ?? null),
            ], ['maLop']),
            'maLop'
        ));
    }

    // ---------------------------------------------------------------- Tiền (không cache)

    /** Hóa đơn đã đóng tiền trong khoảng ngày (dd/mm/yyyy). API qltv/hptheodpdaterangev1, dữ liệu nén. */
    public function hocPhiDongTheoKhoangNgay(string $maDp, string $tuNgay, string $denNgay, string $maDvpc = 'TX'): array
    {
        return $this->goi('qltv/hptheodpdaterangev1', [
            'madvpc' => $maDvpc, 'fromdate' => $tuNgay, 'todate' => $denNgay, 'madp' => $maDp,
        ], giaiNen: true);
    }

    /** Học phí tổ thi trực tuyến theo học kỳ, theo đơn vị nơi thi. API qltv/hptheodpdaterangenhomthi, dữ liệu nén. */
    public function hocPhiToThiTheoHocKy(string $nhhk, string $maDp, string $maDvpc = 'TT'): array
    {
        return $this->goi('qltv/hptheodpdaterangenhomthi', ['nhhk' => $nhhk, 'madp' => $maDp, 'madvpc' => $maDvpc], giaiNen: true);
    }

    /** Hóa đơn (cả chưa đóng) của đơn vị trong học kỳ. API qltv/hptheodp, dữ liệu nén. */
    public function hocPhiTheoDonVi(string $nhhk, string $maDp): array
    {
        return $this->goi('qltv/hptheodp', ['nhhk' => $nhhk, 'madp' => $maDp], giaiNen: true);
    }

    /** Hóa đơn học phí của một SV. API student/hoadonhp. */
    public function hoaDonHocPhiSv(string $mssv, ?string $nhhk = null, ?string $soGbhp = null, string $all = '1', string $ttmh = '1'): array
    {
        return $this->goi('student/hoadonhp', ['masv' => $mssv, 'all' => $all, 'nhhk' => $nhhk, 'ttmh' => $ttmh, 'sogbhp' => $soGbhp]);
    }

    // ---------------------------------------------------------------- Đào tạo

    /** Thời khóa biểu (môn, nhóm) mở tại đơn vị trong học kỳ. API tkblopdp. */
    public function thoiKhoaBieuDonVi(string $nhhk, string $maDp, ?string $maLop = null, ?string $type = null): array
    {
        return $this->goi('tkblopdp', ['nhhk' => $nhhk, 'madp' => $maDp, 'malop' => $maLop ?? '', 'type' => $type ?? '']);
    }

    /** SV của một lớp trong học kỳ; type = 'kqdkmh' chỉ lấy SV có đăng ký. API com/getdssvhkbylop. */
    public function danhSachSvTheoLopHk(string $nhhk, string $maLop, ?string $type = null, string $maDvpc = 'TX'): array
    {
        return $this->goi('com/getdssvhkbylop', ['madvpc' => $maDvpc, 'nhhk' => $nhhk, 'malop' => $maLop, 'type' => $type ?? '']);
    }

    /** SV đăng ký một nhóm môn. API dkmh/dssv_mh_nh. */
    public function danhSachSvNhomLop(string $nhhk, string $maMh, string $maNh, string $maDvpc = 'TX'): array
    {
        return $this->goi('dkmh/dssv_mh_nh', ['madvpc' => $maDvpc, 'nhhk' => $nhhk, 'mamh' => $maMh, 'manh' => $maNh]);
    }

    /** Thông tin cơ bản của SV. API student/basicinfo. */
    public function thongTinSinhVien(string $mssv): array
    {
        return $this->goi('student/basicinfo', ['masv' => $mssv]);
    }

    /** Môn SV đăng ký trong học kỳ. API student/gettkb. */
    public function monHocSvDangKy(string $mssv, string $nhhk): array
    {
        return $this->goi('student/gettkb', ['nhhk' => $nhhk, 'masv' => $mssv]);
    }

    // ---------------------------------------------------------------- Tiện ích

    /** Định dạng ngày cho tham số API: dd/mm/yyyy. */
    public static function ngayApi(CarbonImmutable $ngay): string
    {
        return $ngay->format('d/m/Y');
    }

    public function dangGiaLap(): bool
    {
        return (bool) config('services.ou_api.gia_lap');
    }

    /**
     * Gọi một API GET của Trường, trả về phần "data".
     *
     * @throws OuApiException
     */
    private function goi(string $duongDan, array $thamSo = [], bool $giaiNen = false): array
    {
        // Laravel không gửi tham số null; giữ chuỗi rỗng ('') nếu API cần có mặt tham số.
        $thamSo = array_filter($thamSo, fn ($v) => $v !== null);
        $cauHinh = config('services.ou_api');

        if ($cauHinh['gia_lap']) {
            $data = ($this->giaLap ??= app(GiaLapOuApi::class))->tra($duongDan, $thamSo);
            $this->duLieuThoCuoi = $data;

            return $data;
        }

        if (empty($cauHinh['token'])) {
            throw new OuApiException('Chưa cấu hình OU_API_TOKEN trong file .env.');
        }

        try {
            $phanHoi = Http::withToken($cauHinh['token'])
                ->acceptJson()
                ->timeout($cauHinh['timeout'])
                ->retry(2, 1000, throw: false)
                ->withOptions(['verify' => $cauHinh['verify_ssl']])
                ->get(rtrim($cauHinh['base_url'], '/').'/'.$duongDan, $thamSo);
        } catch (ConnectionException $e) {
            throw new OuApiException('Không kết nối được API của Trường ('.$duongDan.'): '.$e->getMessage(), 0, $e);
        }

        if (! $phanHoi->successful()) {
            throw new OuApiException("API {$duongDan} trả về lỗi HTTP {$phanHoi->status()}.");
        }

        $json = $phanHoi->json();
        if (! is_array($json) || ! array_key_exists('data', $json)) {
            throw new OuApiException("API {$duongDan} trả về dữ liệu không đúng định dạng.");
        }

        $data = $giaiNen ? $this->giaiNen($json['data'], $duongDan) : (is_array($json['data']) ? $json['data'] : []);
        $this->duLieuThoCuoi = $data;

        return $data;
    }

    /** "data" của một số API là chuỗi base64 của JSON đã nén bzip2. */
    private function giaiNen(mixed $data, string $duongDan): array
    {
        if ($data === null || $data === '' || $data === []) {
            return [];
        }
        if (! function_exists('bzdecompress')) {
            throw new OuApiException('Máy chủ chưa bật PHP bz2 (extension=bz2 trong php.ini).');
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

    /** Danh mục (đơn vị, lớp) ít đổi nên nhớ tạm; giả lập thì không nhớ để dễ thử. */
    private function nhoCache(string $khoa, callable $lay): array
    {
        if ($this->dangGiaLap()) {
            return $lay();
        }

        return Cache::remember($khoa, now()->addMinutes((int) config('services.ou_api.cache_phut')), $lay);
    }

    /** Gom nhiều khoảng trắng thành một, bỏ khoảng trắng đầu cuối; null thành ''. */
    private function chuoi(mixed $giaTri): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $giaTri));
    }

    /** Đổi từng phần tử, bỏ phần tử thiếu các khóa bắt buộc. */
    private function chuanHoaDanhSach(array $ds, callable $doi, array $batBuoc): array
    {
        $kq = [];
        foreach ($ds as $d) {
            if (! is_array($d)) {
                continue;
            }
            $moi = $doi($d);
            foreach ($batBuoc as $k) {
                if ($moi[$k] === '') {
                    continue 2;
                }
            }
            $kq[] = $moi;
        }

        return $kq;
    }

    /** Sắp theo thứ tự chữ cái tiếng Việt (cần PHP intl; không có thì sắp thường). */
    private function sapXep(array $ds, string $khoa): array
    {
        $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        usort($ds, fn ($a, $b) => $collator ? $collator->compare($a[$khoa], $b[$khoa]) : strcmp($a[$khoa], $b[$khoa]));

        return $ds;
    }
}
