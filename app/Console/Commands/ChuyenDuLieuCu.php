<?php

namespace App\Console\Commands;

use App\Enums\ChucDanh;
use App\Enums\NguonDonViLop;
use App\Enums\NguonTyLe;
use App\Enums\QuyenThem;
use App\Enums\VaiTro;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\LichSuTyLe;
use App\Models\Lop;
use App\Models\User;
use App\Models\UserQuyenThem;
use App\Services\DanhMuc\DanhMucService;
use App\Services\Xuat\BangXuat;
use App\Services\Xuat\XuatExcel;
use App\Support\DinhDang;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Chuyển danh mục và tài khoản từ các bảng của hệ thống cũ (nằm cùng database) sang bảng mới.
 * Bảng cũ KHÔNG bị sửa/xóa. Chạy lại nhiều lần được: cái gì đã có thì bỏ qua.
 *
 *   php artisan chuyen-du-lieu --thu     → chỉ kiểm tra, không ghi gì, vẫn xuất báo cáo
 *   php artisan chuyen-du-lieu           → ghi thật
 *   php artisan chuyen-du-lieu --khong-api → không gọi API (máy không ra được mạng)
 *
 * Báo cáo Excel (storage/app/chuyen-du-lieu-*.xlsx) liệt kê mọi dòng bị bỏ qua và lý do, để admin xử lý tay.
 */
class ChuyenDuLieuCu extends Command
{
    protected $signature = 'chuyen-du-lieu {--thu : Chỉ kiểm tra, không ghi} {--khong-api : Không đồng bộ API trước khi chuyển}';

    protected $description = 'Chuyển đơn vị, lớp, % và người dùng từ hệ thống cũ sang hệ thống mới, kèm báo cáo đối chiếu';

    private const CHUC_NANG = [
        'Super admin' => [VaiTro::Admin, null], 'Admin ĐTTX' => [VaiTro::Admin, null],
        'Kế toán đại học Mở' => [VaiTro::KeToan, null],
        'Lãnh đạo tại ĐVLK' => [VaiTro::Dvlk, ChucDanh::LanhDao], 'Kế toán tại ĐVLK' => [VaiTro::Dvlk, ChucDanh::KeToan],
        'Quản lý đào tạo ĐVLK' => [VaiTro::Dvlk, ChucDanh::QuanLyDaoTao],
    ];

    private const QUYEN = ['revenue' => QuyenThem::XemDoanhThu, 'statistical' => QuyenThem::XemThongKe];

    /** @var array<string, list<array>> */
    private array $baoCao = ['tong' => [], 'bo_qua' => [], 'luu_y' => []];

