<?php

namespace App\Services\QuyetToan;

use App\Enums\ChucDanh;
use App\Enums\HanhDongQuyetToan;
use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Enums\TrangThaiQuyetToan;
use App\Enums\VaiTro;
use App\Exceptions\NghiepVuException;
use App\Mail\ThongBaoQuyetToan;
use App\Models\CauHinh;
use App\Models\DonVi;
use App\Models\QuyetToan;
use App\Models\QuyetToanChiBoSung;
use App\Models\User;
use App\Support\KyHoc;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Ghi phiếu và chuyển trạng thái. Mọi việc ghi đều trong transaction; email gửi SAU khi commit.
 * Quyền (ai được làm) kiểm tra ở QuyetToanPolicy; ở đây kiểm tra trạng thái và quy tắc nghiệp vụ.
 */
class QuyetToanService
{
    // ------------------------------------------------------------ Số phiếu, điều kiện tạo

    public static function soPhieu(LoaiQuyetToan $loai, DonVi $donVi, He $he, ?string $namHoc, ?int $dot, ?string $nhhk): string
    {
        return $loai === LoaiQuyetToan::HocPhi
            ? sprintf('QTHP-%s-%s-%s-D%d', $donVi->ma, $he->value, KyHoc::namHocNgan($namHoc), $dot)
            : sprintf('QTTHI-%s-%s-%s', $donVi->ma, He::TrucTuyen->value, $nhhk);
    }

    /** Kiểm tra trước khi tính phiếu thường (không phải bổ sung). */
    public function kiemTraTaoPhieuThuong(LoaiQuyetToan $loai, DonVi $donVi, He $he, ?string $namHoc, ?int $dot, ?string $nhhk): void
    {
        if (! $donVi->con_quyet_toan) {
            throw new NghiepVuException("Đơn vị {$donVi->ma} đã ngừng quyết toán, không tạo được phiếu mới.");
        }

        $so = self::soPhieu($loai, $donVi, $he, $namHoc, $dot, $nhhk);
        if ($daCo = QuyetToan::query()->where('so_phieu', $so)->first()) {
            throw new NghiepVuException("Kỳ này đã có phiếu {$so} ({$daCo->trang_thai->nhan()}). Muốn thêm SV đóng trễ thì tạo phiếu bổ sung từ phiếu đó.");
        }

        if ($loai === LoaiQuyetToan::Thi && ($moTa = KiemTraTrung::thiDaCoPhieu($donVi->ma, $donVi->id, $nhhk))) {
            throw new NghiepVuException("Đơn vị {$donVi->ma} đã quyết toán thi học kỳ {$nhhk}: {$moTa}.");
        }
    }

    /** Phiếu bổ sung: phiếu gốc và mọi phiếu bổ sung trước đều phải Hoàn tất. */
    public function kiemTraTaoPhieuBoSung(QuyetToan $goc): void
    {
        if ($goc->laPhieuBoSung()) {
            throw new NghiepVuException('Hãy tạo phiếu bổ sung từ phiếu gốc.');
        }

        $chuaXong = collect([$goc])->merge($goc->phieuBoSung)->first(fn ($p) => $p->trang_thai !== TrangThaiQuyetToan::HoanTat);
        if ($chuaXong) {
            throw new NghiepVuException("Phiếu {$chuaXong->so_phieu} chưa Hoàn tất. Chỉ tạo phiếu bổ sung khi phiếu gốc và mọi phiếu bổ sung trước đã Hoàn tất.");
        }
    }

    /** @return list<int> phiếu gốc + các phiếu bổ sung */
    public static function phieuCungKy(QuyetToan $goc): array
    {
        return array_merge([$goc->id], $goc->phieuBoSung()->pluck('id')->all());
    }

    // ------------------------------------------------------------ Lưu, tính lại, xóa

