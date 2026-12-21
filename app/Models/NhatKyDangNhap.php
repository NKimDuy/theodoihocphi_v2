<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyDangNhap extends Model
{
    protected $table = 'nhat_ky_dang_nhap';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['thanh_cong' => 'boolean'];
    }
}
