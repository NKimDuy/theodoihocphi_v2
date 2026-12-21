<?php

namespace App\Services\TraCuu;

use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\Lop;
use App\Models\User;
use App\Services\OuApi\OuApiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Tra cứu đơn vị theo học kỳ (gộp 3 menu cũ: thông tin lớp & SV, kết quả đăng ký môn học, doanh thu).
 * Hai API nặng (hptheodp, tkblopdp) được giữ 15 phút để chuyển tab / bấm vào lớp không phải gọi lại.
 */
class TraCuuService
{
    private const PHUT = 15;

    public function __construct(private OuApiClient $api)
    {
    }

    /**
     * Mỗi dòng = 1 môn trong 1 hóa đơn của 1 SV.
     *
     * @return Collection<int, array>
     */
    public function dongHocPhi(DonVi $donVi, string $nhhk, bool $lamMoi = false): Collection
    {
        $khoa = "tc_hp:{$donVi->ma}:{$nhhk}";
        if ($lamMoi) {
            Cache::forget($khoa);
        }

        return collect(Cache::remember($khoa, now()->addMinutes(self::PHUT), function () use ($donVi, $nhhk) {
            $dong = [];
            foreach ($this->api->hocPhiTheoDonVi($nhhk, $donVi->ma) as $hd) {
                $tt = $hd['TTPThu'] ?? null;
                $ngay = is_array($tt) ? ($tt['NgayTChi'] ?? null) : null;
                foreach ($hd['DSMH'] ?? [] as $mh) {
                    $dong[] = [
                        'ma_sv' => (string) $hd['MaSV'], 'ho_lot' => (string) ($hd['HoLotSV'] ?? ''), 'ten' => (string) ($hd['TenSV'] ?? ''),
                        'ma_lop_sv' => (string) ($mh['MaLopSV'] ?? $hd['MaLop'] ?? ''), 'ten_lop_sv' => (string) ($hd['TenLop'] ?? ''),
                        'ma_lop' => (string) ($mh['MaLop'] ?? ''), 'ma_mh' => (string) $mh['MaMH'], 'ten_mh' => (string) ($mh['TenMH'] ?? ''),
                        'nhom_to' => (string) ($mh['NhomTo'] ?? ''), 'so_tc' => (float) ($mh['SoTinChi'] ?? 0),
                        'phai_thu' => (int) round((float) ($mh['PhaiThuMH'] ?? 0)),
                        'da_dong' => $ngay !== null && $ngay !== '', 'ngay_dong' => $ngay ? substr($ngay, 0, 10) : null,
                        'so_ctu' => is_array($tt) ? ($tt['SoCTu'] ?? null) : null, 'id_invoice' => (string) ($hd['IDInvoice'] ?? ''),
                        'is_huy' => $hd['IsHuyInvoice'] ?? null,
                    ];
                }
            }

            return $dong;
        }));
    }

    /** @return Collection<int, array> thời khóa biểu (môn – nhóm) của đơn vị trong học kỳ */
    public function thoiKhoaBieu(DonVi $donVi, string $nhhk, bool $lamMoi = false): Collection
    {
        $khoa = "tc_tkb:{$donVi->ma}:{$nhhk}";
        if ($lamMoi) {
            Cache::forget($khoa);
        }

        return collect(Cache::remember($khoa, now()->addMinutes(self::PHUT), fn () => $this->api->thoiKhoaBieuDonVi($nhhk, $donVi->ma)));
    }

    /** Tab "Lớp": lớp SV của đơn vị (danh sách lớp nhận tiền + lớp xuất hiện trong hóa đơn), kèm số SV và tiền. */
    public function tongHopLop(DonVi $donVi, Collection $dong): Collection
    {
        $lopDonVi = DonViLop::query()->where('don_vi_id', $donVi->id)->with('lop')->get()->keyBy('ma_lop');
        $theoLop = $dong->groupBy('ma_lop_sv');
        $maLop = $theoLop->keys()->merge($lopDonVi->keys())->unique()->sort()->values();

        return $maLop->map(function ($ma) use ($theoLop, $lopDonVi) {
            $d = $theoLop->get($ma, collect());

            return [
                'ma_lop' => $ma,
                'ten_lop' => $lopDonVi->get($ma)?->lop?->ten_lop ?? $d->first()['ten_lop_sv'] ?? '',
                'he' => $lopDonVi->get($ma)?->lop?->ma_he?->value,
                'so_sv' => $d->pluck('ma_sv')->unique()->count(),
                'so_sv_da_dong' => $d->where('da_dong', true)->pluck('ma_sv')->unique()->count(),
                'phai_thu' => $d->sum('phai_thu'),
                'da_dong' => $d->where('da_dong', true)->sum('phai_thu'),
                'trong_ds' => $lopDonVi->has($ma),
            ];
        })->values();
    }

