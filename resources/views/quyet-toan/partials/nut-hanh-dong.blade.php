@php use App\Enums\HanhDongQuyetToan as HD; use App\Enums\TrangThaiQuyetToan as TT; $tt = $phieu->trang_thai; @endphp
@php
    $nut = function (HD $hd, string $mau, string $icon, string $xacNhan, bool $lyDo = false) use ($phieu) {
        return view('quyet-toan.partials.form-hanh-dong', compact('phieu', 'hd', 'mau', 'icon', 'xacNhan', 'lyDo'))->render();
    };
@endphp

@if ($tt === TT::Nhap)
    @can('quanLy', $phieu)
        <form method="POST" action="{{ route('quyet-toan.tinh-lai', $phieu) }}">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Tính lại</button></form>
        <form method="POST" action="{{ route('quyet-toan.xoa', $phieu) }}" data-xac-nhan="Xóa phiếu nháp <b>{{ $phieu->so_phieu }}</b>? Các dòng tiền trong phiếu sẽ được nhả ra." data-mau-nut="btn-danger" data-chu-nut="Xóa phiếu">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Xóa</button></form>
    @endcan
    @can('hanhDong', [$phieu, HD::Gui]){!! $nut(HD::Gui, 'btn-primary', 'bi-send', 'Gửi phiếu cho ĐVLK? Hệ thống sẽ gửi email cho kế toán và lãnh đạo của đơn vị. Từ lúc gửi, phiếu bị khóa.') !!}@endcan
@elseif ($tt === TT::ChoDvlk)
    @can('hanhDong', [$phieu, HD::DongY]){!! $nut(HD::DongY, 'btn-success', 'bi-hand-thumbs-up', 'Xác nhận đồng ý với phiếu quyết toán này?') !!}@endcan
    @can('hanhDong', [$phieu, HD::YeuCauDieuChinh]){!! $nut(HD::YeuCauDieuChinh, 'btn-outline-warning', 'bi-arrow-return-left', 'Phiếu sẽ được trả về kế toán để điều chỉnh. Ghi rõ điểm cần điều chỉnh.', true) !!}@endcan
    @can('hanhDong', [$phieu, HD::ThuHoi]){!! $nut(HD::ThuHoi, 'btn-outline-secondary', 'bi-arrow-counterclockwise', 'Thu hồi phiếu về Nháp? ĐVLK sẽ nhận email báo thu hồi.', true) !!}@endcan
@elseif ($tt === TT::DvlkDaXacNhan)
    @can('hanhDong', [$phieu, HD::XacNhanChi])
        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#hop-xac-nhan-chi"><i class="bi bi-cash-coin me-1"></i>Xác nhận đã chi</button>
        <div class="modal fade" id="hop-xac-nhan-chi" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0 shadow" method="POST" action="{{ route('quyet-toan.hanh-dong', $phieu) }}">@csrf
                <input type="hidden" name="hanh_dong" value="{{ HD::XacNhanChi->value }}">
                <div class="modal-header"><h5 class="modal-title">Xác nhận đã chi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>Phiếu chuyển sang <b>Hoàn tất</b> và bị khóa. Sau đó chỉ admin mở lại được.</p>
                    <label class="form-label fw-semibold">Ngày chi tiền thực tế</label>
                    <input type="date" name="ngay_chi" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button class="btn btn-success">Xác nhận</button></div>
            </form>
        </div></div>
    @endcan
    @can('hanhDong', [$phieu, HD::ThuHoi]){!! $nut(HD::ThuHoi, 'btn-outline-secondary', 'bi-arrow-counterclockwise', 'Thu hồi phiếu về Nháp? ĐVLK sẽ nhận email báo thu hồi.', true) !!}@endcan
@elseif ($tt === TT::HoanTat)
    @can('quanLy', $phieu)
        @if (! $phieu->laPhieuBoSung())
            <form method="POST" action="{{ route('quyet-toan.bo-sung', $phieu) }}" data-xac-nhan="Tạo phiếu bổ sung cho <b>{{ $phieu->so_phieu }}</b>? Hệ thống chạy lại đúng kỳ này và chỉ lấy các dòng chưa có trong phiếu gốc và các phiếu bổ sung trước." data-chu-nut="Tiếp tục">@csrf<button class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-plus me-1"></i>Phiếu bổ sung</button></form>
        @endif
    @endcan
    @can('hanhDong', [$phieu, HD::MoLai]){!! $nut(HD::MoLai, 'btn-outline-danger', 'bi-unlock', 'Mở lại phiếu đã hoàn tất? Phiếu về Nháp; số liệu hiện tại được chụp lại trong lịch sử; kế toán và ĐVLK nhận email.', true) !!}@endcan
@endif
