<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Hướng dẫn sử dụng theo vai trò, viết bằng Markdown trong docs/huong-dan/<vai-tro>/NN-ten-bai.md.
 * Mỗi người chỉ thấy hướng dẫn của vai trò mình (ĐVLK chỉ thấy các bước liên quan tới ĐVLK); admin thấy tất cả.
 */
class HuongDanController extends Controller
{
    private const THU_MUC = ['dvlk' => 'Đơn vị liên kết', 'ke-toan' => 'Kế toán Trường', 'admin' => 'Quản trị'];

    public function index(Request $request)
    {
        $vaiTro = $this->duocXem($request);
        $dau = $this->danhSach($vaiTro[0])[0] ?? null;

        return $dau ? redirect()->route('huong-dan.show', [$vaiTro[0], $dau['bai']]) : abort(404);
    }

    public function show(Request $request, string $vaiTro, string $bai)
    {
        $duoc = $this->duocXem($request);
        abort_unless(in_array($vaiTro, $duoc, true), 403);
        $tep = base_path("docs/huong-dan/{$vaiTro}/{$bai}.md");
        abort_unless(File::exists($tep), 404);

        $md = File::get($tep);
        // Bảng Markdown cần extension; Str::markdown của Laravel đã bật GFM (bảng, gạch đầu dòng…).
        $html = Str::markdown($md, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return view('huong-dan.show', [
            'html' => $html, 'vaiTro' => $vaiTro, 'bai' => $bai,
            'muc' => collect($duoc)->mapWithKeys(fn ($v) => [$v => ['ten' => self::THU_MUC[$v], 'bai' => $this->danhSach($v)]]),
        ]);
    }

    /** @return list<string> các thư mục hướng dẫn người dùng được xem, thư mục của chính họ đứng đầu */
    private function duocXem(Request $request): array
    {
        $u = $request->user();

        return match (true) {
            $u->laAdmin() => ['admin', 'ke-toan', 'dvlk'],
            $u->laKeToan() => ['ke-toan', 'dvlk'],
            default => ['dvlk'],
        };
    }

    /** @return list<array{bai: string, tieu_de: string}> */
    private function danhSach(string $vaiTro): array
    {
        return collect(File::glob(base_path("docs/huong-dan/{$vaiTro}/*.md")))->sort()->map(function ($tep) {
            preg_match('/^#\s+(.+)$/m', File::get($tep), $m);

            return ['bai' => basename($tep, '.md'), 'tieu_de' => trim($m[1] ?? basename($tep, '.md'))];
        })->values()->all();
    }
}
