<?php

namespace App\Http\Controllers\Concerns;

use App\Services\Xuat\BangXuat;
use App\Services\Xuat\XuatExcel;
use App\Services\Xuat\XuatPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mọi màn hình danh sách đều xuất được PDF/Excel: thêm ?xuat=pdf hoặc ?xuat=excel vào đường dẫn đang xem
 * (giữ nguyên bộ lọc). Controller chỉ cần dựng BangXuat từ đúng truy vấn đang hiển thị.
 */
trait XuatDanhSach
{
    /** @param  callable(): BangXuat  $dungBang */
    protected function xuatNeuCan(Request $request, string $tenFile, callable $dungBang): ?Response
    {
        $dinhDang = $request->query('xuat');
        if (! in_array($dinhDang, ['pdf', 'excel'], true)) {
            return null;
        }
        $ten = $tenFile.'-'.now()->format('Ymd-His');
        $bang = $dungBang();

        return $dinhDang === 'pdf' ? app(XuatPdf::class)->danhSach($bang, $ten) : app(XuatExcel::class)->taiVe($ten, [$bang]);
    }
}