    public function handle(DanhMucService $danhMuc, XuatExcel $excel): int
    {
        foreach (['link_unit', 'link_unit_accounting', 'elo_link_unit_accounting', 'user', 'user_link_unit', 'user_action'] as $b) {
            if (! Schema::hasTable($b)) {
                $this->error("Không thấy bảng cũ `{$b}`. Lệnh này chạy trên database đã có dữ liệu hệ thống cũ.");

                return self::FAILURE;
            }
        }
        $thu = (bool) $this->option('thu');
        $this->info($thu ? 'CHẠY THỬ — không ghi gì vào database.' : 'Chạy thật.');

        if (! $this->option('khong-api') && ! $thu) {
            $this->line('Đồng bộ đơn vị và lớp từ API…');
            $dv = $danhMuc->dongBoDonVi();
            $lop = $danhMuc->dongBoLop();
            $this->ghiTong('API: đơn vị thêm mới', $dv['them']);
            $this->ghiTong('API: lớp thêm mới', $lop['them']);
        }

        DB::beginTransaction();
        try {
            $this->donVi();
            $this->phanCong();
            $this->tyLeThi();
            $this->nguoiDung();
            $thu ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Lỗi, đã hoàn tác toàn bộ: '.$e->getMessage());

            return self::FAILURE;
        }

        $tep = storage_path('app/chuyen-du-lieu-'.($thu ? 'thu-' : '').now()->format('Ymd-His').'.xlsx');
        $excel->luuTep($tep, [
            new BangXuat('Tổng hợp chuyển dữ liệu'.($thu ? ' (CHẠY THỬ)' : ''), ['muc' => ['nhan' => 'Mục', 'rong' => 50], 'so' => ['nhan' => 'Số', 'kieu' => 'so']], $this->baoCao['tong'], [now()->format('d/m/Y H:i')], 'Tổng hợp', false),
            new BangXuat('Dòng bị bỏ qua — cần xử lý tay', ['bang' => ['nhan' => 'Bảng cũ', 'rong' => 22], 'khoa' => ['nhan' => 'Dòng', 'rong' => 30], 'ly_do' => ['nhan' => 'Lý do', 'rong' => 60]], $this->baoCao['bo_qua'], [], 'Bỏ qua', false),
            new BangXuat('Đã chuyển nhưng cần xem lại', ['bang' => ['nhan' => 'Bảng cũ', 'rong' => 22], 'khoa' => ['nhan' => 'Dòng', 'rong' => 30], 'ly_do' => ['nhan' => 'Ghi chú', 'rong' => 60]], $this->baoCao['luu_y'], [], 'Lưu ý', false),
        ]);

        $this->table(['Mục', 'Số'], array_map(fn ($r) => [$r['muc'], $r['so']], $this->baoCao['tong']));
        $this->line('Bỏ qua: '.count($this->baoCao['bo_qua']).' dòng · Cần xem lại: '.count($this->baoCao['luu_y']).' dòng');
        $this->info('Báo cáo: '.$tep);

        return self::SUCCESS;
    }

    /** link_unit → don_vi (đơn vị API chưa có thì thêm, nguồn admin_them). */
    private function donVi(): void
    {
        $them = 0;
        foreach (DB::table('link_unit')->get() as $r) {
            $ma = strtoupper(trim((string) $r->unit_id));
            if ($ma === '') {
                continue;
            }
            if (! DonVi::query()->where('ma', $ma)->exists()) {
                DonVi::create(['ma' => $ma, 'ten' => trim((string) $r->descript) ?: $ma, 'nguon' => 'admin_them']);
                $this->luuY('link_unit', $ma, 'API không có đơn vị này → đã thêm (nguồn admin thêm).');
                $them++;
            }
        }
        $this->ghiTong('Đơn vị thêm từ dữ liệu cũ', $them);
    }

