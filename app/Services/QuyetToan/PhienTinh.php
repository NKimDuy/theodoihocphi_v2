<?php

namespace App\Services\QuyetToan;

use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Models\DonVi;
use App\Models\QuyetToan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Một lần tính (tạo phiếu, phiếu bổ sung, tính lại, đối chiếu), cất trong Cache theo mã ngẫu nhiên.
 * Trình duyệt chỉ giữ mã, không gửi lại các thông số (tránh bị sửa giữa chừng).
 */
class PhienTinh
{
    public const TAO = 'tao';
    public const BO_SUNG = 'bo_sung';
    public const TINH_LAI = 'tinh_lai';
    public const DOI_CHIEU = 'doi_chieu';

    private const PHUT = 60;

    public function __construct(
        public string $ma,
        public string $mucDich,
        public LoaiQuyetToan $loai,
        public int $donViId,
        public He $he,
        public ?string $namHoc,
        public ?int $dot,
        public ?string $tuNgay,
        public ?string $denNgay,
        public ?string $nhhk,
        public ?int $phieuId,
        public int $userId,
        public ?KetQuaTinh $ketQua = null,
    ) {
    }

    public static function tao(string $mucDich, LoaiQuyetToan $loai, DonVi $donVi, He $he, ?string $namHoc, ?int $dot, ?CarbonImmutable $tu, ?CarbonImmutable $den, ?string $nhhk, ?QuyetToan $phieu, User $user): self
    {
        $p = new self((string) Str::uuid(), $mucDich, $loai, $donVi->id, $he, $namHoc, $dot, $tu?->toDateString(), $den?->toDateString(), $nhhk, $phieu?->id, $user->id);
        $p->luu();

        return $p;
    }

    public static function lay(string $ma, User $user): self
    {
        $p = Cache::get('phien_tinh:'.$ma);
        abort_if(! $p instanceof self, 410, 'Phiên tính đã hết hạn (quá 60 phút). Vui lòng làm lại.');
        abort_if($p->userId !== $user->id, 403);

        return $p;
    }

    public function luu(): void
    {
        Cache::put('phien_tinh:'.$this->ma, $this, now()->addMinutes(self::PHUT));
    }

    public function xoa(): void
    {
        Cache::forget('phien_tinh:'.$this->ma);
    }

    public function donVi(): DonVi
    {
        return DonVi::findOrFail($this->donViId);
    }

    public function phieu(): ?QuyetToan
    {
        return $this->phieuId ? QuyetToan::findOrFail($this->phieuId) : null;
    }

    public function tu(): ?CarbonImmutable
    {
        return $this->tuNgay ? CarbonImmutable::parse($this->tuNgay) : null;
    }

    public function den(): ?CarbonImmutable
    {
        return $this->denNgay ? CarbonImmutable::parse($this->denNgay) : null;
    }

    public function nhanMucDich(): string
    {
        return match ($this->mucDich) {
            self::TAO => 'Tạo phiếu '.mb_strtolower($this->loai->nhan()),
            self::BO_SUNG => 'Tạo phiếu bổ sung',
            self::TINH_LAI => 'Tính lại phiếu',
            self::DOI_CHIEU => 'Đối chiếu tiền đã đóng',
        };
    }
}
