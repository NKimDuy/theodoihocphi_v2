<?php

namespace App\Models;

use App\Enums\He;
use App\Enums\LoaiQuyetToan;
use App\Enums\TrangThaiQuyetToan;
use App\Support\KyHoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Phiếu quyết toán (học phí hoặc thi; cả phiếu bổ sung).
 *
 * @property LoaiQuyetToan $loai
 * @property TrangThaiQuyetToan $trang_thai
 * @property He $he
 */
class QuyetToan extends Model
{
    protected $table = 'quyet_toan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'loai' => LoaiQuyetToan::class,
            'trang_thai' => TrangThaiQuyetToan::class,
            'he' => He::class,
            'tu_ngay' => 'date',
            'den_ngay' => 'date',
            'ngay_chi' => 'date',
            'gui_luc' => 'datetime',
            'dvlk_xac_nhan_luc' => 'datetime',
            'hoan_tat_luc' => 'datetime',
            'nguoi_ky' => 'array',
            'tong_tien_sv' => 'integer',
            'tien_quyet_toan' => 'integer',
            'tien_bo_sung' => 'integer',
        ];
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class);
    }

    public function phieuGoc(): BelongsTo
    {
        return $this->belongsTo(self::class, 'phieu_goc_id');
    }

    public function phieuBoSung(): HasMany
    {
        return $this->hasMany(self::class, 'phieu_goc_id');
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_tao_id');
    }

    public function tongHop(): HasMany
    {
        return $this->hasMany(QuyetToanTongHop::class);
    }

    public function chiTiet(): HasMany
    {
        return $this->hasMany(QuyetToanChiTiet::class);
    }

    public function biLoai(): HasMany
    {
        return $this->hasMany(QuyetToanBiLoai::class);
    }

    public function chiBoSung(): HasMany
    {
        return $this->hasMany(QuyetToanChiBoSung::class);
    }

    public function lichSu(): HasMany
    {
        return $this->hasMany(QuyetToanLichSu::class)->latest('id');
    }

    public function getThucChiAttribute(): int
    {
        return $this->tien_quyet_toan + $this->tien_bo_sung;
    }

    public function laPhieuBoSung(): bool
    {
        return $this->phieu_goc_id !== null;
    }

    /** "Năm học 2025-2026 · Đợt 1 (01/12/2025 – 31/03/2026)" hoặc "Học kỳ 2 năm học 2025-2026". */
    public function getNhanKyAttribute(): string
    {
        if ($this->loai === LoaiQuyetToan::Thi) {
            return KyHoc::nhanNhhk($this->nhhk);
        }

        return 'Năm học '.$this->nam_hoc.' · '.KyHoc::nhanDot($this->nam_hoc, $this->dot);
    }

    /** Phiếu mà người dùng được xem. */
    public function scopeDuocXemBoi(Builder $query, User $user): Builder
    {
        if ($user->laNoiBo()) {
            return $query;
        }

        return $query
            ->whereIn('don_vi_id', $user->donVi()->pluck('don_vi.id'))
            ->whereIn('trang_thai', array_map(fn ($t) => $t->value, TrangThaiQuyetToan::trangThaiDvlkThay()));
    }
}
