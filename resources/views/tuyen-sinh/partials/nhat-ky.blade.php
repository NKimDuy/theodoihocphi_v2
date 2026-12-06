{{-- Nhật ký thao tác (mới nhất ở trên). --}}
@php
    $tenHanhDong = ['tao_moi' => 'Tạo mới', 'nhap_lai_danh_sach' => 'Nhập lại danh sách SV', 'luu' => 'Lưu',
        'tao_bang_bo_sung' => 'Tạo bảng bổ sung', 'xoa_bang_bo_sung' => 'Xóa bảng bổ sung', 'doi_trang_thai' => 'Đổi trạng thái'];
@endphp
<table class="table table-condensed table-striped">
    <thead><tr><th style="width:150px">Thời gian</th><th style="width:200px">Người thực hiện</th><th style="width:180px">Thao tác</th><th>Ghi chú</th></tr></thead>
    <tbody>
    @forelse ($tt->nhatKy as $nk)
        <tr>
            <td>{{ $nk->created_at?->format('d/m/Y H:i:s') }}</td>
            <td>{{ $nk->user?->name ?? '—' }}</td>
            <td>{{ $tenHanhDong[$nk->hanh_dong] ?? $nk->hanh_dong }}</td>
            <td>{{ $nk->ghi_chu }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-muted text-center">Chưa có.</td></tr>
    @endforelse
    </tbody>
</table>
