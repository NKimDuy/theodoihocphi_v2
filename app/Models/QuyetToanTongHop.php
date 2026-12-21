<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuyetToanTongHop extends Model
{
    protected $table = 'quyet_toan_tong_hop';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['so_sv' => 'integer', 'tong_tien' => 'integer', 'ty_le' => 'integer', 'tien_chi' => 'integer'];
    }

    public function quyetToan(): BelongsTo
    {
        return $this->belongsTo(QuyetToan::class);
    }
}
