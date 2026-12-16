<?php

namespace App\Services\TuyenSinh;

use App\Enums\LoaiNguoiNhan;
use App\Enums\TrangThaiThanhToan;
use App\Models\SinhVienTuyenSinh;
use App\Models\ThanhToanTuyenSinh;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Nghiệp vụ lưu trữ của chức năng quyết toán tiền tuyển sinh:
 * import danh sách sinh viên, lưu nội dung 3 bảng, kiểm tra đủ thông tin, chuyển trạng thái.
 * Controller chỉ gọi các hàm ở đây, không tự viết câu lệnh database.
 */
class ThanhToanTuyenSinhService
{
    /**
     * Đọc + kiểm tra file danh sách sinh viên, kể cả kiểm tra trùng MSSV với các bảng thanh toán khác.
     *
     * @param  int|null  $boQuaThanhToanId  khi nhập lại danh sách cho chính bộ bảng này thì không tính trùng với nó.
     * @return array kết quả của DocFileDanhSach::kiemTra() (đã bổ sung lỗi trùng trong database)
     */
    public function docVaKiemTraFile(UploadedFile $file, ?int $boQuaThanhToanId = null): array
    {
        try {
            $dong = DocFileDanhSach::tuFileExcel($file->getRealPath());
        } catch (InvalidArgumentException $e) {
            return ['sinh_vien' => [], 'loi' => [['dong' => null, 'noi_dung' => $e->getMessage()]],
                'canh_bao' => [], 'don_vi_trong_file' => null, 'thoi_gian_trong_file' => null, 'tong_hoc_phi' => 0];
        }

        $kq = DocFileDanhSach::kiemTra($dong);

        // Chặn thanh toán 2 lần: MSSV đã nằm trong một bộ bảng thanh toán khác
        $dsMssv = array_column($kq['sinh_vien'], 'mssv');
        if ($dsMssv !== []) {
            $daCo = SinhVienTuyenSinh::query()
                ->with('thanhToan:id,ten_dvlk')
                ->whereIn('mssv', $dsMssv)
                ->when($boQuaThanhToanId, fn ($q) => $q->where('thanh_toan_id', '!=', $boQuaThanhToanId))
                ->get()
                ->keyBy('mssv');

            foreach ($kq['sinh_vien'] as $sv) {
                if ($cu = $daCo->get($sv['mssv'])) {
                    $kq['loi'][] = [
                        'dong' => $sv['dong'],
                        'noi_dung' => sprintf('MSSV %s đã được đưa vào bảng thanh toán số %d (%s). Mỗi sinh viên chỉ được thanh toán tiền tuyển sinh một lần.',
                            $sv['mssv'], $cu->thanh_toan_id, $cu->thanhToan?->ten_dvlk),
                    ];
                }
            }
        }

        // Sắp lỗi theo số dòng để người dùng dễ dò
        usort($kq['loi'], fn ($a, $b) => ($a['dong'] ?? 0) <=> ($b['dong'] ?? 0));

        return $kq;
    }

    /**
     * Tạo bộ bảng thanh toán mới từ kết quả đọc file (đã không còn lỗi).
     */
    public function taoMoi(array $donVi, array $kqDoc, string $tenFile, int $userId): ThanhToanTuyenSinh
    {
        return $this->trongGiaoDich(function () use ($donVi, $kqDoc, $tenFile, $userId) {
            $tt = ThanhToanTuyenSinh::create([
                'ma_dvlk' => $donVi['maDp'],
                'ten_dvlk' => $donVi['tenDp'],
                'thoi_gian_tuyen_sinh' => $kqDoc['thoi_gian_trong_file'],
                'dinh_muc_nhan_su' => TinhToanThanhToan::DINH_MUC_MAC_DINH,
                'ngay_lap' => now()->toDateString(),
                'trang_thai' => TrangThaiThanhToan::NhapThongTin,
                'nguoi_tao_id' => $userId,
            ]);

            $this->ghiDanhSachSinhVien($tt, $kqDoc, $tenFile);
            $tt->ghiNhatKy('tao_moi', sprintf('Tạo từ file "%s": %d sinh viên, tổng học phí %s đồng.',
                $tenFile, count($kqDoc['sinh_vien']), number_format($kqDoc['tong_hoc_phi'], 0, ',', '.')), $userId);

            return $tt;
        });
    }

