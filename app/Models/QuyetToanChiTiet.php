<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuyetToanChiTiet extends Model
{
    protected $table = 'quyet_toan_chi_tiet';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ngay_dong' => 'datetime', 'phai_thu' => 'integer'];
    }

    public function quyetToan(): BelongsTo
    {
        return $this->belongsTo(QuyetToan::class);
    }
}
