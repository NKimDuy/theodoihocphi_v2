<?php

namespace App\Models;

use App\Enums\LoaiYeuCau;
use App\Enums\TrangThaiYeuCau;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YeuCauDanhMuc extends Model
{
    protected $table = 'yeu_cau_danh_muc';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'loai' => LoaiYeuCau::class,
            'trang_thai' => TrangThaiYeuCau::class,
            'xu_ly_luc' => 'datetime',
            'ty_le_hien_tai' => 'integer',
            'ty_le_de_nghi' => 'integer',
        ];
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class);
    }

    public function nguoiGui(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_gui_id');
    }

    public function nguoiXuLy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_xu_ly_id');
    }

    public function quyetToan(): BelongsTo
    {
        return $this->belongsTo(QuyetToan::class);
    }
}
