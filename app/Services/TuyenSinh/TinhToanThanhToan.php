<?php

namespace App\Services\TuyenSinh;

/**
 * Toàn bộ công thức tính tiền của chức năng "Quyết toán tiền tuyển sinh".
 *
 * Lớp này KHÔNG phụ thuộc Laravel và database: chỉ nhận mảng số liệu, trả về mảng kết quả.
 * Nhờ vậy cùng một công thức được dùng cho màn hình, PDF, Excel và cho kiểm thử tự động.
 * (Phần JavaScript trên màn hình chỉ tính để xem trước; khi lưu, server tính lại bằng lớp này.)
 *
 * Quy ước đơn vị:
 *  - Tiền: số nguyên, đơn vị đồng.
 *  - Tỷ lệ: số nguyên "phần vạn" (20% = 2000, 5% = 500), xem App\Support\DinhDang::docTyLe().
 *  - Làm tròn khi nhân tỷ lệ: làm tròn đến đồng, từ 0,5 đồng trở lên làm tròn lên.
 *
 * Công thức (đã thống nhất với anh Duy):
 *  Bảng 1  - Mức chi cho đơn vị            = Tổng học phí HK đầu × Tỷ lệ đơn vị
 *          - Mức chi nhân sự tuyển sinh     = Tổng số SV × Định mức (mặc định 300.000/SV)
 *          - Mức chi còn lại cho đơn vị     = Mức chi cho đơn vị − Mức chi nhân sự
 *  Bảng 2  - Tổng (I) chi phí quản lý       = Tổng học phí HK đầu × Tỷ lệ quản lý (vd 5%)
 *            (từng người ở phần I nhập tay; tổng các dòng phải bằng Tổng (I))
 *          - Thành tiền phần II (từng dòng) = Định mức/SV × Số lượng SV
 *          - Tổng cộng (I + II)
 *  Bảng 3  - Thành tiền = Định mức/SV × Số lượng SV;  Thực nhận = Thành tiền − Thuế TNCN (nhập tay)
 */
class TinhToanThanhToan
{
    public const DINH_MUC_MAC_DINH = 300000;

