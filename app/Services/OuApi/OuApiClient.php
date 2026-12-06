<?php

namespace App\Services\OuApi;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gọi API của Trường Đại học Mở TP.HCM (thay cho db/api.php + db/connectAPI.php của hệ thống cũ).
 *
 * Khác với hệ thống cũ:
 *  - Token đọc từ .env (OU_API_TOKEN), không viết cứng trong code.
 *  - Mặc định KIỂM TRA chứng chỉ SSL (hệ thống cũ tắt CURLOPT_SSL_VERIFYPEER).
 *  - Có thời gian chờ tối đa (timeout) và cache kết quả để không gọi API liên tục.
 *  - Chế độ giả lập (OU_API_GIA_LAP=true) đọc danh sách từ storage/app/ou-api/dvlk-gia-lap.json.
 */
class OuApiClient
{
    private const CACHE_DVLK = 'ou_api.danh_sach_dvlk';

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

        if ($cauHinh['gia_lap']) {
            return $this->docGiaLap();
        }

        return Cache::remember(self::CACHE_DVLK, now()->addMinutes($cauHinh['cache_phut']), function () use ($cauHinh) {
            if (empty($cauHinh['token'])) {
                throw new OuApiException('Chưa cấu hình OU_API_TOKEN trong file .env.');
            }

            try {
                $phanHoi = Http::withToken($cauHinh['token'])
                    ->acceptJson()
                    ->timeout($cauHinh['timeout'])
                    ->withOptions(['verify' => $cauHinh['verify_ssl']])
                    ->get(rtrim($cauHinh['base_url'], '/').'/hdmdp');
            } catch (Throwable $e) {
                throw new OuApiException('Không kết nối được API của Trường: '.$e->getMessage(), 0, $e);
            }

            if (! $phanHoi->successful()) {
                throw new OuApiException('API của Trường trả về lỗi HTTP '.$phanHoi->status().'.');
            }

            $data = $phanHoi->json('data');
            if (! is_array($data)) {
                throw new OuApiException('Dữ liệu API trả về không đúng định dạng (thiếu "data").');
            }

            return $this->chuanHoa(array_map(fn ($dong) => [
                'ma' => (string) ($dong['MaDP'] ?? ''),
                'ten' => (string) ($dong['TenDP'] ?? ''),
            ], $data));
        });
    }

    /** Tìm một đơn vị theo mã; trả về null nếu không có. */
    public function timDonVi(string $ma): ?array
    {
        foreach ($this->danhSachDonViLienKet() as $dv) {
            if ($dv['ma'] === $ma) {
                return $dv;
            }
        }

        return null;
    }

    private function docGiaLap(): array
    {
        $noiDung = Storage::disk('local')->get('ou-api/dvlk-gia-lap.json');
        $data = json_decode((string) $noiDung, true);

        if (! is_array($data)) {
            throw new OuApiException('Không đọc được file giả lập storage/app/ou-api/dvlk-gia-lap.json.');
        }

        return $this->chuanHoa($data);
    }

    /** Bỏ dòng thiếu mã/tên, bỏ khoảng trắng thừa, sắp xếp theo tên tiếng Việt. */
    private function chuanHoa(array $ds): array
    {
        $ds = array_values(array_filter(array_map(fn ($d) => [
            'ma' => trim((string) ($d['ma'] ?? '')),
            'ten' => trim(preg_replace('/\s+/u', ' ', (string) ($d['ten'] ?? ''))),
        ], $ds), fn ($d) => $d['ma'] !== '' && $d['ten'] !== ''));

        $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        usort($ds, fn ($a, $b) => $collator ? $collator->compare($a['ten'], $b['ten']) : strcmp($a['ten'], $b['ten']));

        return $ds;
    }
}
