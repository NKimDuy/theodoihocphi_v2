<?php

namespace App\Services\DanhMuc;

use App\Enums\LoaiYeuCau;
use App\Enums\NguonDonViLop;
use App\Enums\NguonTyLe;
use App\Enums\TrangThaiYeuCau;
use App\Exceptions\NghiepVuException;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\LichSuTyLe;
use App\Models\Lop;
use App\Models\User;
use App\Models\YeuCauDanhMuc;
use App\Services\OuApi\OuApiClient;
use Illuminate\Support\Facades\DB;

/**
 * Đơn vị, lớp, phân công lớp (don_vi_lop) và %.
 *  - Đồng bộ API chỉ cập nhật bảng don_vi (tên) và lop. KHÔNG BAO GIỜ ghi vào don_vi_lop.
 *  - Mọi thay đổi % đều ghi lich_su_ty_le.
 */
class DanhMucService
{
    public function __construct(private OuApiClient $api)
    {
    }

    /** @return array{them: int, cap_nhat: int} */
    public function dongBoDonVi(): array
    {
        $them = 0;
        $capNhat = 0;
        DB::transaction(function () use (&$them, &$capNhat) {
            foreach ($this->api->danhSachDonViLienKet() as $dv) {
                $donVi = DonVi::query()->where('ma', $dv['maDp'])->first();
                if ($donVi === null) {
                    DonVi::create(['ma' => $dv['maDp'], 'ten' => $dv['tenDp'], 'nguon' => 'api', 'dong_bo_luc' => now()]);
                    $them++;
                } else {
                    $capNhat += $donVi->ten !== $dv['tenDp'] ? 1 : 0;
                    $donVi->update(['ten' => $dv['tenDp'], 'dong_bo_luc' => now()]);
                }
            }
        });

        return ['them' => $them, 'cap_nhat' => $capNhat];
    }

    /** @return array{them: int, cap_nhat: int, chua_phan_cong: int} */
    public function dongBoLop(): array
    {
        $them = 0;
        $capNhat = 0;
        DB::transaction(function () use (&$them, &$capNhat) {
            foreach ($this->api->danhSachLop() as $l) {
                $lop = Lop::query()->where('ma_lop', $l['maLop'])->first();
                $giaTri = [
                    'ten_lop' => $l['tenLop'], 'nien_khoa' => $l['nienKhoa'] ?: null, 'ten_nganh' => $l['tenNganh'] ?: null,
                    'ma_he' => in_array($l['maHe'], ['TX', 'VL', 'TT'], true) ? $l['maHe'] : null, 'ten_he' => $l['tenHe'] ?: null,
                    'ma_dp' => $l['maDp'] ?: null, 'nguon' => 'api', 'dong_bo_luc' => now(),
                ];
                if ($lop === null) {
                    Lop::create(['ma_lop' => $l['maLop']] + $giaTri);
                    $them++;
                } else {
                    $lop->update($giaTri);
                    $capNhat++;
                }
            }
        });

        return ['them' => $them, 'cap_nhat' => $capNhat, 'chua_phan_cong' => $this->lopChuaPhanCong()->count()];
    }

    /**
     * Lớp có trong bảng lop nhưng chưa nằm trong danh sách của đơn vị nào.
     * Bỏ lớp hệ TT (thi trực tuyến): quyết toán thi tính theo môn và % thi của đơn vị, không cần phân công lớp.
     */
    public function lopChuaPhanCong()
    {
        return Lop::query()->whereNotIn('ma_lop', DonViLop::query()->select('ma_lop'))
            ->where(fn ($q) => $q->whereNull('ma_he')->orWhere('ma_he', '!=', 'TT'))
            ->orderBy('ma_dp')->orderBy('ma_lop');
    }

    /**
     * Admin gán một hoặc nhiều lớp cho đơn vị với cùng một %.
     *
     * @param  list<string>  $maLop
     */
    public function ganLop(DonVi $donVi, array $maLop, int $tyLe, User $admin, NguonDonViLop $nguon = NguonDonViLop::AdminThem, ?string $lyDo = null, ?int $yeuCauId = null): int
    {
        return DB::transaction(function () use ($donVi, $maLop, $tyLe, $admin, $nguon, $lyDo, $yeuCauId) {
            $so = 0;
            foreach (array_unique($maLop) as $ma) {
                abort_unless(Lop::query()->where('ma_lop', $ma)->exists(), 422, "Không có lớp {$ma}.");
                if (DonViLop::query()->where('don_vi_id', $donVi->id)->where('ma_lop', $ma)->exists()) {
                    continue;
                }
                DonViLop::create(['don_vi_id' => $donVi->id, 'ma_lop' => $ma, 'ty_le' => $tyLe, 'nguon' => $nguon]);
                $this->ghiTyLe('lop', $donVi->id, $ma, null, $tyLe, $nguon === NguonDonViLop::YeuCau ? NguonTyLe::YeuCau : NguonTyLe::AdminTuSua, $admin, $lyDo, $yeuCauId);
                $so++;
            }

            return $so;
        });
    }

