<?php

namespace App\Models;

use App\Enums\LyDoBiLoai;
use Illuminate\Database\Eloquent\Model;

class QuyetToanBiLoai extends Model
{
    protected $table = 'quyet_toan_bi_loai';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ly_do' => LyDoBiLoai::class, 'ngay_dong' => 'datetime', 'phai_thu' => 'integer'];
    }
}
