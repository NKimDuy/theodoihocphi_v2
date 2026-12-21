<?php

namespace Tests\Feature;

use App\Enums\TrangThaiQuyetToan;
use App\Models\QuyetToan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LuongQuyetToanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function tinhVaLuu(User $u, string $url, array $duLieu): QuyetToan
    {
        $r = $this->actingAs($u)->post($url, $duLieu);
        $r->assertRedirect();
        $tai = $r->headers->get('Location');
        $ma = basename(parse_url($tai, PHP_URL_PATH));
        $this->get($tai)->assertOk()->assertSee('Đang lấy dữ liệu', false);
        $i = 0;
        while (true) {
            $j = $this->postJson(route('tinh.tai-phan', $ma), ['phan' => $i]);
            if ($j->status() === 404) {
                break;
            }
            $j->assertOk();
            $i++;
        }
        $this->post(route('tinh.tinh', $ma))->assertRedirect(route('tinh.xem-truoc', $ma));
        $this->get(route('tinh.xem-truoc', $ma))->assertOk()->assertSee('Tổng hợp theo');
        $this->get(route('tinh.xuat', [$ma, 'excel']))->assertOk();
        $luu = $this->post(route('tinh.luu', $ma));
        $luu->assertRedirect();

        return QuyetToan::query()->latest('id')->firstOrFail();
    }

    public function test_luong_day_du_hoc_phi(): void
    {
        $keToan = User::where('email', 'ketoan@ou.edu.vn')->first();
        $dvlk = User::where('email', 'te@dvlk.vn')->first();
        $admin = User::where('email', 'admin@ou.edu.vn')->first();

        $this->actingAs($keToan)->get('/')->assertOk();
        $this->get(route('quyet-toan.create', 'hoc-phi'))->assertOk();

        $teId = \App\Models\DonVi::where('ma', 'TE')->value('id');
        $phieu = $this->tinhVaLuu($keToan, route('quyet-toan.chuan-bi', 'hoc-phi'), ['don_vi_id' => $teId, 'he' => 'TX', 'nam_hoc' => '2025-2026', 'dot' => 3]);
        $this->assertSame('QTHP-TE-TX-2526-D3', $phieu->so_phieu);
        $this->assertGreaterThan(0, $phieu->tien_quyet_toan);
        $this->assertTrue($phieu->biLoai()->where('ly_do', 'lop_chua_co')->exists());
        $this->get(route('quyet-toan.show', $phieu))->assertOk()->assertSee($phieu->so_phieu);
        $this->get(route('quyet-toan.index', 'hoc-phi'))->assertOk();

        // ĐVLK chưa thấy phiếu nháp.
        $this->actingAs($dvlk)->get(route('quyet-toan.show', $phieu))->assertForbidden();

        $this->actingAs($keToan)->post(route('quyet-toan.hanh-dong', $phieu), ['hanh_dong' => 'gui'])->assertSessionHas('success');
        $this->actingAs($dvlk)->get(route('quyet-toan.show', $phieu))->assertOk();
        $this->post(route('quyet-toan.hanh-dong', $phieu), ['hanh_dong' => 'dong_y'])->assertSessionHas('success');
        $this->actingAs($keToan)->post(route('quyet-toan.hanh-dong', $phieu), ['hanh_dong' => 'xac_nhan_chi', 'ngay_chi' => now()->toDateString()])->assertSessionHas('success');
        $this->assertSame(TrangThaiQuyetToan::HoanTat, $phieu->refresh()->trang_thai);

        foreach (['quyet-toan', 'danh-sach', 'khong-tinh'] as $mau) {
            foreach (['pdf', 'excel'] as $dd) {
                $this->get(route('quyet-toan.xuat', [$phieu, $mau, $dd]))->assertOk();
            }
        }

        // Khoản chi bổ sung: kế toán thêm, chỉ admin sửa.
        $this->post(route('quyet-toan.khoan.them', $phieu), ['so_tien' => '1.000.000', 'ly_do_khoan' => 'Chi thêm hỗ trợ'])->assertSessionHas('success');
        $this->assertSame(1000000, $phieu->refresh()->tien_bo_sung);
        $khoan = $phieu->chiBoSung()->first();
        $this->put(route('quyet-toan.khoan.sua', [$phieu, $khoan]), ['so_tien' => '500.000', 'ly_do_khoan' => 'x', 'ly_do_sua' => 'y'])->assertForbidden();
        $this->actingAs($admin)->put(route('quyet-toan.khoan.sua', [$phieu, $khoan]), ['so_tien' => '500.000', 'ly_do_khoan' => 'x', 'ly_do_sua' => 'y'])->assertSessionHas('success');
        $this->assertSame(500000, $phieu->refresh()->tien_bo_sung);

        // Phiếu thường lần 2 cho cùng kỳ bị chặn.
        $this->actingAs($keToan)->post(route('quyet-toan.chuan-bi', 'hoc-phi'), ['don_vi_id' => $teId, 'he' => 'TX', 'nam_hoc' => '2025-2026', 'dot' => 3])->assertSessionHas('error');

        // Phiếu bổ sung: không có dòng mới → không lưu được (tính ra 0 dòng).
        $r = $this->post(route('quyet-toan.bo-sung', $phieu));
        $r->assertRedirect();

        // Admin mở lại.
        $this->actingAs($admin)->post(route('quyet-toan.hanh-dong', $phieu), ['hanh_dong' => 'mo_lai', 'ly_do' => 'Sai số'])->assertSessionHas('success');
        $this->assertSame(TrangThaiQuyetToan::Nhap, $phieu->refresh()->trang_thai);
    }

    public function test_thi_va_doi_chieu(): void
    {
        $keToan = User::where('email', 'ketoan@ou.edu.vn')->first();
        $tnId = \App\Models\DonVi::where('ma', 'TN')->value('id');
        $phieu = $this->tinhVaLuu($keToan, route('quyet-toan.chuan-bi', 'thi'), ['don_vi_id' => $tnId, 'nhhk' => '20252']);
        $this->assertSame('QTTHI-TN-TT-20252', $phieu->so_phieu);
        $this->assertTrue($phieu->biLoai()->where('ly_do', 'don_vi_khac')->exists());

        $dvlk = User::where('email', 'te@dvlk.vn')->first();
        $teId = \App\Models\DonVi::where('ma', 'TE')->value('id');
        $this->actingAs($dvlk)->get(route('doi-chieu.index'))->assertOk();
        $r = $this->post(route('doi-chieu.chuan-bi'), ['don_vi_id' => $teId, 'he' => 'TX', 'tu' => '2025-12-01', 'den' => '2026-03-31']);
        $r->assertRedirect();
        $ma = basename(parse_url($r->headers->get('Location'), PHP_URL_PATH));
        for ($i = 0; $i < 4; $i++) {
            $this->postJson(route('tinh.tai-phan', $ma), ['phan' => $i])->assertOk();
        }
        $this->post(route('tinh.tinh', $ma))->assertRedirect();
        $this->get(route('tinh.xem-truoc', $ma))->assertOk()->assertSee('Đã quyết toán ở hệ thống cũ');
        $this->post(route('tinh.luu', $ma))->assertNotFound();
    }
}
