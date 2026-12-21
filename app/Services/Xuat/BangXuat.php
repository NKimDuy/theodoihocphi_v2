<?php

namespace App\Services\Xuat;

/**
 * Mô tả một bảng để xuất ra PDF / Excel (dùng cho mọi màn hình danh sách).
 *
 * @phpstan-type Cot array{nhan: string, kieu?: 'chu'|'tien'|'so'|'ty_le'|'ngay', rong?: int}
 */
class BangXuat
{
    /**
     * @param  array<string, array{nhan: string, kieu?: string, rong?: int}>  $cot  khóa => mô tả cột
     * @param  list<array<string, mixed>>  $dong
     * @param  list<string>  $dieuKien  các dòng mô tả điều kiện đang chọn (đơn vị, học kỳ, khoảng ngày)
     */
    public function __construct(
        public string $tieuDe,
        public array $cot,
        public array $dong,
        public array $dieuKien = [],
        public string $tenSheet = 'Danh sách',
        public bool $tongCong = true,
    ) {
    }
}
