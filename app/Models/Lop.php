<?php

namespace App\Models;

use App\Enums\He;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Thông tin lớp như API trả về (không có %). */
class Lop extends Model
{
    protected $table = 'lop';

    protected $fillable = ['ma_lop', 'ten_lop', 'nien_khoa', 'ten_nganh', 'ma_he', 'ten_he', 'ma_dp', 'nguon', 'dong_bo_luc'];

    protected function casts(): array
    {
        return [
            'ma_he' => He::class,
            'dong_bo_luc' => 'datetime',
        ];
    }

    public function phanCong(): HasMany
    {
        return $this->hasMany(DonViLop::class, 'ma_lop', 'ma_lop');
    }
}
