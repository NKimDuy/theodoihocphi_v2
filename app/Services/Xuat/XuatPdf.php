<?php

namespace App\Services\Xuat;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class XuatPdf
{
    public function moView(string $view, array $duLieu, string $tenFile): Response
    {
        return Pdf::loadView($view, $duLieu)
            ->setOption(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Serif', 'chroot' => public_path()])
            ->stream($tenFile.'.pdf');
    }

    public function danhSach(BangXuat $bang, string $tenFile): Response
    {
        return $this->moView('pdf.danh-sach', ['bang' => $bang], $tenFile);
    }
}
