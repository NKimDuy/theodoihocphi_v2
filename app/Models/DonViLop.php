<?php

namespace App\Models;

use App\Enums\NguonDonViLop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tiền của lớp trả cho đơn vị nào, bao nhiêu % (chỉ do người quyết định). */
class DonViLop extends Model
{
    protected $table = 'don_vi_lop';

    protected $fillable = ['don_vi_id', 'ma_lop', 'ty_le', 'so_hop_dong', 'nam_hop_dong', 'nguon', 'sao_chep_tu_don_vi_id'];

    protected function casts(): array
    {
        return [
            'ty_le' => 'integer',
            'nguon' => NguonDonViLop::class,
        ];
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class);
    }

    public function lop(): BelongsTo
    {
        return $this->belongsTo(Lop::class, 'ma_lop', 'ma_lop');
    }

    public function saoChepTu(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'sao_chep_tu_don_vi_id');
    }
}
