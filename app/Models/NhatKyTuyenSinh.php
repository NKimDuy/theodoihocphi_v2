<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nhật ký thao tác trên một bộ bảng thanh toán. */
class NhatKyTuyenSinh extends Model
{
    public const UPDATED_AT = null; // bảng chỉ có cột created_at

    protected $table = 'tuyen_sinh_nhat_ky';

    protected $fillable = ['thanh_toan_id', 'user_id', 'hanh_dong', 'ghi_chu'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
