@php $b2 = $kq['bang2']; $tien = fn ($v) => \App\Support\DinhDang::tien($v); $soQL = $quanLy->count(); $soTV = $tuVan->count(); @endphp
<table class="bang">
    <tr class="rong"><td style="width:3%"></td><td style="width:11%"></td><td style="width:9%"></td><td style="width:9%"></td><td style="width:12%"></td><td style="width:11%"></td><td style="width:8%"></td><td style="width:4%"></td><td style="width:8%"></td><td style="width:15%"></td><td style="width:10%"></td></tr>
    <tr><td colspan="11" class="phan">I. Mức chi phí quản lý</td></tr>
    <tr>
        <th>TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th>
        <th>Chức vụ</th><th>Khóa tuyển sinh</th><th>Tổng học phí học kỳ đầu tiên</th>
        <th>Tỷ lệ</th><th>Mức chi cho nhân sự</th><th>Ngân hàng</th><th>Số tài khoản</th>
    </tr>
    @foreach ($quanLy as $i => $d)
        <tr>
            <td class="giua">{{ $i + 1 }}</td>
            <td>{{ $d->ho_ten }}</td>
            <td class="giua so">{{ $d->cccd }}</td>
            <td class="giua so">{{ $d->mst }}</td>
            <td>{{ $d->chuc_vu }}</td>
            @if ($i === 0)
                <td class="giua" rowspan="{{ $soQL }}">{{ $tt->khoa_tuyen_sinh }}</td>
                <td class="giua so" rowspan="{{ $soQL }}">{{ $tien($kq['bang1']['tong_hoc_phi']) }}</td>
                <td class="giua" rowspan="{{ $soQL }}">{{ \App\Support\DinhDang::tyLe($b2['ty_le_quan_ly']) }}</td>
            @endif
            <td class="phai so">{{ $tien($d->so_tien) }}</td>
            <td class="giua">{{ $d->ngan_hang }}</td>
            <td class="giua so">{{ $d->so_tai_khoan }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="8" class="giua dam">TỔNG (I):</td>
        <td class="phai dam so">{{ $tien($b2['tong_quan_ly']) }}</td>
        <td colspan="2"></td>
    </tr>

</table>
{{-- Phần II là một bảng riêng nối liền phần I: mỗi phần không bị ngắt giữa trang (ô gộp cắt ngang trang sẽ lệch dòng). --}}
<div class="giu-cung-trang">
<table class="bang noi-tiep">
    <tr class="rong"><td style="width:3%"></td><td style="width:11%"></td><td style="width:9%"></td><td style="width:9%"></td><td style="width:12%"></td><td style="width:11%"></td><td style="width:8%"></td><td style="width:4%"></td><td style="width:8%"></td><td style="width:15%"></td><td style="width:10%"></td></tr>
    @if ($soTV > 0)
        <tr><td colspan="11" class="phan">II. Mức chi phụ trách tư vấn tuyển sinh</td></tr>
        <tr>
            <th>TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th><th>Chức vụ</th><th>Khóa tuyển sinh</th>
            <th>Định mức/SV</th><th>Số lượng SV</th><th>Thành tiền</th><th>Ngân hàng</th><th>Số tài khoản</th>
        </tr>
        @foreach ($tuVan as $i => $d)
            <tr>
                <td class="giua">{{ $i + 1 }}</td>
                <td>{{ $d->ho_ten }}</td>
                <td class="giua so">{{ $d->cccd }}</td>
                <td class="giua so">{{ $d->mst }}</td>
                <td>{{ $d->chuc_vu }}</td>
                @if ($i === 0)
                    <td class="giua" rowspan="{{ $soTV }}">{{ $tt->khoa_tuyen_sinh }}</td>
                @endif
                <td class="giua dam so">{{ $tien($d->dinh_muc) }}</td>
                <td class="giua so">{{ $d->so_luong_sv }}</td>
                <td class="phai so">{{ $tien($b2['tu_van'][$i]['thanh_tien']) }}</td>
                <td class="giua">{{ $d->ngan_hang }}</td>
                <td class="giua so">{{ $d->so_tai_khoan }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="8" class="giua dam">TỔNG (II):</td>
            <td class="phai dam so">{{ $tien($b2['tong_tu_van']) }}</td>
            <td colspan="2"></td>
        </tr>
        <tr>
            <td colspan="8" class="giua dam">TỔNG CỘNG (I + II):</td>
            <td class="phai dam so">{{ $tien($b2['tong_cong']) }}</td>
            <td colspan="2"></td>
        </tr>
    @else
        <tr>
            <td colspan="8" class="giua dam">TỔNG CỘNG:</td>
            <td class="phai dam so">{{ $tien($b2['tong_cong']) }}</td>
            <td colspan="2"></td>
        </tr>
    @endif
    <tr>
        <td colspan="11" class="nghieng">Tổng số tiền viết bằng chữ: {{ $b2['bang_chu'] }}</td>
    </tr>
</table>
@include('tuyen-sinh.pdf.chan-ky')
</div>
