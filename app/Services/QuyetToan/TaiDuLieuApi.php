<?php

namespace App\Services\QuyetToan;

use App\Services\OuApi\OuApiClient;
use App\Services\OuApi\OuApiException;
use App\Support\KyHoc;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Lấy dữ liệu tiền từ API theo TỪNG PHẦN để trình duyệt hiện tiến độ thật:
 *  - học phí: chia khoảng ngày thành từng tháng, mỗi tháng một lần gọi;
 *  - thi: một lần gọi theo học kỳ.
 * Mỗi phần lấy xong được cất tạm 30 phút; bước tính sẽ gộp các phần lại.
 */
class TaiDuLieuApi
{
    private const PHUT_CACHE = 30;

    public function __construct(private OuApiClient $api)
    {
    }

    /**
     * Các phần cần lấy cho học phí.
     *
     * @return list<array{tu: string, den: string, nhan: string}>
     */
    public function phanHocPhi(CarbonImmutable $tu, CarbonImmutable $den): array
    {
        return array_map(fn ($k) => [
            'tu' => $k[0]->format('Y-m-d'),
            'den' => $k[1]->format('Y-m-d'),
            'nhan' => 'tháng '.$k[0]->format('m/Y'),
        ], KyHoc::chiaThang($tu, $den));
    }

    /**
     * Lấy một tháng học phí của đơn vị và cất tạm. Lỗi thì ném OuApiException để trình duyệt thử lại.
     *
     * @return int số hóa đơn
     */
    public function taiThangHocPhi(string $maDp, CarbonImmutable $tu, CarbonImmutable $den): int
    {
        $duLieu = $this->api->hocPhiDongTheoKhoangNgay($maDp, OuApiClient::ngayApi($tu), OuApiClient::ngayApi($den));
        Cache::put($this->khoaHocPhi($maDp, $tu, $den), $duLieu, now()->addMinutes(self::PHUT_CACHE));

        return count($duLieu);
    }

    /**
     * Gộp các tháng đã lấy. Tháng nào chưa có (hết hạn hoặc chưa lấy) thì lấy lại ngay.
     *
     * @throws OuApiException
     */
    public function gopHocPhi(string $maDp, CarbonImmutable $tu, CarbonImmutable $den): array
    {
        $tatCa = [];
        foreach (KyHoc::chiaThang($tu, $den) as [$a, $b]) {
            $phan = Cache::get($this->khoaHocPhi($maDp, $a, $b));
            if ($phan === null) {
                $this->taiThangHocPhi($maDp, $a, $b);
                $phan = Cache::get($this->khoaHocPhi($maDp, $a, $b), []);
            }
            // Khóa "hd-<IDInvoice>" giúp gộp không bị trùng nếu một hóa đơn nằm ở 2 phần.
            $tatCa = $phan + $tatCa;
        }

        return $tatCa;
    }

    /** @return int số hóa đơn */
    public function taiThi(string $maDp, string $nhhk): int
    {
        $duLieu = $this->api->hocPhiToThiTheoHocKy($nhhk, $maDp);
        Cache::put($this->khoaThi($maDp, $nhhk), $duLieu, now()->addMinutes(self::PHUT_CACHE));

        return count($duLieu);
    }

    public function gopThi(string $maDp, string $nhhk): array
    {
        $duLieu = Cache::get($this->khoaThi($maDp, $nhhk));
        if ($duLieu === null) {
            $this->taiThi($maDp, $nhhk);
            $duLieu = Cache::get($this->khoaThi($maDp, $nhhk), []);
        }

        return $duLieu;
    }

    private function khoaHocPhi(string $maDp, CarbonImmutable $tu, CarbonImmutable $den): string
    {
        return 'api_hp:'.$maDp.':'.$tu->format('Ymd').':'.$den->format('Ymd');
    }

    private function khoaThi(string $maDp, string $nhhk): string
    {
        return 'api_thi:'.$maDp.':'.$nhhk;
    }
}