    /** Thay toàn bộ danh sách sinh viên (chỉ ở trạng thái Nhập thông tin ban đầu). */
    public function nhapLaiDanhSach(ThanhToanTuyenSinh $tt, array $kqDoc, string $tenFile): void
    {
        $this->trongGiaoDich(function () use ($tt, $kqDoc, $tenFile) {
            $truoc = sprintf('%d SV / %s đồng', $tt->tong_so_sinh_vien, number_format($tt->tong_hoc_phi, 0, ',', '.'));
            $tt->sinhVien()->delete();
            $this->ghiDanhSachSinhVien($tt, $kqDoc, $tenFile);
            $tt->ghiNhatKy('nhap_lai_danh_sach', sprintf('Nhập lại từ file "%s". Trước: %s. Sau: %d SV / %s đồng.',
                $tenFile, $truoc, count($kqDoc['sinh_vien']), number_format($kqDoc['tong_hoc_phi'], 0, ',', '.')));
        });
    }

    private function ghiDanhSachSinhVien(ThanhToanTuyenSinh $tt, array $kqDoc, string $tenFile): void
    {
        $bayGio = now();
        $dong = array_map(fn ($sv) => [
            'thanh_toan_id' => $tt->id,
            'stt' => $sv['stt'],
            'ho_dem' => $sv['ho_dem'],
            'ten' => $sv['ten'],
            'ket_qua' => $sv['ket_qua'],
            'khoa_hoc' => $sv['khoa_hoc'],
            'nganh_hoc' => $sv['nganh_hoc'],
            'mssv' => $sv['mssv'],
            'hoc_ky_dau_tien' => $sv['hoc_ky_dau_tien'],
            'hoc_phi' => $sv['hoc_phi'],
            'tinh_trang' => $sv['tinh_trang'],
            'created_at' => $bayGio,
            'updated_at' => $bayGio,
        ], $kqDoc['sinh_vien']);

        foreach (array_chunk($dong, 500) as $phan) {
            SinhVienTuyenSinh::insert($phan);
        }

        $tt->update([
            'tong_so_sinh_vien' => count($dong),
            'tong_hoc_phi' => $kqDoc['tong_hoc_phi'],
            'ten_file_import' => $tenFile,
        ]);
    }

    /**
     * Lưu nội dung 3 bảng + người ký từ dữ liệu form đã kiểm tra (CapNhatThanhToanRequest::duLieuLuu()).
     */
    public function luu(ThanhToanTuyenSinh $tt, array $dl): void
    {
        DB::transaction(function () use ($tt, $dl) {
            $tt->update($dl['thong_tin']);

            // Ghi lại toàn bộ các dòng người nhận theo thứ tự trên màn hình.
            $tt->nguoiNhan()->delete();
            foreach ([LoaiNguoiNhan::QuanLy, LoaiNguoiNhan::TuVan, LoaiNguoiNhan::BoSung] as $loai) {
                if ($loai === LoaiNguoiNhan::BoSung && ! $tt->co_bang_bo_sung) {
                    continue;
                }
                foreach (array_values($dl[$loai->value] ?? []) as $i => $dong) {
                    $tt->nguoiNhan()->create($dong + ['loai' => $loai, 'thu_tu' => $i + 1]);
                }
            }

            $tt->ghiNhatKy('luu', 'Lưu nội dung các bảng.');
        });

        $tt->unsetRelation('nguoiNhan');
    }

