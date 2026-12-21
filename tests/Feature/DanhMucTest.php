<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\DonViLop;
use App\Models\LichSuTyLe;
use App\Models\User;
use App\Models\YeuCauDanhMuc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DanhMucTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_quyen_xem_va_sua(): void
    {
        $te = DonVi::where('ma', 'TE')->first();
        $this->actingAs($this->u('te@dvlk.vn'))->get(route('danh-muc.don-vi.index'))->assertForbidden();
        $this->actingAs($this->u('ketoan@ou.edu.vn'))->get(route('danh-muc.don-vi.index'))->assertOk()->assertSee('TE');
        $this->get(route('danh-muc.don-vi.show', $te))->assertOk()->assertSee('Đề nghị thêm lớp');
        $this->get(route('danh-muc.lop.index', ['loc' => 'chua_co']))->assertOk()->assertSee('TE624411');
        $this->post(route('danh-muc.lop.gan'), ['ma_lop' => ['TE624411'], 'don_vi_id' => $te->id, 'ty_le' => '17'])->assertForbidden();
        foreach (['pdf', 'excel'] as $x) {
            $this->get(route('danh-muc.don-vi.index', ['xuat' => $x]))->assertOk();
            $this->get(route('danh-muc.lop.index', ['loc' => 'chua_co', 'xuat' => $x]))->assertOk();
            $this->get(route('danh-muc.don-vi.show', [$te, 'xuat' => $x]))->assertOk();
        }
    }

    public function test_admin_gan_sao_chep_sua_go(): void
    {
        $admin = $this->u('admin@ou.edu.vn');
        $te = DonVi::where('ma', 'TE')->first();
        $ts = DonVi::where('ma', 'TS')->first();
        $this->actingAs($admin)->get(route('danh-muc.lop.index'))->assertOk();

        $this->post(route('danh-muc.lop.gan'), ['ma_lop' => ['TE624411'], 'don_vi_id' => $te->id, 'ty_le' => '17,5'])->assertSessionHas('success');
        $pc = DonViLop::where('don_vi_id', $te->id)->where('ma_lop', 'TE624411')->firstOrFail();
        $this->assertSame(1750, $pc->ty_le);
        $this->post(route('danh-muc.lop.gan'), ['ma_lop' => ['TE624411'], 'don_vi_id' => $te->id, 'ty_le' => 'abc'])->assertSessionHasErrors('ty_le');

        $this->post(route('danh-muc.lop.sao-chep'), ['tu_don_vi_id' => $te->id, 'den_don_vi_id' => $ts->id, 'ma_lop' => ['TE624411']])->assertSessionHas('success');
        $this->assertSame(1750, DonViLop::where('don_vi_id', $ts->id)->where('ma_lop', 'TE624411')->value('ty_le'));

        $this->put(route('danh-muc.lop.sua-phan-cong', $pc), ['ty_le' => '20'])->assertSessionHasErrors('ly_do');
        $this->put(route('danh-muc.lop.sua-phan-cong', $pc), ['ty_le' => '20', 'ly_do' => 'Theo hợp đồng mới'])->assertSessionHas('success');
        $this->assertSame(2000, $pc->fresh()->ty_le);
        $this->assertSame(1, LichSuTyLe::where('ma_lop', 'TE624411')->where('ty_le_cu', 1750)->where('ty_le_moi', 2000)->count());

        $this->delete(route('danh-muc.lop.xoa-phan-cong', $pc), ['ly_do' => 'Nhập nhầm'])->assertSessionHas('success');
        $this->assertNull($pc->fresh());
        $this->get(route('danh-muc.lop.show', 'TE624411'))->assertOk()->assertSee('Gỡ lớp khỏi đơn vị: Nhập nhầm');

        $this->put(route('danh-muc.don-vi.update', $te), ['con_quyet_toan' => '1', 'ty_le_thi' => '6'])->assertSessionHasErrors('ly_do_ty_le');
        $this->put(route('danh-muc.don-vi.update', $te), ['con_quyet_toan' => '0', 'ty_le_thi' => '6', 'ly_do_ty_le' => 'HĐ 2027', 'ngan_hang' => 'VCB'])->assertSessionHas('success');
        $te->refresh();
        $this->assertSame(600, $te->ty_le_thi);
        $this->assertFalse($te->con_quyet_toan);

        $this->post(route('danh-muc.don-vi.store'), ['ma' => 'zz1', 'ten' => 'Đơn vị thử'])->assertRedirect();
        $this->assertSame('admin_them', DonVi::where('ma', 'ZZ1')->value('nguon'));
        $this->post(route('danh-muc.don-vi.dong-bo'))->assertSessionHas('success');
        $this->post(route('danh-muc.lop.dong-bo'))->assertSessionHas('success');
    }

    public function test_de_nghi_duyet_va_tu_choi(): void
    {
        $keToan = $this->u('ketoan@ou.edu.vn');
        $te = DonVi::where('ma', 'TE')->first();
        $this->actingAs($keToan)->post(route('yeu-cau.store'), ['loai' => 'sua_ty_le_lop', 'don_vi_id' => $te->id, 'ma_lop' => 'TE123812', 'ty_le_de_nghi' => '17', 'ly_do' => 'Lớp 0% nhập ban đầu'])->assertSessionHas('success');
        $this->post(route('yeu-cau.store'), ['loai' => 'sua_ty_le_lop', 'don_vi_id' => $te->id, 'ma_lop' => 'TE123812', 'ty_le_de_nghi' => '17', 'ly_do' => 'lần 2'])->assertSessionHas('error');
        $this->post(route('yeu-cau.store'), ['loai' => 'them_lop', 'don_vi_id' => $te->id, 'ma_lop' => 'te624411', 'ty_le_de_nghi' => '17', 'ly_do' => 'Lớp mới'])->assertSessionHas('success');
        $this->post(route('yeu-cau.store'), ['loai' => 'sua_ty_le_thi', 'don_vi_id' => $te->id, 'ty_le_de_nghi' => '7', 'ly_do' => 'thử'])->assertSessionHas('success');
        [$y1, $y2, $y3] = YeuCauDanhMuc::orderBy('id')->get()->all();
        $this->assertSame(0, $y1->ty_le_hien_tai);

        $this->post(route('yeu-cau.duyet', $y1))->assertForbidden();
        $this->get(route('yeu-cau.index'))->assertOk()->assertSee('TE123812');

        $admin = $this->u('admin@ou.edu.vn');
        $this->actingAs($admin)->get(route('yeu-cau.index'))->assertOk()->assertSee('Duyệt');
        $this->post(route('yeu-cau.duyet', $y1))->assertSessionHas('success');
        $this->post(route('yeu-cau.duyet', $y1))->assertSessionHas('error');
        $this->assertSame(1700, DonViLop::where('don_vi_id', $te->id)->where('ma_lop', 'TE123812')->value('ty_le'));
        $this->post(route('yeu-cau.duyet', $y2))->assertSessionHas('success');
        $this->assertSame(1700, DonViLop::where('don_vi_id', $te->id)->where('ma_lop', 'TE624411')->value('ty_le'));
        $this->assertSame('yeu_cau', DonViLop::where('don_vi_id', $te->id)->where('ma_lop', 'TE624411')->first()->nguon->value);
        $this->post(route('yeu-cau.tu-choi', $y3), ['ly_do' => ''])->assertSessionHasErrors('ly_do');
        $this->post(route('yeu-cau.tu-choi', $y3), ['ly_do' => 'Chưa có hợp đồng'])->assertSessionHas('success');
        $this->assertSame('tu_choi', $y3->fresh()->trang_thai->value);
        foreach (['pdf', 'excel'] as $x) {
            $this->get(route('yeu-cau.index', ['trang_thai' => '', 'xuat' => $x]))->assertOk();
        }
    }
}
