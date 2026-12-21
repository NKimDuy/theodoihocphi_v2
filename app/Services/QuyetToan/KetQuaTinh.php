<?php

namespace App\Services\QuyetToan;

/**
 * Kết quả tính một phiếu (chưa ghi database). Được cất trong Cache khi xem trước.
 */
class KetQuaTinh
{
    /**
     * @param  list<array>  $duocTinh  dòng vào phiếu (đã có ty_le)
     * @param  list<array>  $biLoai  dòng không tính (có ly_do, chi_tiet_ly_do)
     * @param  list<array>  $tongHop  học phí: theo lớp; thi: theo môn
     * @param  list<string>  $canhBao
     * @param  list<array>  $trungChan  thi cấp 2: dòng trùng, phải chặn
     */
    public function __construct(
        public array $duocTinh,
        public array $biLoai,
        public array $tongHop,
        public array $canhBao,
        public int $soDongDaCoTrongPhieuTruoc = 0,
        public array $trungChan = [],
    ) {
    }

    public function tongTienSv(): int
    {
        return array_sum(array_column($this->tongHop, 'tong_tien'));
    }

    public function tienQuyetToan(): int
    {
        return array_sum(array_column($this->tongHop, 'tien_chi'));
    }

    public function soSv(): int
    {
        return count(array_unique(array_column($this->duocTinh, 'ma_sv')));
    }

    public function biChan(): bool
    {
        return $this->trungChan !== [];
    }

    /** Tiền chi = tổng × tỷ lệ (phần vạn), làm tròn đến đồng (nửa đồng làm tròn lên). */
    public static function tienChi(int $tongTien, int $tyLe): int
    {
        return intdiv($tongTien * $tyLe + 5000, 10000);
    }
}
