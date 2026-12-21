<?php

namespace App\Mail;

use App\Models\QuyetToan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email báo về phiếu quyết toán (gửi ĐVLK, yêu cầu điều chỉnh, thu hồi, mở lại). */
class ThongBaoQuyetToan extends Mailable
{
    use Queueable;

    public function __construct(public QuyetToan $phieu, public string $tieuDe, public string $noiDung, public ?string $lyDo = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Theo dõi học phí] '.$this->tieuDe.' – '.$this->phieu->so_phieu);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.thong-bao-quyet-toan');
    }
}
