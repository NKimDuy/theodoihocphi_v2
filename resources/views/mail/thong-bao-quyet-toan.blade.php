<div style="font-family: Arial, sans-serif; font-size: 14px; color: #1f2937">
    <p><b>Hệ thống THEO DÕI HỌC PHÍ thông báo:</b></p>
    <p>{{ $noiDung }}</p>
    <table style="border-collapse: collapse">
        <tr><td style="padding:4px 12px 4px 0">Số phiếu</td><td><b>{{ $phieu->so_phieu }}</b></td></tr>
        <tr><td style="padding:4px 12px 4px 0">Đơn vị</td><td>{{ $phieu->ten_don_vi }}</td></tr>
        <tr><td style="padding:4px 12px 4px 0">Kỳ</td><td>{{ $phieu->nhan_ky }}</td></tr>
        <tr><td style="padding:4px 12px 4px 0">Tiền quyết toán</td><td>{{ \App\Support\DinhDang::tien($phieu->tien_quyet_toan) }} đồng</td></tr>
        @if ($lyDo)<tr><td style="padding:4px 12px 4px 0">Lý do</td><td>{{ $lyDo }}</td></tr>@endif
    </table>
    <p><a href="{{ route('quyet-toan.show', $phieu) }}">Mở phiếu trên hệ thống</a></p>
    <p>Trân trọng.</p>
</div>