    /**
     * Danh sách thông tin còn thiếu / chưa hợp lệ để được "Hoàn tất và gửi".
     *
     * @return list<string> rỗng nghĩa là đã đủ.
     */
    public function kiemTraDayDu(ThanhToanTuyenSinh $tt): array
    {
        $tt->loadMissing('nguoiNhan');
        $thieu = [];
        $kq = $tt->ketQuaTinhToan();

        if ($tt->tong_so_sinh_vien === 0) {
            $thieu[] = 'Chưa có danh sách sinh viên.';
        }

        $batBuoc = [
            'thoi_gian_tuyen_sinh' => 'Thời gian tuyển sinh',
            'so_hop_dong' => 'Số hợp đồng',
            'ngay_hop_dong' => 'Ngày hợp đồng',
            'khoa_tuyen_sinh' => 'Khóa tuyển sinh',
            'mst' => 'MST của đơn vị',
            'ty_le_don_vi' => 'Tỷ lệ chi cho đơn vị',
            'ngan_hang' => 'Ngân hàng của đơn vị',
            'so_tai_khoan' => 'Số tài khoản của đơn vị',
            'ty_le_quan_ly' => 'Tỷ lệ chi phí quản lý (bảng 2)',
        ];
        foreach ($batBuoc as $cot => $ten) {
            if (blank($tt->{$cot})) {
                $thieu[] = 'Chưa nhập: '.$ten.'.';
            }
        }

        if ($kq['bang1']['muc_chi_con_lai'] !== null && $kq['bang1']['muc_chi_con_lai'] < 0) {
            $thieu[] = 'Bảng 1: mức chi còn lại cho đơn vị đang âm.';
        }

        $quanLy = $tt->dongTheoLoai(LoaiNguoiNhan::QuanLy);
        if ($quanLy->isEmpty()) {
            $thieu[] = 'Bảng 2 (phần I): chưa có người nhận chi phí quản lý.';
        }
        if (($kq['bang2']['chua_phan_bo_quan_ly'] ?? 0) !== 0) {
            $thieu[] = sprintf('Bảng 2 (phần I): tổng tiền từng người (%s) phải bằng Tổng (I) = %s.',
                number_format($kq['bang2']['da_phan_bo_quan_ly'], 0, ',', '.'),
                number_format((int) $kq['bang2']['tong_quan_ly'], 0, ',', '.'));
        }

        $kiemDong = function ($ds, string $tenBang, array $cot) use (&$thieu) {
            foreach ($ds as $i => $dong) {
                $thieuDong = [];
                foreach ($cot as $k => $ten) {
                    if (blank($dong->{$k})) {
                        $thieuDong[] = $ten;
                    }
                }
                if ($thieuDong !== []) {
                    $thieu[] = sprintf('%s, dòng %d (%s): chưa nhập %s.', $tenBang, $i + 1, $dong->ho_ten, implode(', ', $thieuDong));
                }
            }
        };

        $chung = ['cccd' => 'CCCD', 'mst' => 'MST', 'ngan_hang' => 'Ngân hàng', 'so_tai_khoan' => 'Số tài khoản'];
        $kiemDong($quanLy, 'Bảng 2 phần I', $chung + ['chuc_vu' => 'Chức vụ', 'so_tien' => 'Mức chi']);
        $kiemDong($tt->dongTheoLoai(LoaiNguoiNhan::TuVan), 'Bảng 2 phần II',
            $chung + ['chuc_vu' => 'Chức vụ', 'dinh_muc' => 'Định mức', 'so_luong_sv' => 'Số lượng SV']);

        if ($tt->co_bang_bo_sung) {
            $boSung = $tt->dongTheoLoai(LoaiNguoiNhan::BoSung);
            if ($boSung->isEmpty()) {
                $thieu[] = 'Bảng 3 (bổ sung) đã được tạo nhưng chưa có dòng nào. Thêm người nhận hoặc xóa bảng bổ sung.';
            }
            $kiemDong($boSung, 'Bảng 3', $chung + ['noi_dung_cong_viec' => 'Nội dung công việc',
                'dinh_muc' => 'Định mức', 'so_luong_sv' => 'Số lượng SV']);
            foreach ($kq['bang3']['bo_sung'] as $i => $dong) {
                if (($dong['thuc_nhan'] ?? 0) < 0) {
                    $thieu[] = 'Bảng 3, dòng '.($i + 1).': thuế TNCN lớn hơn thành tiền.';
                }
            }
        }

        return $thieu;
    }

    public function datBangBoSung(ThanhToanTuyenSinh $tt, bool $co): void
    {
        DB::transaction(function () use ($tt, $co) {
            $tt->update(['co_bang_bo_sung' => $co]);
            if (! $co) {
                $tt->nguoiNhan()->where('loai', LoaiNguoiNhan::BoSung->value)->delete();
            }
            $tt->ghiNhatKy($co ? 'tao_bang_bo_sung' : 'xoa_bang_bo_sung');
        });
    }

    public function chuyenTrangThai(ThanhToanTuyenSinh $tt, TrangThaiThanhToan $moi): void
    {
        DB::transaction(function () use ($tt, $moi) {
            $cu = $tt->trang_thai;
            $tt->update([
                'trang_thai' => $moi,
                'hoan_tat_luc' => $moi === TrangThaiThanhToan::HoanTatGui ? now() : $tt->hoan_tat_luc,
                'thanh_toan_luc' => $moi === TrangThaiThanhToan::DaThanhToan ? now() : $tt->thanh_toan_luc,
            ]);
            $tt->ghiNhatKy('doi_trang_thai', $cu->nhan().' → '.$moi->nhan());
        });
    }

    /**
     * Chạy trong transaction; nếu 2 người cùng import một MSSV cùng lúc thì ràng buộc UNIQUE
     * của database sẽ chặn, và lỗi được đổi thành thông báo dễ hiểu.
     */
    private function trongGiaoDich(callable $viec): mixed
    {
        try {
            return DB::transaction($viec);
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('Có MSSV vừa được đưa vào một bảng thanh toán khác. Vui lòng tải lại file và thử lại.');
        }
    }
}
