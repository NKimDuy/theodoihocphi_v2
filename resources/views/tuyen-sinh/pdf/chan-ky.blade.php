<div class="nguon">Nguồn kinh phí: {{ $tt->nguon_kinh_phi }}</div>
<table class="ky">
    <tr>
        <td></td><td></td>
        <td colspan="2" class="ngay">{{ $dongNgay }}</td>
    </tr>
    <tr>
        <td class="dam">Ban Giám Hiệu</td>
        <td class="dam">Phụ trách kế toán</td>
        <td class="dam">Lãnh đạo đơn vị</td>
        <td class="dam">Người lập bảng</td>
    </tr>
    <tr>
        <td class="ten">{{ $tt->ky_ban_giam_hieu }}</td>
        <td class="ten">{{ $tt->ky_phu_trach_ke_toan }}</td>
        <td class="ten">{{ $tt->ky_lanh_dao_don_vi }}</td>
        <td class="ten">{{ $tt->ky_nguoi_lap_bang }}</td>
    </tr>
</table>
