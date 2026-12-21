<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Mở mọi trang GET (không cần tham số) bằng cả 3 vai trò: không trang nào được lỗi 500. */
class KhoiDongTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_moi_trang_khong_loi_500(): void
    {
        $uri = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && ! str_contains($r->uri(), '{') && ! str_starts_with($r->uri(), '_') && $r->uri() !== 'up')
            ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))->unique()->values();
        $this->assertGreaterThan(15, $uri->count());

        foreach (['admin@ou.edu.vn', 'ketoan@ou.edu.vn', 'te@dvlk.vn'] as $email) {
            $this->actingAs(User::where('email', $email)->first());
            foreach ($uri as $u) {
                $r = $this->get($u);
                $this->assertLessThan(500, $r->getStatusCode(), "{$email} mở {$u} bị lỗi {$r->getStatusCode()}");
            }
            // Thêm vài trang có tham số
            foreach (['/danh-muc/lop/TE124411', '/tra-cuu/lop/TE124411', '/sinh-vien/36211001TE1', '/huong-dan/dvlk/01-bat-dau'] as $u) {
                $this->assertLessThan(500, $this->get($u)->getStatusCode(), "{$email} mở {$u}");
            }
        }
    }
}
