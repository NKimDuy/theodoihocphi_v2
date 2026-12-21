@extends('pdf.khung', ['huong' => 'landscape'])
@php use App\Support\DinhDang; use App\Support\SoThanhChu; @endphp
@section('noi-dung')
@foreach ($nhomLop as $maLop => $nhom)
    <div class="trang">
        @include('pdf.dau-trang')
        <div class="tieu-de" style="margin-top:12px">
            DANH SÁCH ĐÓNG HỌC PHÍ<br>
            LỚP {{ mb_strtoupper($nhom['ten_lop'] ?: $maLop) }}<br>
            TẠI {{ mb_strtoupper($phieu->ten_don_vi) }}<br>
            (Từ {{ $phieu->tu_ngay->format('d/m/Y') }} đến {{ $phieu->den_ngay->format('d/m/Y') }})
        </div>
        <table class="bang">
            <thead><tr><th style="width:4%">STT</th><th style="width:13%">MÃ SỐ SV</th><th style="width:16%">HỌ</th><th style="width:8%">TÊN</th><th style="width:11%">HỌC PHÍ ĐÃ THU</th><th style="width:13%">NGÀY ĐÓNG</th><th style="width:25%">NỘI DUNG</th><th style="width:10%">GHI CHÚ</th></tr></thead>
            <tbody>
            @foreach ($nhom['dong'] as $i => $d)
                <tr><td class="giua">{{ $i + 1 }}</td><td class="giua">{{ $d['ma_sv'] }}</td><td>{{ $d['ho_lot'] }}</td><td>{{ $d['ten'] }}</td><td class="phai">{{ DinhDang::tien($d['tien']) }}</td><td class="giua">{{ $d['ngay'] }}</td><td>{{ $d['noi_dung'] }}</td><td></td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="4" class="giua">TỔNG CỘNG</td><td class="phai">{{ DinhDang::tien($nhom['tong']) }}</td><td colspan="3"></td></tr></tfoot>
        </table>
        <div class="bang-chu"><b>Số tiền bằng chữ:</b> <i>{{ SoThanhChu::doc($nhom['tong']) }} đồng</i>.</div>
        <div class="ngay-thang" style="margin:4px 0">Thành phố Hồ Chí Minh, ngày&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; tháng&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; năm&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
        <table class="ky">
            <tr>@foreach ($nguoiKy as $k)<td>{!! nl2br(e($k['chuc_vu'])) !!}</td>@endforeach</tr>
            <tr>@foreach ($nguoiKy as $k)<td class="ten">{{ $k['ho_ten'] }}</td>@endforeach</tr>
        </table>
    </div>
@endforeach
@endsection
