@php $b1 = $kq['bang1']; $tien = fn ($v) => \App\Support\DinhDang::tien($v); @endphp
<div class="giu-cung-trang">
<table class="bang">
    <thead>
    <tr class="rong"><td style="width:3%"></td><td style="width:13%"></td><td style="width:9%"></td><td style="width:7%"></td><td style="width:9%"></td><td style="width:5%"></td><td style="width:8%"></td><td style="width:4%"></td><td style="width:8%"></td><td style="width:9%"></td><td style="width:8%"></td><td style="width:8%"></td><td style="width:9%"></td></tr>
    <tr>
        <th>TT</th>
        <th>Đơn vị</th>
        <th>MST</th>
        <th>Nội dung công việc</th>
        <th>Khóa tuyển sinh</th>
        <th>Tổng số SV đã tuyển</th>
        <th>Tổng học phí học kỳ đầu tiên</th>
        <th>Tỷ lệ</th>
        <th>Mức chi cho đơn vị</th>
        <th>Mức chi cho nhân sự phụ trách tuyển sinh ({{ $tien($b1['dinh_muc_nhan_su']) }}/SV)</th>
        <th>Mức chi còn lại cho đơn vị</th>
        <th>Ngân hàng</th>
        <th>Số tài khoản</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td class="giua">1</td>
        <td>{{ $tt->ten_dvlk }}</td>
        <td class="giua so">{{ $tt->mst }}</td>
        <td>{{ $tt->noi_dung_cong_viec }}</td>
        <td class="giua">{{ $tt->khoa_tuyen_sinh }}</td>
        <td class="giua so">{{ $b1['so_sinh_vien'] }}</td>
        <td class="phai so">{{ $tien($b1['tong_hoc_phi']) }}</td>
        <td class="giua">{{ \App\Support\DinhDang::tyLe($b1['ty_le_don_vi']) }}</td>
        <td class="phai so">{{ $tien($b1['muc_chi_don_vi']) }}</td>
        <td class="phai so">{{ $tien($b1['muc_chi_nhan_su']) }}</td>
        <td class="phai so">{{ $tien($b1['muc_chi_con_lai']) }}</td>
        <td class="giua">{{ $tt->ngan_hang }}</td>
        <td class="giua so">{{ $tt->so_tai_khoan }}</td>
    </tr>
    <tr>
        <td colspan="8" class="giua dam">TỔNG CỘNG:</td>
        <td class="phai dam so">{{ $tien($b1['muc_chi_don_vi']) }}</td>
        <td class="phai dam so">{{ $tien($b1['muc_chi_nhan_su']) }}</td>
        <td class="phai dam so">{{ $tien($b1['muc_chi_con_lai']) }}</td>
        <td colspan="2"></td>
    </tr>
    <tr>
        <td colspan="13" class="nghieng">Tổng số tiền viết bằng chữ: {{ $b1['bang_chu'] }}</td>
    </tr>
    </tbody>
</table>
@include('tuyen-sinh.pdf.chan-ky')
</div>
