@php $b3 = $kq['bang3']; $tien = fn ($v) => \App\Support\DinhDang::tien($v); $soDong = $boSung->count(); @endphp
<div class="giu-cung-trang">
<table class="bang">
    <thead>
    <tr class="rong"><td style="width:3%"></td><td style="width:11%"></td><td style="width:10%"></td><td style="width:10%"></td><td style="width:9%"></td><td style="width:8%"></td><td style="width:6%"></td><td style="width:4%"></td><td style="width:7%"></td><td style="width:5%"></td><td style="width:7%"></td><td style="width:9%"></td><td style="width:11%"></td></tr>
    <tr>
        <th>TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th>
        <th>Nội dung công việc</th><th>Khóa tuyển sinh</th><th>Định mức/SV</th>
        <th>Số lượng SV</th><th>Thành tiền</th><th>Thuế TNCN</th>
        <th>Thực nhận</th><th>Ngân hàng</th><th>Số tài khoản</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($boSung as $i => $d)
        @php $tinh = $b3['bo_sung'][$i]; @endphp
        <tr>
            <td class="giua">{{ $i + 1 }}</td>
            <td>{{ $d->ho_ten }}</td>
            <td class="giua so">{{ $d->cccd }}</td>
            <td class="giua so">{{ $d->mst }}</td>
            <td class="giua">{{ $d->noi_dung_cong_viec }}</td>
            @if ($i === 0)
                <td class="giua" rowspan="{{ $soDong }}">{{ $tt->khoa_tuyen_sinh }}</td>
            @endif
            <td class="giua so">{{ $tien($d->dinh_muc) }}</td>
            <td class="giua so">{{ $d->so_luong_sv }}</td>
            <td class="phai so">{{ $tien($tinh['thanh_tien']) }}</td>
            <td class="phai so">{{ $tien($tinh['thue_tncn']) }}</td>
            <td class="phai so">{{ $tien($tinh['thuc_nhan']) }}</td>
            <td class="giua">{{ $d->ngan_hang }}</td>
            <td class="giua so">{{ $d->so_tai_khoan }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="8" class="giua dam">TỔNG CỘNG:</td>
        <td class="phai dam so">{{ $tien($b3['tong_thanh_tien']) }}</td>
        <td class="phai dam so">{{ $tien($b3['tong_thue_tncn']) }}</td>
        <td class="phai dam so">{{ $tien($b3['tong_thuc_nhan']) }}</td>
        <td colspan="2"></td>
    </tr>
    <tr>
        <td colspan="13" class="nghieng">Tổng số tiền thực nhận viết bằng chữ: {{ $b3['bang_chu'] }}</td>
    </tr>
    </tbody>
</table>
@include('tuyen-sinh.pdf.chan-ky')
</div>
