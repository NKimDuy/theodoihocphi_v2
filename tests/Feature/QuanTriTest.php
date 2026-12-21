<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\LichSuNguoiDung;
use App\Models\NhatKyApi;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class QuanTriTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_chi_admin_vao_quan_tri(): void
    {
        foreach (['ketoan@ou.edu.vn', 'te@dvlk.vn'] as $e) {
            $this->actingAs($this->u($e))->get(route('admin.nguoi-dung.index'))->assertForbidden();
            $this->get(route('admin.api.index'))->assertForbidden();
        }
        $this->actingAs($this->u('admin@ou.edu.vn'));
        foreach (['admin.nguoi-dung.index', 'admin.nguoi-dung.create', 'admin.bang-quyen', 'admin.api.index', 'admin.he-thong.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        foreach (array_keys(\App\Http\Controllers\Admin\NhatKyController::LOAI) as $l) {
            $this->get(route('admin.nhat-ky.index', ['loai' => $l]))->assertOk();
            $this->get(route('admin.nhat-ky.index', ['loai' => $l, 'xuat' => 'excel']))->assertOk();
        }
        $this->get(route('admin.nguoi-dung.index', ['xuat' => 'pdf']))->assertOk();
    }

    public function test_tao_sua_khoa_va_dang_nhap_thay(): void
    {
        Notification::fake();
        $admin = $this->u('admin@ou.edu.vn');
        $te = DonVi::where('ma', 'TE')->first();
        $this->actingAs($admin)->post(route('admin.nguoi-dung.store'), ['email' => 'Moi@DVLK.vn', 'ho_ten' => 'Người mới', 'vai_tro' => 'dvlk'])
            ->assertSessionHasErrors(['chuc_danh', 'don_vi_id']);
        $this->post(route('admin.nguoi-dung.store'), ['email' => 'Moi@DVLK.vn', 'ho_ten' => 'Người mới', 'vai_tro' => 'dvlk', 'chuc_danh' => 'ke_toan',
            'don_vi_id' => [$te->id], 'quyen' => ['xem_doanh_thu'], 'gui_link' => '1'])->assertRedirect();
        $moi = User::where('email', 'moi@dvlk.vn')->firstOrFail();
        $this->assertNull($moi->password);
        $this->assertTrue($moi->coQuyen(\App\Enums\QuyenThem::XemDoanhThu));
        Notification::assertSentTo($moi, ResetPassword::class);

        $this->put(route('admin.nguoi-dung.update', $moi), ['email' => 'moi@dvlk.vn', 'ho_ten' => 'Người mới 2', 'vai_tro' => 'dvlk', 'chuc_danh' => 'lanh_dao', 'don_vi_id' => [$te->id]])
            ->assertSessionHas('success');
        $this->assertFalse($moi->fresh()->coQuyen(\App\Enums\QuyenThem::XemDoanhThu));
        $ls = LichSuNguoiDung::where('user_id', $moi->id)->where('hanh_dong', 'sua')->firstOrFail();
        $this->assertSame('Người mới', $ls->du_lieu['cu']['ho_ten']);

        $this->post(route('admin.nguoi-dung.quyen-hang-loat'), ['user_id' => [$moi->id], 'quyen' => 'xem_thong_ke', 'cach' => 'cap'])->assertSessionHas('success');
        $this->assertTrue($moi->fresh()->coQuyen(\App\Enums\QuyenThem::XemThongKe));

        $this->post(route('admin.nguoi-dung.dang-nhap-thay', $moi))->assertRedirect(route('trang-chu'));
        $this->assertAuthenticatedAs($moi);
        $this->get(route('trang-chu'))->assertOk()->assertSee('Trở về tài khoản admin');
        $this->get(route('admin.nguoi-dung.index'))->assertForbidden();
        $this->post(route('admin.nguoi-dung.thoi-dang-nhap-thay'))->assertRedirect();
        $this->assertAuthenticatedAs($admin);

        $this->post(route('admin.nguoi-dung.khoa', $moi), ['ly_do' => 'Nghỉ việc'])->assertSessionHas('success');
        $this->assertFalse($moi->fresh()->hoat_dong);
        $this->post(route('admin.nguoi-dung.dang-nhap-thay', $moi))->assertSessionHas('error');
        $this->post(route('admin.nguoi-dung.dang-nhap-thay', $admin))->assertSessionHas('error');
        $this->post(route('admin.nguoi-dung.dat-lai', $this->u('te@dvlk.vn')))->assertSessionHas('success');
    }

    public function test_kiem_tra_api_khong_lo_token_va_ghi_nhat_ky(): void
    {
        config(['services.ou_api.token' => 'BI-MAT-KHONG-DUOC-HIEN']);
        $this->actingAs($this->u('admin@ou.edu.vn'))->get(route('admin.api.index'))->assertOk()->assertDontSee('BI-MAT-KHONG-DUOC-HIEN');
        $this->postJson(route('admin.api.goi'), ['api' => 'hptheodp', 'tham_so' => ['nhhk' => '20252', 'maDp' => 'TE']])
            ->assertOk()->assertJson(['thanh_cong' => true])->assertJsonPath('so_dong', 39);
        $this->postJson(route('admin.api.goi'), ['api' => 'hptheodp', 'tham_so' => ['nhhk' => '20252']])->assertStatus(422);
        $this->postJson(route('admin.api.kiem-tra-nhanh'))->assertOk()->assertJson(['thanh_cong' => true]);
        $this->assertSame(2, NhatKyApi::count());
    }

    public function test_cau_hinh_huong_dan_va_quen_mat_khau(): void
    {
        $this->actingAs($this->u('admin@ou.edu.vn'))->put(route('admin.he-thong.cau-hinh'), array_merge(\App\Models\CauHinh::MAC_DINH, ['ky_quyet_toan_ten_1' => 'Người Ký Mới']))
            ->assertSessionHas('success');
        $this->assertSame('Người Ký Mới', \App\Models\CauHinh::lay('ky_quyet_toan_ten_1'));
        $this->post(route('admin.he-thong.xoa-cache'))->assertSessionHas('success');

        $this->get(route('huong-dan.index'))->assertRedirect();
        $this->get(route('huong-dan.show', ['admin', '01-nhiem-vu']))->assertOk()->assertSee('Việc của admin');
        $this->actingAs($this->u('te@dvlk.vn'))->get(route('huong-dan.show', ['ke-toan', '01-quy-trinh']))->assertForbidden();
        $this->get(route('huong-dan.index'))->assertRedirect(route('huong-dan.show', ['dvlk', '01-bat-dau']));
        $this->get(route('huong-dan.show', ['dvlk', '02-xac-nhan-phieu']))->assertOk()->assertSee('<table>', false);

        auth()->logout();
        Notification::fake();
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => 'te@dvlk.vn'])->assertSessionHas('success');
        $this->post(route('password.email'), ['email' => 'khong-co@x.vn'])->assertSessionHas('success');
        $te = $this->u('te@dvlk.vn');
        $token = null;
        Notification::assertSentTo($te, ResetPassword::class, function ($n) use (&$token) { $token = $n->token; return true; });
        $this->post(route('password.update'), ['token' => $token, 'email' => 'te@dvlk.vn', 'password' => 'MoiMoi123', 'password_confirmation' => 'MoiMoi123'])
            ->assertRedirect(route('login'));
        $this->post(route('login.post'), ['email' => 'te@dvlk.vn', 'password' => 'MoiMoi123'])->assertRedirect(route('trang-chu'));
    }
}
