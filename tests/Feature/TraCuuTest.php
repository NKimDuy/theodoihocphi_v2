<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TraCuuTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_tra_cuu_don_vi_ba_tab_va_xuat(): void
    {
        $te = DonVi::where('ma', 'TE')->first();
        $this->actingAs($this->u('ketoan@ou.edu.vn'))->get(route('tra-cuu.index'))->assertOk()->assertSee('Chọn một đơn vị');
        $this->get(route('tra-cuu.index', ['don_vi_id' => $te->id, 'nhhk' => '20252']))->assertOk()
            ->assertSee('TE124411')->assertSee('BADM1305')->assertSee('Doanh thu');
        $this->get(route('tra-cuu.lop', 'TE124411'))->assertOk()->assertSee('Đã đóng');
        $this->get(route('tra-cuu.mon', ['ma_mh' => 'BADM1305', 'nhom_to' => 'TE124']))->assertOk()->assertSee('Nhóm TE124');
        $this->get(route('tra-cuu.mon', ['ma_mh' => 'XXXX', 'nhom_to' => 'TE124']))->assertNotFound();
        foreach (['lop', 'mon', 'doanh-thu'] as $b) {
            $this->get(route('tra-cuu.xuat', [$b, 'excel']))->assertOk();
        }
        $this->get(route('tra-cuu.xuat', ['ds-lop', 'pdf', 'ma_lop' => 'TE124411']))->assertOk();
        $this->get(route('tra-cuu.xuat', ['ds-mon', 'excel', 'ma_mh' => 'BADM1305', 'nhom_to' => 'TE124']))->assertOk();
    }

    public function test_dvlk_chi_xem_don_vi_minh_va_doanh_thu_theo_quyen(): void
    {
        $this->actingAs($this->u('te@dvlk.vn'))->get(route('tra-cuu.index', ['nhhk' => '20252']))->assertOk()->assertSee('TE124411')->assertSee('Doanh thu');
        $this->get(route('tra-cuu.lop', 'NX123342'))->assertForbidden();
        $this->get(route('sinh-vien.show', '36211001TE1'))->assertOk()->assertSee('Phúc');
        $this->get(route('sinh-vien.show', '72242002NX1'))->assertForbidden();
        $this->get(route('sinh-vien.xuat', ['36211001TE1', 'excel']))->assertOk();
        $this->get(route('thong-ke.index'))->assertForbidden();

        // ts@dvlk.vn không có quyền xem doanh thu
        $this->actingAs($this->u('ts@dvlk.vn'))->get(route('tra-cuu.index', ['nhhk' => '20252']))->assertOk()->assertDontSee('tab-dt');
        $this->get(route('tra-cuu.xuat', ['doanh-thu', 'excel']))->assertForbidden();
    }

    public function test_tim_sinh_vien_va_thong_ke(): void
    {
        $this->actingAs($this->u('ketoan@ou.edu.vn'))->get(route('sinh-vien.tim'))->assertOk();
        $this->get(route('sinh-vien.tim', ['mssv' => '36211001te1']))->assertRedirect(route('sinh-vien.show', '36211001TE1'));
        $this->get(route('sinh-vien.show', '36211001TE1'))->assertOk()->assertSee('Hóa đơn học phí');
        $this->get(route('sinh-vien.tim'))->assertSee('Xem gần đây');
        $this->get(route('thong-ke.index'))->assertOk()->assertSee('Thống kê quyết toán');
        $this->get(route('thong-ke.index', ['xuat' => 'pdf']))->assertOk();
    }
}
