<?php

namespace Tests\Unit;

use App\Services\TuyenSinh\SoThanhChu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SoThanhChuTest extends TestCase
{
    public static function bangSo(): array
    {
        return [
            'bảng 1 mẫu' => [17904000, 'Mười bảy triệu chín trăm lẻ bốn nghìn'],
            'bảng 2 mẫu' => [8001000, 'Tám triệu không trăm lẻ một nghìn'],
            'bảng 3 mẫu' => [1800000, 'Một triệu tám trăm nghìn'],
            'danh sách SV mẫu' => [118020000, 'Một trăm mười tám triệu không trăm hai mươi nghìn'],
            'không' => [0, 'Không'],
            'mười một' => [11, 'Mười một'],
            'mười lăm' => [15, 'Mười lăm'],
            'hai mươi mốt' => [21, 'Hai mươi mốt'],
            'hai mươi tư' => [24, 'Hai mươi tư'],
            'một trăm lẻ năm' => [105, 'Một trăm lẻ năm'],
            'nhóm giữa có không trăm' => [1005, 'Một nghìn không trăm lẻ năm'],
            'bỏ nhóm triệu bằng 0' => [1000005000, 'Một tỷ không trăm lẻ năm nghìn'],
            'nghìn tỷ' => [1000000000000, 'Một nghìn tỷ'],
        ];
    }

    #[DataProvider('bangSo')]
    public function test_doc_so(int $so, string $chu): void
    {
        $this->assertSame($chu, SoThanhChu::doc($so));
    }

    public function test_hau_to_dong_chan(): void
    {
        $this->assertSame('Tám triệu không trăm lẻ một nghìn đồng chẵn./.', SoThanhChu::tienDongChan(8001000));
    }
}
