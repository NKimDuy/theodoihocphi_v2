<?php

namespace Tests\Unit;

use App\Support\DinhDang;
use DateTime;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DinhDangTest extends TestCase
{
    public function test_tien_va_ty_le(): void
    {
        $this->assertSame('23.604.000', DinhDang::tien(23604000));
        $this->assertSame('20%', DinhDang::tyLe(2000));
        $this->assertSame('2,5%', DinhDang::tyLe(250));
        $this->assertSame(2000, DinhDang::docTyLe('20'));
        $this->assertSame(250, DinhDang::docTyLe('2,5'));
        $this->assertSame(6600000, DinhDang::docTien('6.600.000'));
    }

    public function test_tu_choi_so_tien_sai(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DinhDang::docTien('6.60.000');
    }

    public function test_dong_ngay_theo_nghi_dinh_30(): void
    {
        $this->assertSame('Thành phố Hồ Chí Minh, ngày 07 tháng 9 năm 2026', DinhDang::dongNgayThang(new DateTime('2026-09-07')));
        $this->assertSame('Thành phố Hồ Chí Minh, ngày 05 tháng 02 năm 2026', DinhDang::dongNgayThang(new DateTime('2026-02-05')));
    }
}
