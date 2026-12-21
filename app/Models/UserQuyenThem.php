<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQuyenThem extends Model
{
    protected $table = 'user_quyen_them';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['user_id', 'quyen'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
