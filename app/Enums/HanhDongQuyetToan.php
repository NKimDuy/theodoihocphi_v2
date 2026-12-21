<?php

namespace App\Enums;

/**
 * Mọi việc ghi vào quyet_toan_lich_su.hanh_dong.
 * Với các hành động đổi trạng thái: tuTrangThai() là các trạng thái được phép làm, denTrangThai() là trạng thái sau khi làm.
 */
enum HanhDongQuyetToan: string
{
    case Tao = 'tao';
    case TinhLai = 'tinh_lai';
    case SuaGhiChu = 'sua_ghi_chu';
    case Gui = 'gui';
    case DongY = 'dong_y';
    case YeuCauDieuChinh = 'yeu_cau_dieu_chinh';
    case ThuHoi = 'thu_hoi';
    case XacNhanChi = 'xac_nhan_chi';
    case MoLai = 'mo_lai';
    case ThemKhoan = 'them_khoan';
    case SuaKhoan = 'sua_khoan';
    case XoaKhoan = 'xoa_khoan';

    public function nhan(): string
    {
        return match ($this) {
            self::Tao => 'Tạo phiếu',
            self::TinhLai => 'Tính lại',
            self::SuaGhiChu => 'Sửa ghi chú',
            self::Gui => 'Gửi ĐVLK',
            self::DongY => 'ĐVLK đồng ý',
            self::YeuCauDieuChinh => 'ĐVLK yêu cầu điều chỉnh',
            self::ThuHoi => 'Thu hồi về nháp',
            self::XacNhanChi => 'Xác nhận đã chi',
            self::MoLai => 'Mở lại phiếu',
            self::ThemKhoan => 'Thêm khoản chi bổ sung',
            self::SuaKhoan => 'Sửa khoản chi bổ sung',
            self::XoaKhoan => 'Xóa khoản chi bổ sung',
        };
    }

    public function bieuTuong(): string
    {
        return match ($this) {
            self::Tao => 'bi-plus-circle',
            self::TinhLai => 'bi-arrow-repeat',
            self::SuaGhiChu => 'bi-chat-left-text',
            self::Gui => 'bi-send',
            self::DongY => 'bi-hand-thumbs-up',
            self::YeuCauDieuChinh => 'bi-arrow-return-left',
            self::ThuHoi => 'bi-arrow-counterclockwise',
            self::XacNhanChi => 'bi-cash-coin',
            self::MoLai => 'bi-unlock',
            self::ThemKhoan, self::SuaKhoan, self::XoaKhoan => 'bi-plus-slash-minus',
        };
    }

    /** @return list<TrangThaiQuyetToan>|null null = hành động không đổi trạng thái */
    public function tuTrangThai(): ?array
    {
        return match ($this) {
            self::Gui => [TrangThaiQuyetToan::Nhap],
            self::DongY, self::YeuCauDieuChinh => [TrangThaiQuyetToan::ChoDvlk],
            self::ThuHoi => [TrangThaiQuyetToan::ChoDvlk, TrangThaiQuyetToan::DvlkDaXacNhan],
            self::XacNhanChi => [TrangThaiQuyetToan::DvlkDaXacNhan],
            self::MoLai => [TrangThaiQuyetToan::HoanTat],
            default => null,
        };
    }

    public function denTrangThai(): ?TrangThaiQuyetToan
    {
        return match ($this) {
            self::Gui => TrangThaiQuyetToan::ChoDvlk,
            self::DongY => TrangThaiQuyetToan::DvlkDaXacNhan,
            self::YeuCauDieuChinh, self::ThuHoi, self::MoLai => TrangThaiQuyetToan::Nhap,
            self::XacNhanChi => TrangThaiQuyetToan::HoanTat,
            default => null,
        };
    }

    public function batBuocLyDo(): bool
    {
        return in_array($this, [self::YeuCauDieuChinh, self::ThuHoi, self::MoLai, self::ThemKhoan, self::SuaKhoan, self::XoaKhoan], true);
    }
}
