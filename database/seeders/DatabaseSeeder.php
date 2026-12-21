<?php

namespace Database\Seeders;

use App\Enums\ChucDanh;
use App\Enums\NguonDonViLop;
use App\Enums\QuyenThem;
use App\Enums\VaiTro;
use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\User;
use App\Services\DanhMuc\DanhMucService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dữ liệu chạy thử với API giả lập (OU_API_GIA_LAP=true). Không dùng trên server thật.
 * Tài khoản: admin@ou.edu.vn, ketoan@ou.edu.vn, te@dvlk.vn (ĐVLK TE), ts@dvlk.vn (ĐVLK TS), tn@dvlk.vn (ĐVLK TN). Mật khẩu: MatKhau@123
 */
class DatabaseSeeder extends Seeder
{
    public function run(DanhMucService $danhMuc): void
    {
        $danhMuc->dongBoDonVi();
        $danhMuc->dongBoLop();

        DonVi::query()->whereIn('ma', ['NX', 'NXD'])->update(['con_quyet_toan' => false]);
        DonVi::query()->where('ma', 'TN')->update(['ty_le_thi' => 500, 'so_hop_dong_thi' => '125/HĐ-ĐHM', 'nam_hop_dong_thi' => '2024']);
        DonVi::query()->where('ma', 'TH')->update(['ty_le_thi' => 500]);

        $admin = User::create(['email' => 'admin@ou.edu.vn', 'ho_ten' => 'Quản trị hệ thống', 'password' => 'MatKhau@123', 'vai_tro' => VaiTro::Admin]);
        User::create(['email' => 'ketoan@ou.edu.vn', 'ho_ten' => 'Kế toán Trường', 'password' => 'MatKhau@123', 'vai_tro' => VaiTro::KeToan]);

        // Danh sách lớp + % (giống dữ liệu cũ: lớp NX được sao chép sang TS, B2; NXD ngừng quyết toán).
        $phanCong = [
            'TE' => ['TE124411' => 1700, 'TE524411' => 1700, 'TE123341' => 2000, 'TE223343' => 2000, 'TE123812' => 0, 'TE523812' => 1700, 'TE721411' => 1500],
            'NXD' => ['NX123342' => 3000, 'NX223342' => 3000, 'NX221702' => 2500],
            'TS' => ['NX123342' => 3000, 'NX223342' => 3000, 'NX221702' => 2500],
            'B2' => ['NX123342' => 3000, 'NX223342' => 3000, 'NX221702' => 2500],
            'VU' => ['VT123341' => 2700],
        ];
        foreach ($phanCong as $ma => $lop) {
            $donVi = DonVi::where('ma', $ma)->firstOrFail();
            foreach ($lop as $maLop => $tyLe) {
                DonViLop::create(['don_vi_id' => $donVi->id, 'ma_lop' => $maLop, 'ty_le' => $tyLe, 'nguon' => NguonDonViLop::DuLieuCu,
                    'so_hop_dong' => '596/HĐ-ĐHM', 'nam_hop_dong' => '2023']);
            }
        }

        $taoDvlk = function (string $email, string $ten, ChucDanh $cd, array $ma, array $quyen = []) {
            $u = User::create(['email' => $email, 'ho_ten' => $ten, 'password' => 'MatKhau@123', 'vai_tro' => VaiTro::Dvlk, 'chuc_danh' => $cd]);
            $u->donVi()->attach(DonVi::whereIn('ma', $ma)->pluck('id'));
            foreach ($quyen as $q) {
                $u->quyenThem()->create(['quyen' => $q->value]);
            }
        };
        $taoDvlk('te@dvlk.vn', 'Kế toán CĐ Buôn Ma Thuột', ChucDanh::KeToan, ['TE'], [QuyenThem::XemDoanhThu]);
        $taoDvlk('ts@dvlk.vn', 'Lãnh đạo PH Xuân Thới Sơn', ChucDanh::LanhDao, ['TS']);
        $taoDvlk('tn@dvlk.vn', 'Kế toán TT Tân Ninh', ChucDanh::KeToan, ['TN']);

        // Một dòng "đã quyết toán ở hệ thống cũ" để thấy trường hợp này khi tính phiếu TE.
        $hd = collect(app(\App\Services\OuApi\GiaLapOuApi::class)->tra('qltv/hptheodpdaterangev1', ['madp' => 'TE', 'fromdate' => '01/12/2025', 'todate' => '31/03/2026']))->first();
        if ($hd) {
            DB::table('accounting')->insert(['ID_accounting' => 'TEtx2604012026r1', 'ma_dvlk' => 'TE', 'dvlk' => 'Trường Trung cấp Buôn Ma Thuột', 'tier' => 'tx', 'total' => '0', 'status' => 1]);
            DB::table('student_accounting')->insert(['mssv' => $hd['MaSV'], 'first_name' => $hd['HoLotSV'], 'last_name' => $hd['TenSV'],
                'id_group' => $hd['DSMH'][0]['MaLop'], 'id_bill' => $hd['IDPThu'], 'fee_bill' => '0', 'ID_accounting' => 'TEtx2604012026r1']);
        }
    }
}
