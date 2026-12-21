<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\Lop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChuyenDuLieuTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_chuyen_danh_muc_va_nguoi_dung(): void
    {
        DB::table('link_unit')->insert([['unit_id' => 'TE', 'descript' => 'Tên cũ'], ['unit_id' => 'ZZ', 'descript' => 'Đơn vị chỉ có ở hệ cũ']]);
        DB::table('link_unit_accounting')->insert([
            ['unit' => 'ZZ', 'id_class' => 'ZZ1234', 'class_name' => 'Lớp ZZ', 'id_contract' => '1/HĐ', 'year_contract' => '2024', 'tier' => 'tx', 'full_tier' => 'Từ xa', 'percent_accounting' => '17.5', 'id_group' => null],
            ['unit' => 'ZZ', 'id_class' => 'ZZ1234', 'class_name' => 'Lớp ZZ', 'id_contract' => '1/HĐ', 'year_contract' => '2024', 'tier' => 'tx', 'full_tier' => 'Từ xa', 'percent_accounting' => '17.5', 'id_group' => null],
            ['unit' => 'ZZ', 'id_class' => 'TE124411', 'class_name' => 'x', 'id_contract' => null, 'year_contract' => null, 'tier' => 'TX', 'full_tier' => null, 'percent_accounting' => '15', 'id_group' => null],
            ['unit' => 'ZZ', 'id_class' => 'ZZ9999', 'class_name' => 'Lớp thiếu %', 'id_contract' => null, 'year_contract' => null, 'tier' => 'vl', 'full_tier' => null, 'percent_accounting' => '', 'id_group' => null],
        ]);
        DB::table('elo_link_unit_accounting')->insert(['id_unit' => 'ZZ', 'name_unit' => 'ZZ', 'id_contract' => '9/HĐ', 'year_contract' => '2025', 'tier' => 'tt', 'full_tier' => null, 'percent_accounting' => '5']);
        DB::table('user')->insert([
            ['mail' => 'LanhDao@zz.vn', 'password1' => str_repeat('a', 64), 'password2' => str_repeat('b', 64), 'full_name' => 'Lãnh đạo ZZ', 'phone' => 'null', 'function' => 'Lãnh đạo tại ĐVLK', 'status' => 'active'],
            ['mail' => 'kt@ou.vn', 'password1' => str_repeat('c', 64), 'password2' => null, 'full_name' => 'null', 'phone' => '', 'function' => 'Kế toán đại học Mở', 'status' => 'unactive'],
            ['mail' => 'la@zz.vn', 'password1' => null, 'password2' => null, 'full_name' => 'X', 'phone' => '', 'function' => 'Chức năng lạ', 'status' => 'active'],
        ]);
        DB::table('user_link_unit')->insert([['mail' => 'lanhdao@zz.vn', 'unit_id' => 'ZZ'], ['mail' => 'lanhdao@zz.vn', 'unit_id' => 'KHONGCO']]);
        DB::table('user_action')->insert([['mail' => 'lanhdao@zz.vn', 'action_id' => 'revenue'], ['mail' => 'lanhdao@zz.vn', 'action_id' => 'search']]);

        $this->artisan('chuyen-du-lieu', ['--thu' => true, '--khong-api' => true])->assertSuccessful();
        $this->assertNull(DonVi::where('ma', 'ZZ')->first(), 'Chạy thử không được ghi');

        $this->artisan('chuyen-du-lieu', ['--khong-api' => true])->assertSuccessful();
        $zz = DonVi::where('ma', 'ZZ')->firstOrFail();
        $this->assertSame('admin_them', $zz->nguon);
        $this->assertSame('Trường Cao Đẳng Buôn Ma Thuột', DonVi::where('ma', 'TE')->value('ten'), 'Không đè tên từ API');
        $this->assertSame(500, $zz->ty_le_thi);
        $this->assertSame(1750, DonViLop::where('don_vi_id', $zz->id)->where('ma_lop', 'ZZ1234')->value('ty_le'));
        $this->assertSame('du_lieu_cu', Lop::where('ma_lop', 'ZZ1234')->value('nguon'));
        $this->assertSame('api', Lop::where('ma_lop', 'TE124411')->value('nguon'), 'Lớp API giữ nguyên');
        $this->assertSame(1500, DonViLop::where('don_vi_id', $zz->id)->where('ma_lop', 'TE124411')->value('ty_le'));
        $this->assertFalse(DonViLop::where('ma_lop', 'ZZ9999')->exists(), '% trống không chuyển');

        $ld = User::where('email', 'lanhdao@zz.vn')->firstOrFail();
        $this->assertSame('dvlk', $ld->vai_tro->value);
        $this->assertSame('lanh_dao', $ld->chuc_danh->value);
        $this->assertNull($ld->dien_thoai);
        $this->assertSame([$zz->id], $ld->donVi->pluck('id')->all());
        $this->assertTrue($ld->coQuyen(\App\Enums\QuyenThem::XemDoanhThu));
        $this->assertNotNull($ld->mat_khau_cu);
        $kt = User::where('email', 'kt@ou.vn')->firstOrFail();
        $this->assertSame('ke_toan', $kt->vai_tro->value);
        $this->assertFalse($kt->hoat_dong);
        $this->assertNull(User::where('email', 'la@zz.vn')->first());

        // Chạy lại lần 2 không nhân đôi
        $this->artisan('chuyen-du-lieu', ['--khong-api' => true])->assertSuccessful();
        $this->assertSame(1, DonViLop::where('ma_lop', 'ZZ1234')->count());
        $this->assertSame(1, User::where('email', 'lanhdao@zz.vn')->count());
        array_map('unlink', glob(storage_path('app/chuyen-du-lieu-*.xlsx')) ?: []); // dọn báo cáo do test tạo
    }
}
