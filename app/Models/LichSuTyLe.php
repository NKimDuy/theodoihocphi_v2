<?php

namespace App\Models;

use App\Enums\NguonTyLe;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichSuTyLe extends Model
{
    protected $table = 'lich_su_ty_le';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nguon' => NguonTyLe::class, 'ty_le_cu' => 'integer', 'ty_le_moi' => 'integer'];
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class);
    }

    public function nguoi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_id');
    }
}
