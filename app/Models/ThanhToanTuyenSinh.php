<?php

namespace App\Models;

use App\Enums\LoaiNguoiNhan;
use App\Enums\TrangThaiThanhToan;
use App\Services\TuyenSinh\TinhToanThanhToan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Một bộ bảng thanh toán tiền tuyển sinh của một đơn vị liên kết.
 *
 * @property int $id
 * @property string $ma_dvlk
 * @property string $ten_dvlk
 * @property TrangThaiThanhToan $trang_thai
 * @property \Illuminate\Support\Carbon $ngay_lap
 * @property \Illuminate\Support\Carbon|null $ngay_hop_dong
 */
class ThanhToanTuyenSinh extends Model
{
    protected $table = 'tuyen_sinh_thanh_toan';

    protected $fillable = [
        'ma_dvlk', 'ten_dvlk', 'thoi_gian_tuyen_sinh', 'khoa_tuyen_sinh', 'so_hop_dong', 'ngay_hop_dong',
        'noi_dung_cong_viec', 'nguon_kinh_phi', 'mst', 'ty_le_don_vi', 'dinh_muc_nhan_su', 'ngan_hang',
        'so_tai_khoan', 'ty_le_quan_ly', 'co_bang_bo_sung', 'tong_so_sinh_vien', 'tong_hoc_phi',
        'ten_file_import', 'ky_ban_giam_hieu', 'ky_phu_trach_ke_toan', 'ky_lanh_dao_don_vi',
        'ky_nguoi_lap_bang', 'ngay_lap', 'trang_thai', 'hoan_tat_luc', 'thanh_toan_luc', 'nguoi_tao_id',
    ];

    protected function casts(): array
    {
        return [
            'trang_thai' => TrangThaiThanhToan::class,
            'ngay_lap' => 'date',
            'ngay_hop_dong' => 'date',
            'hoan_tat_luc' => 'datetime',
            'thanh_toan_luc' => 'datetime',
            'co_bang_bo_sung' => 'boolean',
            'ty_le_don_vi' => 'integer',
            'ty_le_quan_ly' => 'integer',
            'dinh_muc_nhan_su' => 'integer',
            'tong_so_sinh_vien' => 'integer',
            'tong_hoc_phi' => 'integer',
        ];
    }

    public function sinhVien(): HasMany
    {
        return $this->hasMany(SinhVienTuyenSinh::class, 'thanh_toan_id')->orderBy('stt');
    }

    public function nguoiNhan(): HasMany
    {
        return $this->hasMany(NguoiNhanTuyenSinh::class, 'thanh_toan_id')->orderBy('thu_tu');
    }

    public function nhatKy(): HasMany
    {
        return $this->hasMany(NhatKyTuyenSinh::class, 'thanh_toan_id')->latest('id');
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_tao_id');
    }

    /** Các dòng người nhận theo loại (đã sắp theo thứ tự). */
    public function dongTheoLoai(LoaiNguoiNhan $loai): Collection
    {
        return $this->nguoiNhan->where('loai', $loai)->values();
    }

    /**
     * Toàn bộ số liệu tính toán của 3 bảng, dựa trên dữ liệu ĐÃ LƯU.
     * Xem App\Services\TuyenSinh\TinhToanThanhToan để biết công thức.
     */
    public function ketQuaTinhToan(): array
    {
        $map = fn (LoaiNguoiNhan $loai) => $this->dongTheoLoai($loai)->map(fn (NguoiNhanTuyenSinh $d) => [
            'so_tien' => $d->so_tien,
            'dinh_muc' => $d->dinh_muc,
            'so_luong_sv' => $d->so_luong_sv,
            'thue_tncn' => $d->thue_tncn,
        ])->all();

        return TinhToanThanhToan::tinh([
            'tong_hoc_phi' => $this->tong_hoc_phi,
            'so_sinh_vien' => $this->tong_so_sinh_vien,
            'ty_le_don_vi' => $this->ty_le_don_vi,
            'dinh_muc_nhan_su' => $this->dinh_muc_nhan_su,
            'ty_le_quan_ly' => $this->ty_le_quan_ly,
            'quan_ly' => $map(LoaiNguoiNhan::QuanLy),
            'tu_van' => $map(LoaiNguoiNhan::TuVan),
            'bo_sung' => $this->co_bang_bo_sung ? $map(LoaiNguoiNhan::BoSung) : [],
        ]);
    }

    /**
     * Dòng "Thời gian tuyển sinh: ..." in trên đầu các bảng.
     * Theo mẫu: "Tháng 07/2025 đến tháng 04/2026 (Đợt 1 NH 2025-2026, 04/2025, 01/2026)"
     * = thời gian tuyển sinh + (khóa tuyển sinh trong ngoặc).
     */
    public function tieuDeThoiGian(): string
    {
        $dong = 'Thời gian tuyển sinh: '.($this->thoi_gian_tuyen_sinh ?: '..........');

        return $this->khoa_tuyen_sinh ? $dong.' ('.$this->khoa_tuyen_sinh.')' : $dong;
    }

    /** Dòng "(Căn cứ Hợp đồng số 596/HĐ-ĐHM ngày 29/12/2023)"; null nếu chưa nhập số hợp đồng. */
    public function tieuDeHopDong(): ?string
    {
        if (blank($this->so_hop_dong)) {
            return null;
        }

        $dong = '(Căn cứ Hợp đồng số '.$this->so_hop_dong;
        if ($this->ngay_hop_dong) {
            $dong .= ' ngày '.$this->ngay_hop_dong->format('d/m/Y');
        }

        return $dong.')';
    }

    /** Ghi một dòng nhật ký thao tác. */
    public function ghiNhatKy(string $hanhDong, ?string $ghiChu = null, ?int $userId = null): void
    {
        $this->nhatKy()->create([
            'user_id' => $userId ?? auth()->id(),
            'hanh_dong' => $hanhDong,
            'ghi_chu' => $ghiChu,
        ]);
    }
}
