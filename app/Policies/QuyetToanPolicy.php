<?php

namespace App\Policies;

use App\Enums\HanhDongQuyetToan;
use App\Models\QuyetToan;
use App\Models\User;

/**
 * Ai được làm gì với phiếu quyết toán.
 *  - Kế toán trường: toàn bộ luồng phiếu.
 *  - ĐVLK: xem phiếu đơn vị mình (từ khi đã gửi), đồng ý, yêu cầu điều chỉnh, xuất file.
 *  - Admin: mọi việc; riêng admin được mở lại phiếu Hoàn tất, sửa/xóa khoản chi bổ sung.
 * Trạng thái hợp lệ kiểm tra ở QuyetToanService.
 */
class QuyetToanPolicy
{
    public function view(User $user, QuyetToan $phieu): bool
    {
        if ($user->laNoiBo()) {
            return true;
        }

        return $user->xemDuocDonVi($phieu->don_vi_id) && $phieu->trang_thai->dvlkDuocXem();
    }

    public function create(User $user): bool
    {
        return $user->laNoiBo();
    }

    public function quanLy(User $user, QuyetToan $phieu): bool
    {
        return $user->laNoiBo();
    }

    public function hanhDong(User $user, QuyetToan $phieu, HanhDongQuyetToan $hd): bool
    {
        return match ($hd) {
            HanhDongQuyetToan::DongY, HanhDongQuyetToan::YeuCauDieuChinh => $user->laAdmin()
                || ($user->laDvlk() && $user->xemDuocDonVi($phieu->don_vi_id)),
            HanhDongQuyetToan::MoLai, HanhDongQuyetToan::SuaKhoan, HanhDongQuyetToan::XoaKhoan => $user->laAdmin(),
            default => $user->laNoiBo(),
        };
    }
}