    /** link_unit_accounting → lop (nếu API chưa có) + don_vi_lop (nguồn du_lieu_cu). */
    private function phanCong(): void
    {
        $lopMoi = 0;
        $pc = 0;
        $daCo = 0;
        foreach (DB::table('link_unit_accounting')->orderBy('unit')->orderBy('id_class')->get() as $r) {
            $maDv = strtoupper(trim((string) $r->unit));
            $maLop = strtoupper(trim((string) $r->id_class));
            $khoa = $maDv.' / '.$maLop;
            $donVi = DonVi::query()->where('ma', $maDv)->first();
            if ($donVi === null || $maLop === '') {
                $this->boQua('link_unit_accounting', $khoa, $donVi === null ? 'Không có đơn vị '.$maDv : 'Mã lớp trống');

                continue;
            }
            $phanTram = trim((string) $r->percent_accounting);
            $tyLe = DinhDang::thuDocTyLe($phanTram);
            if ($tyLe === null) {
                $this->boQua('link_unit_accounting', $khoa, $phanTram === '' ? '% trống — admin gán lại % (lớp này sẽ nằm ở "Không tính" cho tới khi gán).' : "% không hợp lệ: {$phanTram}");

                continue;
            }
            $he = match (strtolower(trim((string) $r->tier))) { 'tx' => 'TX', 'vl' => 'VL', default => null };

            $lop = Lop::query()->where('ma_lop', $maLop)->first();
            if ($lop === null) {
                Lop::create(['ma_lop' => $maLop, 'ten_lop' => trim((string) $r->class_name) ?: null, 'ma_he' => $he, 'nguon' => 'du_lieu_cu']);
                $lopMoi++;
                if ($he === null) {
                    $this->luuY('link_unit_accounting', $khoa, 'Hệ trống/không rõ ("'.$r->tier.'") — tiền của lớp sẽ bị loại "khác hệ" cho tới khi lớp được đồng bộ từ API.');
                }
                if (str_starts_with($maLop, '_')) {
                    $this->luuY('link_unit_accounting', $khoa, 'Mã lớp đặc biệt (bắt đầu bằng "_") — API không trả tiền cho mã này.');
                }
            } elseif ($he !== null && $lop->ma_he !== null && $lop->ma_he->value !== $he) {
                $this->luuY('link_unit_accounting', $khoa, "Hệ cũ {$he} khác hệ API {$lop->ma_he->value} — dùng hệ API.");
            }
            if (! str_starts_with($maLop, $maDv) && ! str_starts_with($maLop, '_')) {
                $this->luuY('link_unit_accounting', $khoa, 'Mã lớp không bắt đầu bằng mã đơn vị (lớp sao chép từ đơn vị khác).');
            }

            $cu = DonViLop::query()->where('don_vi_id', $donVi->id)->where('ma_lop', $maLop)->first();
            if ($cu !== null) {
                if ($cu->ty_le !== $tyLe) {
                    $this->boQua('link_unit_accounting', $khoa, 'Dòng trùng với % khác ('.DinhDang::tyLe($cu->ty_le).' và '.DinhDang::tyLe($tyLe).') — giữ dòng đầu, admin kiểm tra.');
                } else {
                    $daCo++;
                }

                continue;
            }
            DonViLop::create([
                'don_vi_id' => $donVi->id, 'ma_lop' => $maLop, 'ty_le' => $tyLe, 'nguon' => NguonDonViLop::DuLieuCu,
                'so_hop_dong' => trim((string) $r->id_contract) ?: null, 'nam_hop_dong' => trim((string) $r->year_contract) ?: null,
            ]);
            LichSuTyLe::create(['loai' => 'lop', 'don_vi_id' => $donVi->id, 'ma_lop' => $maLop, 'ty_le_cu' => null, 'ty_le_moi' => $tyLe,
                'nguon' => NguonTyLe::DuLieuCu, 'ly_do' => 'Chuyển từ hệ thống cũ']);
            $pc++;
        }
        $this->ghiTong('Lớp thêm từ dữ liệu cũ (API chưa có)', $lopMoi);
        $this->ghiTong('Phân công lớp – đơn vị đã chuyển', $pc);
        $this->ghiTong('Phân công đã có sẵn (bỏ qua)', $daCo);
    }

    /** elo_link_unit_accounting → % thi + hợp đồng thi của đơn vị. */
    private function tyLeThi(): void
    {
        $so = 0;
        foreach (DB::table('elo_link_unit_accounting')->get() as $r) {
            $ma = strtoupper(trim((string) $r->id_unit));
            $donVi = DonVi::query()->where('ma', $ma)->first();
            $tyLe = DinhDang::thuDocTyLe($r->percent_accounting);
            if ($donVi === null || $tyLe === null) {
                $this->boQua('elo_link_unit_accounting', $ma, $donVi === null ? 'Không có đơn vị' : '% thi trống/không hợp lệ: '.$r->percent_accounting);

                continue;
            }
            if ($donVi->ty_le_thi !== null) {
                continue; // đã có (chạy lại lần 2)
            }
            $donVi->update(['ty_le_thi' => $tyLe, 'so_hop_dong_thi' => trim((string) $r->id_contract) ?: null, 'nam_hop_dong_thi' => trim((string) $r->year_contract) ?: null]);
            LichSuTyLe::create(['loai' => 'thi', 'don_vi_id' => $donVi->id, 'ty_le_cu' => null, 'ty_le_moi' => $tyLe, 'nguon' => NguonTyLe::DuLieuCu, 'ly_do' => 'Chuyển từ hệ thống cũ']);
            $so++;
        }
        $this->ghiTong('Đơn vị có % thi đã chuyển', $so);
    }

