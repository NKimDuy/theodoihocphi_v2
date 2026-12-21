<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Địa phương / đơn vị liên kết. */
class DonVi extends Model
{
    protected $table = 'don_vi';

    protected $fillable = [
        'ma', 'ten', 'nguon', 'con_quyet_toan', 'ty_le_thi', 'so_hop_dong_thi', 'nam_hop_dong_thi',
        'ma_so_thue', 'ngan_hang', 'so_tai_khoan', 'chu_tai_khoan', 'dong_bo_luc',
    ];

    protected function casts(): array
    {
        return [
            'con_quyet_toan' => 'boolean',
            'ty_le_thi' => 'integer',
            'dong_bo_luc' => 'datetime',
        ];
    }

    public function danhSachLop(): HasMany
    {
        return $this->hasMany(DonViLop::class);
    }

    public function nguoiDung(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_don_vi');
    }

    public function quyetToan(): HasMany
    {
        return $this->hasMany(QuyetToan::class);
    }

    /** "TE – Trường Cao Đẳng Buôn Ma Thuột" */
    public function getNhanAttribute(): string
    {
        return $this->ma.' – '.$this->ten;
    }
}
