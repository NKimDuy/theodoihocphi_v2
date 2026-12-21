<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Khoản chi thêm. Lưu là khóa; chỉ admin sửa/xóa (xóa mềm). */
class QuyetToanChiBoSung extends Model
{
    use SoftDeletes;

    protected $table = 'quyet_toan_chi_bo_sung';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['so_tien' => 'integer'];
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_tao_id');
    }
}
