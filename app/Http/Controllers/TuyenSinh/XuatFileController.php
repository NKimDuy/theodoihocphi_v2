<?php

namespace App\Http\Controllers\TuyenSinh;

use App\Enums\LoaiNguoiNhan;
use App\Http\Controllers\Controller;
use App\Models\ThanhToanTuyenSinh;
use App\Services\TuyenSinh\XuatExcelThanhToan;
use App\Support\DinhDang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tải file mẫu import và xuất bộ bảng thanh toán ra PDF (A4 ngang) / Excel.
 * Luôn xuất theo dữ liệu ĐÃ LƯU trong database.
 */
class XuatFileController extends Controller
{
    public function fileMau(): StreamedResponse
    {
        return Storage::disk('local')->download('mau/Mau_DS_SV_tuyen_sinh.xlsx', 'Mau_DS_SV_tuyen_sinh.xlsx');
    }

    /** $bang: "1", "2", "3" hoặc "tat-ca" (cả 3 bảng, mỗi bảng một trang). */
    public function pdf(ThanhToanTuyenSinh $thanhToan, string $bang): Response
    {
        $thanhToan->load(['nguoiNhan']);

        $dsBang = match ($bang) {
            '1' => [1],
            '2' => [2],
            '3' => [3],
            'tat-ca' => $thanhToan->co_bang_bo_sung ? [1, 2, 3] : [1, 2],
            default => abort(404),
        };
        abort_if(in_array(3, $dsBang, true) && ! $thanhToan->co_bang_bo_sung, 404, 'Chưa có bảng bổ sung.');

        $pdf = Pdf::loadView('tuyen-sinh.pdf.bo-bang', [
            'tt' => $thanhToan,
            'kq' => $thanhToan->ketQuaTinhToan(),
            'dsBang' => $dsBang,
            'quanLy' => $thanhToan->dongTheoLoai(LoaiNguoiNhan::QuanLy),
            'tuVan' => $thanhToan->dongTheoLoai(LoaiNguoiNhan::TuVan),
            'boSung' => $thanhToan->dongTheoLoai(LoaiNguoiNhan::BoSung),
            'dongNgay' => DinhDang::dongNgayThang($thanhToan->ngay_lap),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->tenFile($thanhToan, $bang === 'tat-ca' ? 'Bang_thanh_toan' : 'Bang_'.$bang, 'pdf'));
    }

    public function excel(ThanhToanTuyenSinh $thanhToan, XuatExcelThanhToan $xuat): BinaryFileResponse
    {
        $tam = tempnam(sys_get_temp_dir(), 'ttts'); // file tạm, tự xóa sau khi gửi
        $xuat->ghi($thanhToan, $tam);

        return response()->download($tam, $this->tenFile($thanhToan, 'Bang_thanh_toan', 'xlsx'))->deleteFileAfterSend();
    }

    /** Tên file không dấu, ví dụ: Bang_thanh_toan_GL01_so12.pdf */
    private function tenFile(ThanhToanTuyenSinh $tt, string $tien, string $duoi): string
    {
        return sprintf('%s_%s_so%d.%s', $tien, Str::slug($tt->ma_dvlk, '_'), $tt->id, $duoi);
    }
}