    /**
     * Sao chép lớp (kèm %) từ đơn vị này sang đơn vị khác. Lớp vẫn giữ ở đơn vị cũ.
     *
     * @param  list<string>  $maLop
     */
    public function saoChepLop(DonVi $tu, DonVi $den, array $maLop, User $admin): int
    {
        if ($tu->id === $den->id) {
            throw new NghiepVuException('Đơn vị nhận phải khác đơn vị nguồn.');
        }

        return DB::transaction(function () use ($tu, $den, $maLop, $admin) {
            $so = 0;
            foreach (DonViLop::query()->where('don_vi_id', $tu->id)->whereIn('ma_lop', $maLop)->get() as $pc) {
                if (DonViLop::query()->where('don_vi_id', $den->id)->where('ma_lop', $pc->ma_lop)->exists()) {
                    continue;
                }
                DonViLop::create([
                    'don_vi_id' => $den->id, 'ma_lop' => $pc->ma_lop, 'ty_le' => $pc->ty_le, 'so_hop_dong' => $pc->so_hop_dong,
                    'nam_hop_dong' => $pc->nam_hop_dong, 'nguon' => NguonDonViLop::SaoChep, 'sao_chep_tu_don_vi_id' => $tu->id,
                ]);
                $this->ghiTyLe('lop', $den->id, $pc->ma_lop, null, $pc->ty_le, NguonTyLe::SaoChep, $admin, "Sao chép từ {$tu->ma}");
                $so++;
            }

            return $so;
        });
    }

    public function suaPhanCong(DonViLop $pc, int $tyLe, ?string $soHopDong, ?string $namHopDong, User $admin, string $lyDo, ?int $yeuCauId = null): void
    {
        DB::transaction(function () use ($pc, $tyLe, $soHopDong, $namHopDong, $admin, $lyDo, $yeuCauId) {
            $cu = $pc->ty_le;
            $pc->update(['ty_le' => $tyLe, 'so_hop_dong' => $soHopDong, 'nam_hop_dong' => $namHopDong]);
            if ($cu !== $tyLe) {
                $this->ghiTyLe('lop', $pc->don_vi_id, $pc->ma_lop, $cu, $tyLe, $yeuCauId ? NguonTyLe::YeuCau : NguonTyLe::AdminTuSua, $admin, $lyDo, $yeuCauId);
            }
        });
    }

    public function suaTyLeThi(DonVi $donVi, int $tyLe, User $admin, string $lyDo, ?int $yeuCauId = null): void
    {
        DB::transaction(function () use ($donVi, $tyLe, $admin, $lyDo, $yeuCauId) {
            $cu = $donVi->ty_le_thi;
            $donVi->update(['ty_le_thi' => $tyLe]);
            if ($cu !== $tyLe) {
                $this->ghiTyLe('thi', $donVi->id, null, $cu, $tyLe, $yeuCauId ? NguonTyLe::YeuCau : NguonTyLe::AdminTuSua, $admin, $lyDo, $yeuCauId);
            }
        });
    }

    /** Duyệt yêu cầu: hệ thống tự cập nhật đúng số đề nghị. */
    public function duyetYeuCau(YeuCauDanhMuc $yc, User $admin, ?string $ghiChu): void
    {
        DB::transaction(function () use ($yc, $admin, $ghiChu) {
            $yc = YeuCauDanhMuc::query()->lockForUpdate()->findOrFail($yc->id);
            if ($yc->trang_thai !== TrangThaiYeuCau::ChoXuLy) {
                throw new NghiepVuException('Yêu cầu đã được xử lý.');
            }
            $lyDo = 'Duyệt yêu cầu #'.$yc->id.': '.$yc->ly_do;

            match ($yc->loai) {
                LoaiYeuCau::SuaTyLeThi => $this->suaTyLeThi($yc->donVi, $yc->ty_le_de_nghi, $admin, $lyDo, $yc->id),
                LoaiYeuCau::ThemLop => $this->ganLop($yc->donVi, [$yc->ma_lop], $yc->ty_le_de_nghi, $admin, NguonDonViLop::YeuCau, $lyDo, $yc->id),
                LoaiYeuCau::SuaTyLeLop => $this->suaPhanCong(
                    DonViLop::query()->where('don_vi_id', $yc->don_vi_id)->where('ma_lop', $yc->ma_lop)->firstOrFail(),
                    $yc->ty_le_de_nghi,
                    DonViLop::query()->where('don_vi_id', $yc->don_vi_id)->where('ma_lop', $yc->ma_lop)->value('so_hop_dong'),
                    DonViLop::query()->where('don_vi_id', $yc->don_vi_id)->where('ma_lop', $yc->ma_lop)->value('nam_hop_dong'),
                    $admin, $lyDo, $yc->id
                ),
            };

            $yc->update(['trang_thai' => TrangThaiYeuCau::DaDuyet, 'nguoi_xu_ly_id' => $admin->id, 'xu_ly_luc' => now(), 'ghi_chu_xu_ly' => $ghiChu]);
        });
    }

    public function tuChoiYeuCau(YeuCauDanhMuc $yc, User $admin, string $ghiChu): void
    {
        if (trim($ghiChu) === '') {
            throw new NghiepVuException('Vui lòng ghi lý do từ chối.');
        }
        if ($yc->trang_thai !== TrangThaiYeuCau::ChoXuLy) {
            throw new NghiepVuException('Yêu cầu đã được xử lý.');
        }
        $yc->update(['trang_thai' => TrangThaiYeuCau::TuChoi, 'nguoi_xu_ly_id' => $admin->id, 'xu_ly_luc' => now(), 'ghi_chu_xu_ly' => $ghiChu]);
    }

    private function ghiTyLe(string $loai, int $donViId, ?string $maLop, ?int $cu, int $moi, NguonTyLe $nguon, ?User $nguoi, ?string $lyDo, ?int $yeuCauId = null): void
    {
        LichSuTyLe::create([
            'loai' => $loai, 'don_vi_id' => $donViId, 'ma_lop' => $maLop, 'ty_le_cu' => $cu, 'ty_le_moi' => $moi,
            'nguon' => $nguon, 'yeu_cau_id' => $yeuCauId, 'ly_do' => $lyDo, 'nguoi_id' => $nguoi?->id,
        ]);
    }
}