    /**
     * @param  array{loai: LoaiQuyetToan, don_vi: DonVi, he: He, nam_hoc: ?string, dot: ?int, tu_ngay: ?string, den_ngay: ?string, nhhk: ?string, phieu_goc: ?QuyetToan}  $thongTin
     */
    public function luu(array $thongTin, KetQuaTinh $kq, User $user): QuyetToan
    {
        if ($kq->biChan()) {
            throw new NghiepVuException('Có dòng trùng với phiếu khác, không lưu được. Kế toán kiểm tra lại các dòng bị trùng.', $kq->trungChan);
        }
        if ($kq->duocTinh === []) {
            throw new NghiepVuException('Không có dòng nào được tính, không cần tạo phiếu.');
        }

        /** @var DonVi $donVi */
        $donVi = $thongTin['don_vi'];
        $goc = $thongTin['phieu_goc'] ?? null;

        try {
            return DB::transaction(function () use ($thongTin, $kq, $user, $donVi, $goc) {
                if ($goc) {
                    $goc = QuyetToan::query()->lockForUpdate()->findOrFail($goc->id);
                    $this->kiemTraTaoPhieuBoSung($goc);
                    $soPhieu = $goc->so_phieu.'-BS'.($goc->phieuBoSung()->count() + 1);
                } else {
                    $this->kiemTraTaoPhieuThuong($thongTin['loai'], $donVi, $thongTin['he'], $thongTin['nam_hoc'], $thongTin['dot'], $thongTin['nhhk']);
                    $soPhieu = self::soPhieu($thongTin['loai'], $donVi, $thongTin['he'], $thongTin['nam_hoc'], $thongTin['dot'], $thongTin['nhhk']);
                }

                $phieu = QuyetToan::create([
                    'so_phieu' => $soPhieu,
                    'loai' => $thongTin['loai'],
                    'phieu_goc_id' => $goc?->id,
                    'don_vi_id' => $donVi->id,
                    'ten_don_vi' => $donVi->ten,
                    'he' => $thongTin['he'],
                    'nam_hoc' => $thongTin['nam_hoc'],
                    'dot' => $thongTin['dot'],
                    'tu_ngay' => $thongTin['tu_ngay'],
                    'den_ngay' => $thongTin['den_ngay'],
                    'nhhk' => $thongTin['nhhk'],
                    'trang_thai' => TrangThaiQuyetToan::Nhap,
                    'nguoi_tao_id' => $user->id,
                ]);

                $this->ghiKetQua($phieu, $kq);
                $this->ghiLichSu($phieu, HanhDongQuyetToan::Tao, $user, null, null, null, [
                    'tong_tien_sv' => $kq->tongTienSv(), 'tien_quyet_toan' => $kq->tienQuyetToan(), 'so_dong' => count($kq->duocTinh),
                ]);

                return $phieu;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->loiTrungKhiLuu($kq, $thongTin['loai']);
        }
    }

    public function tinhLai(QuyetToan $phieu, KetQuaTinh $kq, User $user): QuyetToan
    {
        if ($kq->biChan()) {
            throw new NghiepVuException('Có dòng trùng với phiếu khác, không tính lại được.', $kq->trungChan);
        }

        try {
            return DB::transaction(function () use ($phieu, $kq, $user) {
                $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($phieu->id);
                $this->batBuocTrangThai($phieu, [TrangThaiQuyetToan::Nhap], 'tính lại');
                $truoc = ['tong_tien_sv' => $phieu->tong_tien_sv, 'tien_quyet_toan' => $phieu->tien_quyet_toan];

                $phieu->chiTiet()->delete();
                $phieu->tongHop()->delete();
                $phieu->biLoai()->delete();
                $this->ghiKetQua($phieu, $kq);

                $this->ghiLichSu($phieu, HanhDongQuyetToan::TinhLai, $user, null, null, null, [
                    'truoc' => $truoc, 'sau' => ['tong_tien_sv' => $kq->tongTienSv(), 'tien_quyet_toan' => $kq->tienQuyetToan()],
                ]);

                return $phieu->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->loiTrungKhiLuu($kq, $phieu->loai);
        }
    }

    public function xoa(QuyetToan $phieu): void
    {
        DB::transaction(function () use ($phieu) {
            $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($phieu->id);
            $this->batBuocTrangThai($phieu, [TrangThaiQuyetToan::Nhap], 'xóa');
            if ($phieu->phieuBoSung()->exists()) {
                throw new NghiepVuException('Phiếu đã có phiếu bổ sung, không xóa được.');
            }
            $phieu->delete(); // chi tiết, tổng hợp, bị loại, lịch sử xóa theo (cascade) → các dòng được nhả ra
        });
    }

    public function suaGhiChu(QuyetToan $phieu, ?string $ghiChu, User $user): void
    {
        DB::transaction(function () use ($phieu, $ghiChu, $user) {
            $cu = $phieu->ghi_chu;
            $phieu->update(['ghi_chu' => $ghiChu]);
            $this->ghiLichSu($phieu, HanhDongQuyetToan::SuaGhiChu, $user, null, null, null, ['cu' => $cu, 'moi' => $ghiChu]);
        });
    }

    // ------------------------------------------------------------ Chuyển trạng thái

    /**
     * Gửi, đồng ý, yêu cầu điều chỉnh, thu hồi, xác nhận đã chi, mở lại.
     *
     * @param  array{ngay_chi?: string}  $them
     */
    public function chuyen(QuyetToan $phieu, HanhDongQuyetToan $hanhDong, User $user, ?string $lyDo = null, array $them = []): QuyetToan
    {
        $tu = $hanhDong->tuTrangThai();
        $den = $hanhDong->denTrangThai();
        if ($tu === null || $den === null) {
            throw new NghiepVuException('Hành động không hợp lệ.');
        }
        if ($hanhDong->batBuocLyDo() && trim((string) $lyDo) === '') {
            throw new NghiepVuException('Vui lòng ghi lý do.');
        }

        $phieu = DB::transaction(function () use ($phieu, $hanhDong, $user, $lyDo, $them, $tu, $den) {
            $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($phieu->id);
            $this->batBuocTrangThai($phieu, $tu, mb_strtolower($hanhDong->nhan()));

            $truoc = $phieu->trang_thai;
            $duLieu = null;
            $capNhat = ['trang_thai' => $den];

            switch ($hanhDong) {
                case HanhDongQuyetToan::Gui:
                    $capNhat['gui_luc'] = now();
                    break;
                case HanhDongQuyetToan::DongY:
                    $capNhat['dvlk_xac_nhan_luc'] = now();
                    break;
                case HanhDongQuyetToan::XacNhanChi:
                    $capNhat['hoan_tat_luc'] = now();
                    $capNhat['ngay_chi'] = $them['ngay_chi'] ?? now()->toDateString();
                    $capNhat['nguoi_ky'] = CauHinh::nguoiKyHienTai();
                    $duLieu = ['ngay_chi' => $capNhat['ngay_chi']];
                    break;
                case HanhDongQuyetToan::MoLai:
                    // Chụp lại số liệu lúc mở để sau này so trước / sau.
                    $duLieu = ['so_lieu_luc_mo' => [
                        'tong_tien_sv' => $phieu->tong_tien_sv, 'tien_quyet_toan' => $phieu->tien_quyet_toan,
                        'tien_bo_sung' => $phieu->tien_bo_sung, 'ngay_chi' => $phieu->ngay_chi?->toDateString(),
                        'hoan_tat_luc' => $phieu->hoan_tat_luc?->toDateTimeString(),
                    ]];
                    $capNhat['hoan_tat_luc'] = null;
                    $capNhat['dvlk_xac_nhan_luc'] = null;
                    break;
                case HanhDongQuyetToan::YeuCauDieuChinh:
                case HanhDongQuyetToan::ThuHoi:
                    $capNhat['dvlk_xac_nhan_luc'] = null;
                    break;
            }

            if ($user->laAdmin() && in_array($hanhDong, [HanhDongQuyetToan::DongY, HanhDongQuyetToan::YeuCauDieuChinh], true)) {
                $duLieu = ($duLieu ?? []) + ['thay_vai_tro' => VaiTro::Dvlk->value];
            }

            $phieu->update($capNhat);
            $this->ghiLichSu($phieu, $hanhDong, $user, $truoc, $den, $lyDo, $duLieu);

            return $phieu;
        });

        DB::afterCommit(fn () => $this->guiEmail($phieu, $hanhDong, $lyDo));

        return $phieu;
    }

    // ------------------------------------------------------------ Khoản chi bổ sung

    public function themKhoan(QuyetToan $phieu, int $soTien, string $lyDo, User $user): QuyetToanChiBoSung
    {
        return DB::transaction(function () use ($phieu, $soTien, $lyDo, $user) {
            $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($phieu->id);
            $this->batBuocTrangThai($phieu, [TrangThaiQuyetToan::HoanTat], 'thêm khoản chi bổ sung');
            $this->kiemTraKhoan($soTien, $lyDo);

            $khoan = $phieu->chiBoSung()->create(['so_tien' => $soTien, 'ly_do' => $lyDo, 'nguoi_tao_id' => $user->id]);
            $this->capNhatTienBoSung($phieu);
            $this->ghiLichSu($phieu, HanhDongQuyetToan::ThemKhoan, $user, null, null, $lyDo, ['khoan_id' => $khoan->id, 'so_tien' => $soTien]);

            return $khoan;
        });
    }

    public function suaKhoan(QuyetToanChiBoSung $khoan, int $soTien, string $lyDoKhoan, string $lyDoSua, User $user): void
    {
        DB::transaction(function () use ($khoan, $soTien, $lyDoKhoan, $lyDoSua, $user) {
            $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($khoan->quyet_toan_id);
            $this->kiemTraKhoan($soTien, $lyDoKhoan);
            if (trim($lyDoSua) === '') {
                throw new NghiepVuException('Vui lòng ghi lý do sửa.');
            }
            $cu = ['so_tien' => $khoan->so_tien, 'ly_do' => $khoan->ly_do];
            $khoan->update(['so_tien' => $soTien, 'ly_do' => $lyDoKhoan]);
            $this->capNhatTienBoSung($phieu);
            $this->ghiLichSu($phieu, HanhDongQuyetToan::SuaKhoan, $user, null, null, $lyDoSua, [
                'khoan_id' => $khoan->id, 'cu' => $cu, 'moi' => ['so_tien' => $soTien, 'ly_do' => $lyDoKhoan],
            ]);
        });
    }

    public function xoaKhoan(QuyetToanChiBoSung $khoan, string $lyDo, User $user): void
    {
        DB::transaction(function () use ($khoan, $lyDo, $user) {
            $phieu = QuyetToan::query()->lockForUpdate()->findOrFail($khoan->quyet_toan_id);
            if (trim($lyDo) === '') {
                throw new NghiepVuException('Vui lòng ghi lý do xóa.');
            }
            $khoan->delete(); // xóa mềm
            $this->capNhatTienBoSung($phieu);
            $this->ghiLichSu($phieu, HanhDongQuyetToan::XoaKhoan, $user, null, null, $lyDo, [
                'khoan_id' => $khoan->id, 'cu' => ['so_tien' => $khoan->so_tien, 'ly_do' => $khoan->ly_do],
            ]);
        });
    }

    // ------------------------------------------------------------ Nội bộ

    private function ghiKetQua(QuyetToan $phieu, KetQuaTinh $kq): void
    {
        foreach ($kq->tongHop as $th) {
            $phieu->tongHop()->create([
                'ma_lop' => $th['ma_lop'], 'ten_lop' => $th['ten_lop'], 'ma_mh' => $th['ma_mh'], 'ten_mh' => $th['ten_mh'],
                'so_sv' => $th['so_sv'], 'tong_tien' => $th['tong_tien'], 'ty_le' => $th['ty_le'], 'tien_chi' => $th['tien_chi'],
            ]);
        }

        $cot = ['loai', 'id_invoice', 'id_pthu', 'so_invoice', 'so_ctu', 'is_huy_invoice', 'nhhk', 'ngay_dong', 'ghi_chu_phieu_thu',
            'ma_sv', 'ho_lot', 'ten', 'ma_lop_sv', 'ten_lop_sv', 'ma_mh', 'ten_mh', 'so_tin_chi', 'nhom_to', 'loai_dk',
            'ma_lop', 'nhom_thi', 'to_thi', 'ma_dp_thi', 'phai_thu'];
        foreach (array_chunk($kq->duocTinh, 300) as $lo) {
            DB::table('quyet_toan_chi_tiet')->insert(array_map(
                fn ($d) => ['quyet_toan_id' => $phieu->id] + array_intersect_key($d, array_flip($cot)),
                $lo
            ));
        }

        foreach (array_chunk($kq->biLoai, 300) as $lo) {
            DB::table('quyet_toan_bi_loai')->insert(array_map(fn ($b) => ['quyet_toan_id' => $phieu->id] + $b, $lo));
        }

        $phieu->update(['tong_tien_sv' => $kq->tongTienSv(), 'tien_quyet_toan' => $kq->tienQuyetToan()]);
    }

    private function capNhatTienBoSung(QuyetToan $phieu): void
    {
        $phieu->update(['tien_bo_sung' => (int) $phieu->chiBoSung()->sum('so_tien')]);
    }

    private function kiemTraKhoan(int $soTien, string $lyDo): void
    {
        if ($soTien === 0) {
            throw new NghiepVuException('Số tiền phải khác 0.');
        }
        if (trim($lyDo) === '') {
            throw new NghiepVuException('Vui lòng ghi lý do của khoản chi.');
        }
    }

    /** @param  list<TrangThaiQuyetToan>  $choPhep */
    private function batBuocTrangThai(QuyetToan $phieu, array $choPhep, string $viec): void
    {
        if (! in_array($phieu->trang_thai, $choPhep, true)) {
            throw new NghiepVuException("Phiếu {$phieu->so_phieu} đang ở trạng thái \"{$phieu->trang_thai->nhan()}\", không {$viec} được. Có thể người khác vừa thao tác; hãy tải lại trang.");
        }
    }

    private function ghiLichSu(QuyetToan $phieu, HanhDongQuyetToan $hd, User $user, ?TrangThaiQuyetToan $tu, ?TrangThaiQuyetToan $den, ?string $lyDo, ?array $duLieu): void
    {
        $phieu->lichSu()->create([
            'hanh_dong' => $hd,
            'tu_trang_thai' => $tu,
            'den_trang_thai' => $den,
            'ly_do' => $lyDo,
            'du_lieu' => $duLieu,
            'nguoi_thuc_hien_id' => $user->id,
            'vai_tro' => $user->vai_tro,
        ]);
    }

    /** Khi UNIQUE báo trùng lúc lưu: tìm đúng các dòng vừa bị người khác lưu trước. */
    private function loiTrungKhiLuu(KetQuaTinh $kq, LoaiQuyetToan $loai): NghiepVuException
    {
        $daCo = KiemTraTrung::moi($kq->duocTinh, $loai);
        $dong = [];
        foreach ($kq->duocTinh as $d) {
            if (isset($daCo[TachDongTien::khoa($d)])) {
                $dong[] = $d + ['trung_voi' => 'Phiếu '.$daCo[TachDongTien::khoa($d)]['so_phieu']];
            }
        }

        return new NghiepVuException('Một số dòng vừa được lưu vào phiếu khác, nên lần lưu này đã bị hủy toàn bộ. Hãy tính lại.', $dong);
    }

    private function guiEmail(QuyetToan $phieu, HanhDongQuyetToan $hd, ?string $lyDo): void
    {
        [$nguoiNhan, $tieuDe, $noiDung] = match ($hd) {
            HanhDongQuyetToan::Gui => [$this->emailDvlk($phieu), 'Phiếu quyết toán mới', 'Trường Đại học Mở TP.HCM đã gửi phiếu quyết toán. Kính nhờ Thầy/Cô xem và bấm "Đồng ý" hoặc "Yêu cầu điều chỉnh".'],
            HanhDongQuyetToan::YeuCauDieuChinh => [$this->emailKeToan(), 'ĐVLK yêu cầu điều chỉnh', 'Đơn vị liên kết yêu cầu điều chỉnh phiếu quyết toán.'],
            HanhDongQuyetToan::ThuHoi => [$this->emailDvlk($phieu), 'Phiếu được thu hồi', 'Phiếu quyết toán đã được thu hồi để điều chỉnh và sẽ được gửi lại sau.'],
            HanhDongQuyetToan::MoLai => [array_merge($this->emailDvlk($phieu), $this->emailKeToan()), 'Phiếu được mở lại', 'Phiếu quyết toán đã hoàn tất được mở lại để điều chỉnh.'],
            default => [[], '', ''],
        };

        $nguoiNhan = array_values(array_unique(array_filter($nguoiNhan)));
        if ($nguoiNhan === []) {
            return;
        }

        try {
            Mail::to($nguoiNhan)->send(new ThongBaoQuyetToan($phieu, $tieuDe, $noiDung, $lyDo));
        } catch (\Throwable $e) {
            // Gửi email lỗi không làm hỏng thao tác đã lưu; ghi log để admin xem.
            Log::warning('Không gửi được email quyết toán '.$phieu->so_phieu.': '.$e->getMessage());
        }
    }

    /** @return list<string> */
    private function emailDvlk(QuyetToan $phieu): array
    {
        return User::query()->where('hoat_dong', true)->where('vai_tro', VaiTro::Dvlk->value)
            ->whereIn('chuc_danh', array_map(fn ($c) => $c->value, array_filter(ChucDanh::cases(), fn ($c) => $c->nhanEmailPhieu())))
            ->whereHas('donVi', fn ($q) => $q->where('don_vi.id', $phieu->don_vi_id))
            ->pluck('email')->all();
    }

    /** @return list<string> */
    private function emailKeToan(): array
    {
        $ds = User::query()->where('hoat_dong', true)->where('vai_tro', VaiTro::KeToan->value)->pluck('email')->all();
        if ($them = CauHinh::lay('email_gui_thong_bao')) {
            $ds[] = $them;
        }

        return $ds;
    }
}