    /** user + user_link_unit + user_action → users, user_don_vi, user_quyen_them. Mật khẩu cũ giữ dạng băm, đăng nhập lần đầu tự nâng cấp. */
    private function nguoiDung(): void
    {
        $so = 0;
        $donViTheoMa = DonVi::query()->pluck('id', 'ma');
        $lienKet = DB::table('user_link_unit')->get()->groupBy(fn ($r) => Str::lower(trim($r->mail)));
        $hanhDong = DB::table('user_action')->get()->groupBy(fn ($r) => Str::lower(trim($r->mail)));
        $sach = fn ($v) => in_array(trim((string) $v), ['', 'null', 'NULL'], true) ? null : trim((string) $v);

        foreach (DB::table('user')->get() as $r) {
            $email = Str::lower(trim((string) $r->mail));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->boQua('user', $email, 'Email không hợp lệ');

                continue;
            }
            if (User::query()->where('email', $email)->exists()) {
                continue;
            }
            $map = self::CHUC_NANG[trim((string) $r->function)] ?? null;
            if ($map === null) {
                $this->boQua('user', $email, 'Chức năng lạ: '.$r->function);

                continue;
            }
            [$vaiTro, $chucDanh] = $map;
            $u = new User(['email' => $email, 'ho_ten' => $sach($r->full_name) ?? $email, 'dien_thoai' => $sach($r->phone),
                'vai_tro' => $vaiTro, 'chuc_danh' => $chucDanh, 'hoat_dong' => trim((string) $r->status) === 'active']);
            $u->forceFill(['mat_khau_cu' => $sach($r->password1), 'mat_khau_cu_2' => $sach($r->password2)])->save();
            if ($sach($r->full_name) === null) {
                $this->luuY('user', $email, 'Không có họ tên — đã tạm dùng email.');
            }

            if ($vaiTro === VaiTro::Dvlk) {
                $ids = [];
                foreach ($lienKet->get($email, collect()) as $l) {
                    $id = $donViTheoMa[strtoupper(trim($l->unit_id))] ?? null;
                    $id ? $ids[] = $id : $this->boQua('user_link_unit', $email.' / '.$l->unit_id, 'Không có đơn vị');
                }
                $u->donVi()->sync(array_unique($ids));
                if ($ids === []) {
                    $this->luuY('user', $email, 'ĐVLK chưa gắn đơn vị nào — sẽ không xem được gì.');
                }
                foreach ($hanhDong->get($email, collect()) as $h) {
                    if ($q = self::QUYEN[$h->action_id] ?? null) {
                        UserQuyenThem::query()->firstOrCreate(['user_id' => $u->id, 'quyen' => $q->value]);
                    }
                }
            }
            $so++;
        }
        $this->ghiTong('Người dùng đã chuyển', $so);
    }

    private function ghiTong(string $muc, int $so): void
    {
        $this->baoCao['tong'][] = ['muc' => $muc, 'so' => $so];
    }

    private function boQua(string $bang, string $khoa, string $lyDo): void
    {
        $this->baoCao['bo_qua'][] = ['bang' => $bang, 'khoa' => $khoa, 'ly_do' => $lyDo];
    }

    private function luuY(string $bang, string $khoa, string $lyDo): void
    {
        $this->baoCao['luu_y'][] = ['bang' => $bang, 'khoa' => $khoa, 'ly_do' => $lyDo];
    }
}
