<table class="dau">
    <tr>
        <td style="width:40%">TRƯỜNG ĐẠI HỌC MỞ TP.HỒ CHÍ MINH<br><b><span class="gach">TRUNG TÂM ĐÀO TẠO TRỰC TUYẾN</span></b></td>
        <td style="width:20%"></td>
        <td style="width:40%"><b>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</b><br><b><span class="gach">Độc lập - Tự do - Hạnh phúc</span></b></td>
    </tr>
</table>
<div class="tieu-de">
    <span class="lon">BẢNG THANH TOÁN PHÍ DỊCH VỤ</span><br>
    Tuyển sinh Chương trình đào tạo Cử nhân/Kỹ sư trực tuyến<br>
    @if ($coDonViTuyenSinh)
        Đơn vị tuyển sinh: {{ $tt->ten_dvlk }}<br>
    @endif
    {{ $tt->tieuDeThoiGian() }}
    @if ($tt->tieuDeHopDong())
        <br>{{ $tt->tieuDeHopDong() }}
    @endif
</div>
