<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Danh bạ người nhận tiền của đơn vị (không nhất thiết có tài khoản). */
class NguoiNhan extends Model
{
    protected $table = 'nguoi_nhan';

    protected $guarded = ['id'];

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class);
    }
}
