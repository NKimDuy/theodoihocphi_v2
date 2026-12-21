<?php

namespace App\Models;

use App\Enums\HanhDongQuyetToan;
use App\Enums\TrangThaiQuyetToan;
use App\Enums\VaiTro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuyetToanLichSu extends Model
{
    protected $table = 'quyet_toan_lich_su';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'hanh_dong' => HanhDongQuyetToan::class,
            'tu_trang_thai' => TrangThaiQuyetToan::class,
            'den_trang_thai' => TrangThaiQuyetToan::class,
            'vai_tro' => VaiTro::class,
            'du_lieu' => 'array',
        ];
    }

    public function nguoiThucHien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_thuc_hien_id');
    }

    public function quyetToan(): BelongsTo
    {
        return $this->belongsTo(QuyetToan::class);
    }
}
