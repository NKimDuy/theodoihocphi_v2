<?php

namespace Tests\Unit;

use App\Services\TuyenSinh\TinhToanThanhToan;
use PHPUnit\Framework\TestCase;

/**
 * Đối chiếu công thức với đúng số liệu của 3 bảng thanh toán mẫu
 * (Trung tâm GDTX tỉnh Bà Rịa - Vũng Tàu, 19 SV, tổng học phí 118.020.000).
 */
class TinhToanThanhToanTest extends TestCase
{
    private function duLieuMau(): array
    {
        return [
            'tong_hoc_phi' => 118020000,
            'so_sinh_vien' => 19,
            'ty_le_don_vi' => 2000,
            'dinh_muc_nhan_su' => 300000,
            'ty_le_quan_ly' => 500,
            'quan_ly' => [['so_tien' => 1800000], ['so_tien' => 1800000], ['so_tien' => 1701000], ['so_tien' => 600000]],
            'tu_van' => [['dinh_muc' => 300000, 'so_luong_sv' => 1], ['dinh_muc' => 300000, 'so_luong_sv' => 6]],
            'bo_sung' => [['dinh_muc' => 300000, 'so_luong_sv' => 6, 'thue_tncn' => 0]],
        ];
    }

    public function test_bang_1(): void
    {
        $b1 = TinhToanThanhToan::tinh($this->duLieuMau())['bang1'];
        $this->assertSame(23604000, $b1['muc_chi_don_vi']);
        $this->assertSame(5700000, $b1['muc_chi_nhan_su']);
        $this->assertSame(17904000, $b1['muc_chi_con_lai']);
        $this->assertSame('Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./.', $b1['bang_chu']);
    }

    public function test_bang_2(): void
    {
        $b2 = TinhToanThanhToan::tinh($this->duLieuMau())['bang2'];
        $this->assertSame(5901000, $b2['tong_quan_ly']);
        $this->assertSame(0, $b2['chua_phan_bo_quan_ly']);
        $this->assertSame([300000, 1800000], array_column($b2['tu_van'], 'thanh_tien'));
        $this->assertSame(2100000, $b2['tong_tu_van']);
        $this->assertSame(8001000, $b2['tong_cong']);
        $this->assertSame('Tám triệu không trăm lẻ một nghìn đồng chẵn./.', $b2['bang_chu']);
    }

    public function test_bang_3(): void
    {
        $b3 = TinhToanThanhToan::tinh($this->duLieuMau())['bang3'];
        $this->assertSame(1800000, $b3['tong_thanh_tien']);
        $this->assertSame(0, $b3['tong_thue_tncn']);
        $this->assertSame(1800000, $b3['tong_thuc_nhan']);
        $this->assertSame('Một triệu tám trăm nghìn đồng chẵn./.', $b3['bang_chu']);
    }

    public function test_lam_tron_den_dong(): void
    {
        $this->assertSame(30864, TinhToanThanhToan::nhanTyLe(1234567, 250));  // 30.864,175
        $this->assertSame(50001, TinhToanThanhToan::nhanTyLe(1000010, 500));  // 50.000,5
    }

    public function test_canh_bao_khi_phan_bo_lech_va_con_lai_am(): void
    {
        $dl = $this->duLieuMau();
        $dl['quan_ly'] = [['so_tien' => 5000000]];
        $dl['dinh_muc_nhan_su'] = 2000000; // 19 × 2.000.000 > 23.604.000
        $kq = TinhToanThanhToan::tinh($dl);

        $this->assertSame(901000, $kq['bang2']['chua_phan_bo_quan_ly']);
        $this->assertSame(23604000 - 38000000, $kq['bang1']['muc_chi_con_lai']);
        $this->assertNull($kq['bang1']['bang_chu']);
        $this->assertCount(2, $kq['canh_bao']);
    }
}