    /** Tab "Đăng ký môn học": mỗi nhóm môn trong TKB, kèm số SV có hóa đơn / đã đóng. */
    public function tongHopMon(Collection $tkb, Collection $dong): Collection
    {
        $theoNhom = $dong->groupBy(fn ($d) => $d['ma_mh'].'|'.$d['nhom_to']);

        return $tkb->map(function ($t) use ($theoNhom) {
            $d = $theoNhom->get(($t['MaMH'] ?? '').'|'.($t['NhomTo'] ?? ''), collect());

            return [
                'ma_mh' => (string) ($t['MaMH'] ?? ''), 'ten_mh' => (string) ($t['TenMH'] ?? ''), 'nhom_to' => (string) ($t['NhomTo'] ?? ''),
                'ma_lop' => (string) ($t['MaLop'] ?? ''), 'ten_lop' => (string) ($t['TenLop'] ?? ''),
                'lich' => (string) ($t['TENDNTGHOC'] ?? ''), 'tu' => $t['TUNGAYTKB'] ?? null, 'den' => $t['DENNGAYTKB'] ?? null,
                'ngay_thi' => ! empty($t['NGAYTHI']) ? substr($t['NGAYTHI'], 8, 2).'/'.substr($t['NGAYTHI'], 5, 2).'/'.substr($t['NGAYTHI'], 0, 4) : null,
                'si_so' => (int) ($t['SiSoTKB'] ?? 0),
                'co_hoa_don' => $d->pluck('ma_sv')->unique()->count(),
                'da_dong' => $d->where('da_dong', true)->pluck('ma_sv')->unique()->count(),
            ];
        })->sortBy(['ma_mh', 'nhom_to'])->values();
    }

    /** Tab "Doanh thu": theo lớp tổ chức môn (lớp được nhận tiền), % theo danh sách của đơn vị. */
    public function doanhThu(DonVi $donVi, Collection $dong): Collection
    {
        $tyLe = DonViLop::query()->where('don_vi_id', $donVi->id)->pluck('ty_le', 'ma_lop');
        $ten = Lop::query()->whereIn('ma_lop', $dong->pluck('ma_lop')->unique())->pluck('ten_lop', 'ma_lop');

        return $dong->groupBy('ma_lop')->map(function ($d, $ma) use ($tyLe, $ten) {
            $daThu = $d->where('da_dong', true)->sum('phai_thu');
            $tl = $tyLe->get($ma);

            return [
                'ma_lop' => $ma, 'ten_lop' => $ten->get($ma, $d->first()['ten_lop_sv']),
                'so_sv' => $d->pluck('ma_sv')->unique()->count(),
                'da_thu' => $daThu, 'chua_thu' => $d->where('da_dong', false)->sum('phai_thu'),
                'ty_le' => $tl, 'du_kien_chi' => $tl === null ? null : intdiv($daThu * $tl + 5000, 10000),
            ];
        })->sortKeys()->values();
    }

    /**
     * Ghép danh sách SV (API lớp / nhóm môn) với tình trạng đóng tiền.
     *
     * @param  list<array>  $dsSv
     * @param  ?string  $maMh  null = cả lớp (gộp mọi môn), có = một môn
     */
    public function ghepTinhTrang(array $dsSv, Collection $dong, ?string $maMh = null): Collection
    {
        $dongSv = $dong->when($maMh, fn ($c) => $c->where('ma_mh', $maMh))->groupBy('ma_sv');

        return collect($dsSv)->map(function ($sv) use ($dongSv) {
            $d = $dongSv->get($sv['MaSV'], collect());
            $tinhTrang = $d->isEmpty() ? 'chua_co_hoa_don' : ($d->every(fn ($x) => $x['da_dong']) ? 'da_dong' : 'chua_dong');

            return [
                'ma_sv' => $sv['MaSV'], 'ho_lot' => $sv['HoLotSV'] ?? '', 'ten' => $sv['TenSV'] ?? '', 'ngay_sinh' => $sv['NgaySinhC'] ?? '',
                'phai' => $sv['PHAI'] ?? '', 'ma_lop' => $sv['MaLop'] ?? '', 'ten_lop' => $sv['TenLop'] ?? '',
                'so_mon' => $d->pluck('ma_mh')->unique()->count(), 'phai_thu' => $d->sum('phai_thu'), 'da_dong' => $d->where('da_dong', true)->sum('phai_thu'),
                'ngay_dong' => $d->where('da_dong', true)->max('ngay_dong'), 'tinh_trang' => $tinhTrang,
            ];
        })->sortBy([['ten', 'asc'], ['ho_lot', 'asc']])->values();
    }

    /** ĐVLK chỉ xem SV của lớp thuộc đơn vị mình (lớp nằm trong danh sách don_vi_lop, hoặc API báo lớp thuộc đơn vị mình). */
    public function duocXemLop(User $user, ?string $maLop): bool
    {
        if ($user->laNoiBo()) {
            return true;
        }
        if ($maLop === null || $maLop === '') {
            return false;
        }
        $donVi = $user->donViDuocXem()->get(['id', 'ma']);

        return DonViLop::query()->where('ma_lop', $maLop)->whereIn('don_vi_id', $donVi->pluck('id'))->exists()
            || Lop::query()->where('ma_lop', $maLop)->whereIn('ma_dp', $donVi->pluck('ma'))->exists();
    }

    public static function nhanTinhTrang(string $tt): array
    {
        return match ($tt) {
            'da_dong' => ['Đã đóng', 'success'],
            'chua_dong' => ['Chưa đóng', 'warning'],
            default => ['Chưa có hóa đơn', 'secondary'],
        };
    }
}
