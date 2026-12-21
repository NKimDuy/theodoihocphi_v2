@extends('pdf.khung', ['huong' => 'portrait'])
@php use App\Support\DinhDang; use App\Support\SoThanhChu; $laThi = $phieu->loai === App\Enums\LoaiQuyetToan::Thi; @endphp
@section('noi-dung')
    @include('pdf.dau-trang')
    <div class="ngay-thang">Thành phố Hồ Chí Minh, ngày&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; tháng&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; năm&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
    <div class="tieu-de">
        {{ $laThi ? 'BẢNG QUYẾT TOÁN CHI PHÍ TỔ CHỨC THI' : 'BẢNG QUYẾT TOÁN HỌC PHÍ' }}<br>
        HÌNH THỨC {{ mb_strtoupper($phieu->he->nhanHinhThuc()) }}<br>
        @if ($laThi)
            @php [$nh, $hk] = \App\Support\KyHoc::tachNhhk($phieu->nhhk); @endphp
            (HỌC KỲ {{ $hk }} NĂM HỌC {{ $nh }})<br>
        @else
            (Từ {{ $phieu->tu_ngay->format('d/m/Y') }} đến {{ $phieu->den_ngay->format('d/m/Y') }})<br>
        @endif
        TẠI {{ mb_strtoupper($phieu->ten_don_vi) }}
    </div>
    <div class="nho" style="margin-bottom:4px">Số phiếu: {{ $phieu->so_phieu }}</div>
    <table class="bang">
        <thead><tr>
            <th style="width:7%">STT</th><th style="width:15%">{{ $laThi ? 'MÃ MÔN HỌC' : 'MÃ LỚP' }}</th><th>{{ $laThi ? 'TÊN MÔN HỌC' : 'TÊN LỚP' }}</th>
            <th style="width:16%">TỔNG THU</th><th style="width:10%">PHẦN TRĂM</th><th style="width:17%">TỔNG CHI CHO ĐVLK</th>
        </tr></thead>
        <tbody>
        @foreach ($tongHop as $i => $th)
            <tr><td class="giua">{{ $i + 1 }}</td><td class="giua">{{ $th->ma_mh ?? $th->ma_lop }}</td><td>{{ $th->ten_mh ?? $th->ten_lop }}</td>
                <td class="phai">{{ DinhDang::tien($th->tong_tien) }}</td><td class="giua">{{ DinhDang::tyLe($th->ty_le) }}</td><td class="phai">{{ DinhDang::tien($th->tien_chi) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="giua">TỔNG CỘNG</td><td class="phai">{{ DinhDang::tien($phieu->tong_tien_sv) }}</td><td></td><td class="phai">{{ DinhDang::tien($phieu->tien_quyet_toan) }}</td></tr>
            @if ($phieu->tien_bo_sung !== 0)
                <tr><td colspan="5">Chi bổ sung</td><td class="phai">{{ DinhDang::tien($phieu->tien_bo_sung) }}</td></tr>
                <tr><td colspan="5">THỰC CHI</td><td class="phai">{{ DinhDang::tien($phieu->thuc_chi) }}</td></tr>
            @endif
        </tfoot>
    </table>
    <div class="bang-chu"><b>Số tiền bằng chữ:</b> <i>{{ SoThanhChu::doc($phieu->thuc_chi) }} đồng</i>.</div>
    <table class="ky">
        <tr><td colspan="2" style="width:50%">ĐẠI DIỆN<br>TRƯỜNG ĐẠI HỌC MỞ TP.HCM</td><td colspan="2">ĐẠI DIỆN<br>{{ mb_strtoupper($phieu->ten_don_vi) }}</td></tr>
        <tr>@foreach ($nguoiKy as $k)<td style="width:25%">{!! nl2br(e($k['chuc_vu'])) !!}</td>@endforeach<td style="width:25%"></td><td style="width:25%"></td></tr>
        <tr>@foreach ($nguoiKy as $k)<td class="ten">{{ $k['ho_ten'] }}</td>@endforeach<td class="ten"></td><td class="ten"></td></tr>
    </table>
@endsection