    /**
     * @param  array{
     *     tong_hoc_phi:int, so_sinh_vien:int,
     *     ty_le_don_vi:?int, dinh_muc_nhan_su:?int, ty_le_quan_ly:?int,
     *     quan_ly?:list<array{so_tien:?int}>,
     *     tu_van?:list<array{dinh_muc:?int, so_luong_sv:?int}>,
     *     bo_sung?:list<array{dinh_muc:?int, so_luong_sv:?int, thue_tncn:?int}>
     * }  $dl
     */
    public static function tinh(array $dl): array
    {
        $tongHocPhi = (int) $dl['tong_hoc_phi'];
        $soSinhVien = (int) $dl['so_sinh_vien'];

        // ---------------- Bảng 1: tổng hợp ----------------
        $tyLeDonVi = $dl['ty_le_don_vi'] ?? null;
        $dinhMucNhanSu = $dl['dinh_muc_nhan_su'] ?? self::DINH_MUC_MAC_DINH;

        $mucChiDonVi = $tyLeDonVi === null ? null : self::nhanTyLe($tongHocPhi, $tyLeDonVi);
        $mucChiNhanSu = $soSinhVien * $dinhMucNhanSu;
        $mucChiConLai = $mucChiDonVi === null ? null : $mucChiDonVi - $mucChiNhanSu;

        $bang1 = [
            'tong_hoc_phi' => $tongHocPhi,
            'so_sinh_vien' => $soSinhVien,
            'ty_le_don_vi' => $tyLeDonVi,
            'dinh_muc_nhan_su' => $dinhMucNhanSu,
            'muc_chi_don_vi' => $mucChiDonVi,
            'muc_chi_nhan_su' => $mucChiNhanSu,
            'muc_chi_con_lai' => $mucChiConLai,
            'bang_chu' => $mucChiConLai !== null && $mucChiConLai >= 0
                ? SoThanhChu::tienDongChan($mucChiConLai) : null,
        ];

        // ---------------- Bảng 2: chi tiết từng người ----------------
        $tyLeQuanLy = $dl['ty_le_quan_ly'] ?? null;
        $tongQuanLy = $tyLeQuanLy === null ? null : self::nhanTyLe($tongHocPhi, $tyLeQuanLy);

        $dongQuanLy = [];
        $daPhanBo = 0;
        foreach ($dl['quan_ly'] ?? [] as $dong) {
            $soTien = $dong['so_tien'] ?? null;
            $daPhanBo += (int) $soTien;
            $dongQuanLy[] = ['so_tien' => $soTien];
        }

        $dongTuVan = [];
        $tongTuVan = 0;
        $tongSvTuVan = 0;
        foreach ($dl['tu_van'] ?? [] as $dong) {
            $thanhTien = self::thanhTien($dong['dinh_muc'] ?? null, $dong['so_luong_sv'] ?? null);
            $tongTuVan += (int) $thanhTien;
            $tongSvTuVan += (int) ($dong['so_luong_sv'] ?? 0);
            $dongTuVan[] = ['thanh_tien' => $thanhTien];
        }

        $tongCong2 = ($tongQuanLy ?? 0) + $tongTuVan;

        $bang2 = [
            'ty_le_quan_ly' => $tyLeQuanLy,
            'tong_quan_ly' => $tongQuanLy,
            'da_phan_bo_quan_ly' => $daPhanBo,
            'chua_phan_bo_quan_ly' => $tongQuanLy === null ? null : $tongQuanLy - $daPhanBo,
            'quan_ly' => $dongQuanLy,
            'tu_van' => $dongTuVan,
            'tong_tu_van' => $tongTuVan,
            'tong_sv_tu_van' => $tongSvTuVan,
            'tong_cong' => $tongCong2,
            'bang_chu' => SoThanhChu::tienDongChan($tongCong2),
        ];

        // ---------------- Bảng 3: bổ sung ----------------
        $dongBoSung = [];
        $tongThanhTien3 = 0;
        $tongThue3 = 0;
        $tongThucNhan3 = 0;
        foreach ($dl['bo_sung'] ?? [] as $dong) {
            $thanhTien = self::thanhTien($dong['dinh_muc'] ?? null, $dong['so_luong_sv'] ?? null);
            $thue = (int) ($dong['thue_tncn'] ?? 0);
            $thucNhan = $thanhTien === null ? null : $thanhTien - $thue;

            $tongThanhTien3 += (int) $thanhTien;
            $tongThue3 += $thue;
            $tongThucNhan3 += (int) $thucNhan;

            $dongBoSung[] = ['thanh_tien' => $thanhTien, 'thue_tncn' => $thue, 'thuc_nhan' => $thucNhan];
        }

        $bang3 = [
            'bo_sung' => $dongBoSung,
            'tong_thanh_tien' => $tongThanhTien3,
            'tong_thue_tncn' => $tongThue3,
            'tong_thuc_nhan' => $tongThucNhan3,
            'bang_chu' => $tongThucNhan3 >= 0 ? SoThanhChu::tienDongChan($tongThucNhan3) : null,
        ];

        return [
            'bang1' => $bang1,
            'bang2' => $bang2,
            'bang3' => $bang3,
            'canh_bao' => self::canhBao($bang1, $bang2, $bang3),
        ];
    }

    /** Tiền × tỷ lệ (phần vạn), làm tròn đến đồng theo kiểu "từ 0,5 làm tròn lên". */
    public static function nhanTyLe(int $tien, int $phanVan): int
    {
        return intdiv($tien * $phanVan + 5000, 10000);
    }

    private static function thanhTien(?int $dinhMuc, ?int $soLuong): ?int
    {
        if ($dinhMuc === null || $soLuong === null) {
            return null;
        }

        return $dinhMuc * $soLuong;
    }

    /**
     * Các điểm bất thường để hiển thị cho người thao tác (không tự sửa số liệu).
     *
     * @return list<string>
     */
    private static function canhBao(array $b1, array $b2, array $b3): array
    {
        $ds = [];

        if ($b1['muc_chi_con_lai'] !== null && $b1['muc_chi_con_lai'] < 0) {
            $ds[] = 'Bảng 1: Mức chi nhân sự tuyển sinh lớn hơn mức chi cho đơn vị, mức chi còn lại đang bị âm.';
        }

        if ($b2['chua_phan_bo_quan_ly'] !== null && $b2['chua_phan_bo_quan_ly'] !== 0) {
            $ds[] = sprintf(
                'Bảng 2 (phần I): tổng mức chi của từng người là %s, chưa khớp với Tổng (I) = %s (chênh lệch %s).',
                number_format($b2['da_phan_bo_quan_ly'], 0, ',', '.'),
                number_format($b2['tong_quan_ly'], 0, ',', '.'),
                number_format($b2['chua_phan_bo_quan_ly'], 0, ',', '.'),
            );
        }

        foreach ($b3['bo_sung'] as $i => $dong) {
            if ($dong['thuc_nhan'] !== null && $dong['thuc_nhan'] < 0) {
                $ds[] = 'Bảng 3, dòng '.($i + 1).': thuế TNCN lớn hơn thành tiền.';
            }
        }

        return $ds;
    }
}
