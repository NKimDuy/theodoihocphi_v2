<?php

namespace App\Models;

use App\Enums\ChucDanh;
use App\Enums\QuyenThem;
use App\Enums\VaiTro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

/**
 * Tài khoản đăng nhập.
 *
 * @property VaiTro $vai_tro
 * @property ChucDanh|null $chuc_danh
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['email', 'ho_ten', 'dien_thoai', 'password', 'vai_tro', 'chuc_danh', 'hoat_dong'];

    protected $hidden = ['password', 'mat_khau_cu', 'mat_khau_cu_2', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'vai_tro' => VaiTro::class,
            'chuc_danh' => ChucDanh::class,
            'hoat_dong' => 'boolean',
            'dang_nhap_luc' => 'datetime',
        ];
    }

    public function donVi(): BelongsToMany
    {
        return $this->belongsToMany(DonVi::class, 'user_don_vi');
    }

    public function quyenThem(): HasMany
    {
        return $this->hasMany(UserQuyenThem::class);
    }

    public function laAdmin(): bool
    {
        return $this->vai_tro === VaiTro::Admin;
    }

    public function laKeToan(): bool
    {
        return $this->vai_tro === VaiTro::KeToan;
    }

    public function laDvlk(): bool
    {
        return $this->vai_tro === VaiTro::Dvlk;
    }

    /** Kế toán hoặc admin. */
    public function laNoiBo(): bool
    {
        return $this->vai_tro->xemTatCaDonVi();
    }

    public function coQuyen(QuyenThem $quyen): bool
    {
        if ($this->laAdmin()) {
            return true;
        }

        return $this->quyenThem->contains('quyen', $quyen->value);
    }

    /** Có được xem dữ liệu của đơn vị này không. */
    public function xemDuocDonVi(int $donViId): bool
    {
        if ($this->laNoiBo()) {
            return true;
        }

        return $this->donVi->contains('id', $donViId);
    }

    /**
     * Các đơn vị người này được chọn (ĐVLK: đơn vị được gán; nội bộ: tất cả).
     *
     * @return Builder<DonVi>
     */
    public function donViDuocXem(): Builder
    {
        $query = DonVi::query()->orderBy('ma');

        if (! $this->laNoiBo()) {
            $query->whereIn('id', DB::table('user_don_vi')->where('user_id', $this->id)->select('don_vi_id'));
        }

        return $query;
    }
}
